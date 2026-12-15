<?php

namespace App\Services;

use App\Enums\GpsStatus;
use App\Models\Attendance;
use App\Models\LocationLog;
use App\Models\RoomActivity;
use App\Models\User;
use Carbon\CarbonImmutable;

class RoomActivityService
{
    public function __construct(
        private QrTokenService $qrTokenService,
        private GpsService $gpsService,
    ) {}

    /**
     * @return array{success: bool, message: string, action?: string, activity?: RoomActivity}
     */
    public function processRoomScan(
        User $user,
        string $rawQr,
        ?float $lat = null,
        ?float $lng = null,
        ?float $accuracy = null,
        ?string $clientIp = null,
    ): array {
        $room = $this->qrTokenService->resolveRoom($rawQr);
        if (! $room) {
            return [
                'success' => false,
                'message' => 'QR Code ruangan tidak valid atau ruangan nonaktif.',
            ];
        }

        if (! $user->isAdmin() && ($lat === null || $lng === null)) {
            return [
                'success' => false,
                'message' => 'Scan ruangan ditolak. GPS tidak aktif atau izin lokasi ditolak — aktifkan GPS perangkat Anda.',
            ];
        }

        $active = RoomActivity::query()
            ->with('room.building')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->latest('entered_at')
            ->first();

        if ($active && $active->room_id !== $room->id) {
            return [
                'success' => false,
                'message' => sprintf(
                    'Anda masih aktif berada di %s (%s). Lakukan scan kedua pada QR %s untuk keluar terlebih dahulu.',
                    $active->room->name,
                    $active->room->building?->name ?? '',
                    $active->room->code
                ),
                'activity' => $active,
            ];
        }

        $now = CarbonImmutable::now();
        $gps = $this->gpsService->evaluateRoomPosition($room, $lat, $lng, $accuracy);
        $wifiVerified = $this->gpsService->isSchoolWifiIp($clientIp);

        if (! $user->isAdmin()) {
            if ($gps['accuracy_exceeded']) {
                return [
                    'success' => false,
                    'message' => sprintf(
                        'Scan ruangan ditolak. Akurasi GPS terlalu rendah (±%dm, maksimal %dm). Tunggu sinyal GPS lebih presisi.',
                        (int) round((float) $accuracy),
                        $gps['max_accuracy']
                    ),
                ];
            }

            if ($gps['status'] === GpsStatus::OutOfRange) {
                return [
                    'success' => false,
                    'message' => sprintf(
                        'Scan ruangan ditolak. Jarak GPS Anda %sm dari koordinat %s (radius ketat maksimal %dm).',
                        number_format((float) $gps['distance'], 1),
                        $room->name,
                        $gps['radius']
                    ),
                ];
            }
        }

        // Scan kedua di ruangan yang sama -> keluar ruangan
        if ($active && $active->room_id === $room->id) {
            $duration = max(0, (int) $active->entered_at->diffInSeconds($now));

            $active->update([
                'exited_at' => $now,
                'duration_seconds' => $duration,
                'exit_lat' => $lat,
                'exit_lng' => $lng,
                'last_lat' => $lat ?? $active->last_lat,
                'last_lng' => $lng ?? $active->last_lng,
                'last_accuracy' => $accuracy ?? $active->last_accuracy,
                'last_distance_meters' => $gps['distance'] ?? $active->last_distance_meters,
                'last_gps_status' => $gps['status'],
                'last_gps_at' => $now,
                'wifi_verified' => $active->wifi_verified || $wifiVerified,
                'status' => 'completed',
            ]);

            if ($lat !== null && $lng !== null) {
                LocationLog::create([
                    'user_id' => $user->id,
                    'room_activity_id' => $active->id,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'accuracy' => $accuracy,
                    'distance_meters' => $gps['distance'],
                    'gps_status' => $gps['status'],
                    'event_type' => 'exited',
                    'recorded_at' => $now,
                ]);
            }

            return [
                'success' => true,
                'action' => 'exited',
                'message' => sprintf(
                    'Keluar dari %s. Durasi tercatat: %s. Anda kini bisa masuk ke ruangan berikutnya.',
                    $room->name,
                    gmdate('H:i:s', $duration)
                ),
                'activity' => $active->fresh(['room.building']),
            ];
        }

        // Scan pertama -> validasi absensi harian (wajib sudah absen masuk & belum absen pulang, kecuali Admin)
        if (! $active && ! $user->isAdmin()) {
            $todayAttendance = Attendance::query()
                ->where('user_id', $user->id)
                ->whereDate('date', $now->toDateString())
                ->first();

            if (! $todayAttendance || ! $todayAttendance->check_in_at) {
                return [
                    'success' => false,
                    'message' => 'Scan ruangan ditolak. Anda belum melakukan scan absen masuk hari ini.',
                ];
            }

            if ($todayAttendance->check_out_at !== null || (int) $todayAttendance->scan_count >= 2) {
                return [
                    'success' => false,
                    'message' => 'Scan ruangan ditolak. Anda sudah melakukan scan absen pulang hari ini.',
                ];
            }
        }

        // Scan pertama -> masuk ruangan
        $activity = RoomActivity::create([
            'user_id' => $user->id,
            'room_id' => $room->id,
            'entered_at' => $now,
            'entry_lat' => $lat,
            'entry_lng' => $lng,
            'last_lat' => $lat,
            'last_lng' => $lng,
            'last_accuracy' => $accuracy,
            'last_distance_meters' => $gps['distance'],
            'last_gps_status' => $gps['status'],
            'last_gps_at' => $now,
            'wifi_verified' => $wifiVerified,
            'status' => 'active',
        ]);

        if ($lat !== null && $lng !== null) {
            LocationLog::create([
                'user_id' => $user->id,
                'room_activity_id' => $activity->id,
                'latitude' => $lat,
                'longitude' => $lng,
                'accuracy' => $accuracy,
                'distance_meters' => $gps['distance'],
                'gps_status' => $gps['status'],
                'event_type' => 'entered',
                'recorded_at' => $now,
            ]);
        }

        return [
            'success' => true,
            'action' => 'entered',
            'message' => sprintf('Berhasil masuk ke %s. Timer & validasi GPS aktif.', $room->name),
            'activity' => $activity->load('room.building'),
        ];
    }

    public function updateHeartbeat(
        User $user,
        float $lat,
        float $lng,
        ?float $accuracy = null,
        ?string $clientIp = null,
    ): ?RoomActivity {
        $active = RoomActivity::query()
            ->with('room.building')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->latest('entered_at')
            ->first();

        if (! $active) {
            return null;
        }

        $now = CarbonImmutable::now();
        $gps = $this->gpsService->evaluateRoomPosition($active->room, $lat, $lng, $accuracy);
        $wifiVerified = $this->gpsService->isSchoolWifiIp($clientIp);

        $active->update([
            'last_lat' => $lat,
            'last_lng' => $lng,
            'last_accuracy' => $accuracy,
            'last_distance_meters' => $gps['distance'],
            'last_gps_status' => $gps['status'],
            'last_gps_at' => $now,
            'wifi_verified' => $wifiVerified || $active->wifi_verified,
        ]);

        LocationLog::create([
            'user_id' => $user->id,
            'room_activity_id' => $active->id,
            'latitude' => $lat,
            'longitude' => $lng,
            'accuracy' => $accuracy,
            'distance_meters' => $gps['distance'],
            'gps_status' => $gps['status'],
            'event_type' => 'heartbeat',
            'recorded_at' => $now,
        ]);

        return $active->fresh(['room.building']);
    }

    /**
     * Auto-close any active room session and record exit GPS coordinates during check-out or out-of-school permit.
     */
    public function closeActiveRoomOnExit(
        User $user,
        CarbonImmutable $now,
        string $eventType,
        ?float $lat = null,
        ?float $lng = null,
        ?float $accuracy = null,
    ): ?RoomActivity {
        $active = RoomActivity::query()
            ->with('room.building')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->latest('entered_at')
            ->first();

        if (! $active) {
            return null;
        }

        $duration = max(0, (int) $active->entered_at->diffInSeconds($now));
        $gps = ($lat !== null && $lng !== null && $active->room)
            ? $this->gpsService->evaluateRoomPosition($active->room, $lat, $lng, $accuracy)
            : null;

        $active->update([
            'exited_at' => $now,
            'duration_seconds' => $duration,
            'exit_lat' => $lat ?? $active->exit_lat,
            'exit_lng' => $lng ?? $active->exit_lng,
            'last_lat' => $lat ?? $active->last_lat,
            'last_lng' => $lng ?? $active->last_lng,
            'last_accuracy' => $accuracy ?? $active->last_accuracy,
            'last_distance_meters' => $gps['distance'] ?? $active->last_distance_meters,
            'last_gps_status' => $gps['status'] ?? $active->last_gps_status,
            'last_gps_at' => ($lat !== null && $lng !== null) ? $now : $active->last_gps_at,
            'status' => 'completed',
        ]);

        if ($lat !== null && $lng !== null) {
            LocationLog::create([
                'user_id' => $user->id,
                'room_activity_id' => $active->id,
                'latitude' => $lat,
                'longitude' => $lng,
                'accuracy' => $accuracy,
                'distance_meters' => $gps['distance'] ?? null,
                'gps_status' => $gps['status'] ?? GpsStatus::Unknown,
                'event_type' => $eventType,
                'recorded_at' => $now,
            ]);
        }

        return $active->fresh(['room.building']);
    }
}

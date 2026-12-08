<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\GpsStatus;
use App\Models\Attendance;
use App\Models\OutOfSchoolPermit;
use App\Models\RoomActivity;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;

class AttendanceService
{
    public function __construct(
        private QrTokenService $qrTokenService,
        private GpsService $gpsService,
    ) {}

    /**
     * @return array{success: bool, message: string, attendance?: Attendance, out_permit?: OutOfSchoolPermit, type?: string}
     */
    public function processGateScan(
        User $user,
        string $rawQr,
        ?float $lat = null,
        ?float $lng = null,
        ?CarbonImmutable $now = null,
        string $permitType = OutOfSchoolPermit::TypePembelajaranLuar,
        ?string $permitNote = null,
        ?float $accuracy = null,
    ): array {
        if ($this->qrTokenService->isValidOutPermitQr($rawQr)) {
            return $this->processOutPermitScan($user, $rawQr, $permitType, $permitNote, $lat, $lng, $now, $accuracy);
        }

        if (! $this->qrTokenService->isValidGateQr($rawQr)) {
            return [
                'success' => false,
                'message' => 'QR Code absensi tidak valid atau bukan QR Gerbang / Izin Keluar Sekolah.',
            ];
        }

        if (! $user->isAdmin() && ($lat === null || $lng === null)) {
            return [
                'success' => false,
                'message' => 'GPS tidak aktif atau izin lokasi ditolak. Aktifkan GPS perangkat Anda untuk melakukan absensi.',
            ];
        }

        if (! $user->isAdmin()) {
            $gpsError = $this->validateSchoolGps($lat, $lng, $accuracy);
            if ($gpsError !== null) {
                return ['success' => false, 'message' => $gpsError];
            }
        }

        $now ??= CarbonImmutable::now();
        $today = $now->toDateString();

        $checkInStart = $this->parseWindowTime($now, Setting::getValue('check_in_start', '06:00'));
        $checkInEnd = $this->parseWindowTime($now, Setting::getValue('check_in_end', '08:30'));
        $lateAfter = $this->parseWindowTime($now, Setting::getValue('late_after', '07:15'));
        $checkOutStart = $this->parseWindowTime($now, Setting::getValue('check_out_start', '13:30'));
        $checkOutEnd = $this->parseWindowTime($now, Setting::getValue('check_out_end', '17:30'));

        $attendance = Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first() ?? new Attendance([
                'user_id' => $user->id,
                'date' => $today,
            ]);

        if ((int) $attendance->scan_count >= 2) {
            return [
                'success' => false,
                'message' => 'Scan ditolak. Batas maksimal 2 kali scan (masuk & pulang) hari ini sudah terpenuhi.',
                'attendance' => $attendance,
            ];
        }

        $inCheckInWindow = $now->betweenIncluded($checkInStart, $checkInEnd);
        $inCheckOutWindow = $now->betweenIncluded($checkOutStart, $checkOutEnd);

        // Scan pertama (Masuk)
        if ((int) $attendance->scan_count === 0) {
            if (! $inCheckInWindow) {
                return [
                    'success' => false,
                    'message' => sprintf(
                        'Scan masuk ditolak. Jam masuk berlaku pukul %s - %s.',
                        $checkInStart->format('H:i'),
                        $checkInEnd->format('H:i')
                    ),
                ];
            }

            $isLate = $now->greaterThan($lateAfter);
            $attendance->fill([
                'check_in_at' => $now,
                'check_in_lat' => $lat,
                'check_in_lng' => $lng,
                'scan_count' => 1,
                'is_late' => $isLate,
                'is_valid' => false,
                'status' => $isLate ? AttendanceStatus::Terlambat : AttendanceStatus::BelumPulang,
            ]);
            $attendance->save();

            return [
                'success' => true,
                'type' => 'check_in',
                'message' => $isLate
                    ? 'Absen masuk tercatat (Terlambat). Jangan lupa scan pulang untuk mengesahkan absensi.'
                    : 'Absen masuk berhasil dicatat. Jangan lupa scan pulang untuk mengesahkan absensi.',
                'attendance' => $attendance,
            ];
        }

        // Scan kedua (Pulang)
        if (! $inCheckOutWindow) {
            return [
                'success' => false,
                'message' => sprintf(
                    'Scan pulang ditolak. Jam pulang berlaku pukul %s - %s.',
                    $checkOutStart->format('H:i'),
                    $checkOutEnd->format('H:i')
                ),
                'attendance' => $attendance,
            ];
        }

        $attendance->fill([
            'check_out_at' => $now,
            'check_out_lat' => $lat,
            'check_out_lng' => $lng,
            'scan_count' => 2,
            'is_valid' => true,
            'status' => AttendanceStatus::Sah,
        ]);
        $attendance->save();

        return [
            'success' => true,
            'type' => 'check_out',
            'message' => 'Absen pulang berhasil! Absensi hari ini dinyatakan SAH (lengkap).',
            'attendance' => $attendance,
        ];
    }

    /**
     * @return array{success: bool, message: string, out_permit?: OutOfSchoolPermit, type?: string}
     */
    public function processOutPermitScan(
        User $user,
        string $rawQr,
        string $permitType = OutOfSchoolPermit::TypePembelajaranLuar,
        ?string $permitNote = null,
        ?float $lat = null,
        ?float $lng = null,
        ?CarbonImmutable $now = null,
        ?float $accuracy = null,
    ): array {
        if (! $this->qrTokenService->isValidOutPermitQr($rawQr)) {
            return [
                'success' => false,
                'message' => 'QR Code izin keluar / pembelajaran luar sekolah tidak valid.',
            ];
        }

        if (! $user->isAdmin() && ($lat === null || $lng === null)) {
            return [
                'success' => false,
                'message' => 'GPS tidak aktif atau izin lokasi ditolak. Aktifkan GPS perangkat Anda terlebih dahulu.',
            ];
        }

        if (! $user->isAdmin()) {
            $gpsError = $this->validateSchoolGps($lat, $lng, $accuracy);
            if ($gpsError !== null) {
                return ['success' => false, 'message' => $gpsError];
            }
        }

        $now ??= CarbonImmutable::now();

        $activePermit = OutOfSchoolPermit::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->latest('departed_at')
            ->first();

        if ($activePermit) {
            $duration = max(0, (int) $activePermit->departed_at->diffInSeconds($now));
            $activePermit->update([
                'returned_at' => $now,
                'duration_seconds' => $duration,
                'return_lat' => $lat,
                'return_lng' => $lng,
                'status' => 'completed',
            ]);

            return [
                'success' => true,
                'type' => 'out_permit_return',
                'message' => sprintf(
                    'Kembali ke sekolah dari %s tercatat (Durasi: %s). Anda tetap dapat melakukan aktivitas ruangan maupun scan pulang.',
                    $activePermit->typeLabel(),
                    gmdate('H:i:s', $duration)
                ),
                'out_permit' => $activePermit->fresh(),
            ];
        }

        if (! $user->isAdmin()) {
            $todayAttendance = Attendance::query()
                ->where('user_id', $user->id)
                ->whereDate('date', $now->toDateString())
                ->first();

            if (! $todayAttendance || ! $todayAttendance->check_in_at) {
                return [
                    'success' => false,
                    'message' => 'Scan izin keluar ditolak. Anda harus melakukan scan absen masuk terlebih dahulu.',
                ];
            }

            if ($todayAttendance->check_out_at !== null || (int) $todayAttendance->scan_count >= 2) {
                return [
                    'success' => false,
                    'message' => 'Scan izin keluar ditolak. Anda sudah melakukan scan absen pulang hari ini.',
                ];
            }
        }

        // Otomatis selesaikan sesi ruangan aktif bila ada agar posisi Virtual Map tetap akurat
        $activeRoom = RoomActivity::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->latest('entered_at')
            ->first();

        if ($activeRoom) {
            $activeRoom->update([
                'exited_at' => $now,
                'duration_seconds' => max(0, (int) $activeRoom->entered_at->diffInSeconds($now)),
                'status' => 'completed',
            ]);
        }

        $normalizedType = $permitType === OutOfSchoolPermit::TypeIzinKeluar
            ? OutOfSchoolPermit::TypeIzinKeluar
            : OutOfSchoolPermit::TypePembelajaranLuar;

        $permit = OutOfSchoolPermit::create([
            'user_id' => $user->id,
            'date' => $now->toDateString(),
            'permit_type' => $normalizedType,
            'destination_or_note' => $permitNote ? trim($permitNote) : null,
            'departed_at' => $now,
            'depart_lat' => $lat,
            'depart_lng' => $lng,
            'status' => 'active',
        ]);

        return [
            'success' => true,
            'type' => 'out_permit_depart',
            'message' => sprintf(
                '%s tercatat pukul %s (bukan scan pulang). Scan QR ini lagi saat kembali ke sekolah.',
                $permit->typeLabel(),
                $now->format('H:i:s')
            ),
            'out_permit' => $permit,
        ];
    }

    private function validateSchoolGps(?float $lat, ?float $lng, ?float $accuracy = null): ?string
    {
        $gps = $this->gpsService->evaluateSchoolPosition($lat, $lng, $accuracy);

        if ($gps['accuracy_exceeded']) {
            return sprintf(
                'Akurasi GPS terlalu rendah (±%dm, batas maksimal %dm). Pindah ke area terbuka atau tunggu sinyal GPS presisi tinggi.',
                (int) round((float) $accuracy),
                $gps['max_accuracy']
            );
        }

        if ($gps['status'] === GpsStatus::OutOfRange) {
            return sprintf(
                'Lokasi Anda di luar area sekolah (%sm dari titik pusat, batas radius %dm).',
                number_format((float) $gps['distance'], 1),
                $gps['radius']
            );
        }

        return null;
    }

    private function parseWindowTime(CarbonImmutable $reference, ?string $time): CarbonImmutable
    {
        $parts = explode(':', $time ?: '07:00');
        $hour = (int) ($parts[0] ?? 7);
        $minute = (int) ($parts[1] ?? 0);

        return $reference->setTime($hour, $minute, 0);
    }
}

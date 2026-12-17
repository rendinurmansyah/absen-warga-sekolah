<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\EarlyCheckoutStatus;
use App\Enums\GpsStatus;
use App\Models\Attendance;
use App\Models\EarlyCheckoutRequest;
use App\Models\OutOfSchoolPermit;
use App\Models\Schedule;
use App\Models\Setting;
use App\Models\SpecialAttendanceGrant;
use App\Models\User;
use Carbon\CarbonImmutable;

class AttendanceService
{
    public function __construct(
        private QrTokenService $qrTokenService,
        private GpsService $gpsService,
        private RoomActivityService $roomActivityService,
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

        $window = $this->resolveAttendanceWindow($user, $now, $attendance);

        if (! $window['can_attend']) {
            return [
                'success' => false,
                'message' => $window['reason'] ?? 'Anda tidak dijadwalkan untuk melakukan absensi hari ini.',
            ];
        }

        $checkInStart = $window['check_in_start'];
        $checkInEnd = $window['check_in_end'];
        $lateAfter = $window['late_after'];
        $checkOutStart = $window['check_out_start'];
        $checkOutEnd = $window['check_out_end'];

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

            $isLate = $lateAfter !== null && $now->greaterThan($lateAfter);
            $attendance->fill([
                'check_in_at' => $now,
                'check_in_lat' => $lat,
                'check_in_lng' => $lng,
                'scan_count' => 1,
                'is_late' => $isLate,
                'is_valid' => false,
                'status' => $isLate ? AttendanceStatus::Terlambat : AttendanceStatus::BelumPulang,
                'attendance_mode' => $window['mode'],
                'scheduled_start_time' => $window['schedule_start'],
                'scheduled_end_time' => $window['schedule_end'],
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
        $approvedEarlyRequest = null;

        if (! $inCheckOutWindow) {
            $todayEarlyRequest = EarlyCheckoutRequest::query()
                ->with('reviewer')
                ->where('user_id', $user->id)
                ->whereDate('date', $today)
                ->latest('id')
                ->first();

            if ($todayEarlyRequest && $todayEarlyRequest->status === EarlyCheckoutStatus::Approved) {
                $approvedEarlyRequest = $todayEarlyRequest;
            } elseif ($todayEarlyRequest && $todayEarlyRequest->status === EarlyCheckoutStatus::Pending) {
                return [
                    'success' => false,
                    'message' => 'Scan pulang ditolak. Pengajuan izin pulang lebih awal Anda masih menunggu persetujuan Kurikulum / Staf Kepegawaian.',
                    'attendance' => $attendance,
                ];
            } else {
                return [
                    'success' => false,
                    'message' => sprintf(
                        'Scan pulang ditolak. Jam pulang berlaku pukul %s - %s. Ajukan Izin Pulang Lebih Awal jika perlu pulang sebelum waktunya.',
                        $checkOutStart->format('H:i'),
                        $checkOutEnd->format('H:i')
                    ),
                    'attendance' => $attendance,
                ];
            }
        }

        $isEarlyCheckout = $approvedEarlyRequest !== null;
        $earlyNote = $isEarlyCheckout
            ? sprintf(
                'Pulang lebih awal disetujui (%s%s)',
                $approvedEarlyRequest->reason_type->label(),
                $approvedEarlyRequest->reviewer ? ' • oleh '.$approvedEarlyRequest->reviewer->name : ''
            )
            : $attendance->notes;

        $attendance->fill([
            'check_out_at' => $now,
            'check_out_lat' => $lat,
            'check_out_lng' => $lng,
            'scan_count' => 2,
            'is_valid' => true,
            'status' => $isEarlyCheckout ? AttendanceStatus::PulangCepat : AttendanceStatus::Sah,
            'notes' => $earlyNote,
        ]);
        $attendance->save();

        if ($approvedEarlyRequest) {
            $approvedEarlyRequest->update(['checked_out_at' => $now]);
        }

        $this->roomActivityService->closeActiveRoomOnExit(
            $user,
            $now,
            'auto_closed_checkout',
            $lat,
            $lng,
            $accuracy
        );

        return [
            'success' => true,
            'type' => 'check_out',
            'message' => $isEarlyCheckout
                ? 'Absen pulang lebih awal berhasil! Izin disetujui dan absensi hari ini dinyatakan SAH.'
                : 'Absen pulang berhasil! Absensi hari ini dinyatakan SAH (lengkap).',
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
        $this->roomActivityService->closeActiveRoomOnExit(
            $user,
            $now,
            'auto_closed_permit',
            $lat,
            $lng,
            $accuracy
        );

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

    /**
     * Resolve attendance time windows for regular staff/GTY or schedule-based GTT.
     *
     * @return array{
     *     mode: string,
     *     can_attend: bool,
     *     reason: ?string,
     *     schedule_start: ?string,
     *     schedule_end: ?string,
     *     schedule_count: int,
     *     special_grant: ?SpecialAttendanceGrant,
     *     check_in_start: CarbonImmutable,
     *     check_in_end: CarbonImmutable,
     *     late_after: ?CarbonImmutable,
     *     check_out_start: CarbonImmutable,
     *     check_out_end: CarbonImmutable
     * }
     */
    public function resolveAttendanceWindow(User $user, ?CarbonImmutable $now = null, ?Attendance $existingAttendance = null): array
    {
        $now ??= CarbonImmutable::now();

        $regCheckInStart = $this->parseWindowTime($now, Setting::getValue('check_in_start', '06:00'));
        $regCheckInEnd = $this->parseWindowTime($now, Setting::getValue('check_in_end', '08:30'));
        $regLateAfter = $this->parseWindowTime($now, Setting::getValue('late_after', '07:15'));
        $regCheckOutStart = $this->parseWindowTime($now, Setting::getValue('check_out_start', '13:30'));
        $regCheckOutEnd = $this->parseWindowTime($now, Setting::getValue('check_out_end', '17:30'));

        if (! $user->isGuruTidakTetap()) {
            return [
                'mode' => 'regular',
                'can_attend' => true,
                'reason' => null,
                'schedule_start' => null,
                'schedule_end' => null,
                'schedule_count' => 0,
                'special_grant' => null,
                'check_in_start' => $regCheckInStart,
                'check_in_end' => $regCheckInEnd,
                'late_after' => $regLateAfter,
                'check_out_start' => $regCheckOutStart,
                'check_out_end' => $regCheckOutEnd,
            ];
        }

        $todaySchedules = Schedule::query()
            ->where('user_id', $user->id)
            ->where('day_of_week', $now->dayOfWeekIso)
            ->orderBy('start_time')
            ->get();

        if ($todaySchedules->isNotEmpty()) {
            $firstStartRaw = (string) $todaySchedules->min('start_time');
            $lastEndRaw = (string) $todaySchedules->max('end_time');

            return $this->buildGttScheduleWindow($now, $firstStartRaw, $lastEndRaw, $todaySchedules->count());
        }

        $specialGrant = SpecialAttendanceGrant::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $now->toDateString())
            ->first();

        if ($specialGrant) {
            return [
                'mode' => 'gtt_special',
                'can_attend' => true,
                'reason' => null,
                'schedule_start' => null,
                'schedule_end' => null,
                'schedule_count' => 0,
                'special_grant' => $specialGrant,
                'check_in_start' => $regCheckInStart,
                'check_in_end' => $regCheckOutEnd,
                'late_after' => null,
                'check_out_start' => $regCheckInStart,
                'check_out_end' => $regCheckOutEnd,
            ];
        }

        // Preserve check-out capability if the GTT already checked in earlier today before schedule removal.
        if ($existingAttendance && (int) $existingAttendance->scan_count === 1 && $existingAttendance->scheduled_start_time && $existingAttendance->scheduled_end_time) {
            return $this->buildGttScheduleWindow(
                $now,
                $existingAttendance->scheduled_start_time,
                $existingAttendance->scheduled_end_time,
                1
            );
        }

        return [
            'mode' => 'gtt_no_schedule',
            'can_attend' => false,
            'reason' => 'Scan ditolak. Anda berstatus Guru Tidak Tetap (GTT) dan tidak memiliki jadwal mengajar hari ini. Hubungi Admin atau Kurikulum untuk mengaktifkan Absen Khusus.',
            'schedule_start' => null,
            'schedule_end' => null,
            'schedule_count' => 0,
            'special_grant' => null,
            'check_in_start' => $regCheckInStart,
            'check_in_end' => $regCheckInEnd,
            'late_after' => null,
            'check_out_start' => $regCheckOutStart,
            'check_out_end' => $regCheckOutEnd,
        ];
    }

    /**
     * @return array{
     *     mode: string,
     *     can_attend: bool,
     *     reason: ?string,
     *     schedule_start: string,
     *     schedule_end: string,
     *     schedule_count: int,
     *     special_grant: null,
     *     check_in_start: CarbonImmutable,
     *     check_in_end: CarbonImmutable,
     *     late_after: CarbonImmutable,
     *     check_out_start: CarbonImmutable,
     *     check_out_end: CarbonImmutable
     * }
     */
    private function buildGttScheduleWindow(CarbonImmutable $now, string $firstStartRaw, string $lastEndRaw, int $scheduleCount): array
    {
        $firstStart = $this->parseWindowTime($now, $firstStartRaw);
        $lastEnd = $this->parseWindowTime($now, $lastEndRaw);

        $earlyInMin = max(0, (int) Setting::getValue('gtt_check_in_early_minutes', '30'));
        $lateTolMin = max(0, (int) Setting::getValue('gtt_late_after_minutes', '15'));
        $lateLimitMin = max(15, (int) Setting::getValue('gtt_check_in_late_limit_minutes', '120'));
        $earlyOutMin = max(0, (int) Setting::getValue('gtt_check_out_early_minutes', '0'));
        $lateOutMin = max(15, (int) Setting::getValue('gtt_check_out_late_minutes', '120'));

        $dayStart = $now->startOfDay();
        $dayEnd = $now->endOfDay();

        $checkInStart = $firstStart->subMinutes($earlyInMin);
        if ($checkInStart->lessThan($dayStart)) {
            $checkInStart = $dayStart;
        }

        $lateAfter = $firstStart->addMinutes($lateTolMin);
        if ($lateAfter->greaterThan($lastEnd)) {
            $lateAfter = $lastEnd;
        }

        $rawCheckInEnd = $firstStart->addMinutes($lateLimitMin);
        $checkInEnd = $rawCheckInEnd->lessThan($lastEnd) ? $rawCheckInEnd : $lastEnd;
        if ($checkInEnd->lessThan($lateAfter)) {
            $checkInEnd = $lateAfter;
        }

        $checkOutStart = $lastEnd->subMinutes($earlyOutMin);
        if ($checkOutStart->lessThan($firstStart)) {
            $checkOutStart = $firstStart;
        }

        $checkOutEnd = $lastEnd->addMinutes($lateOutMin);
        if ($checkOutEnd->greaterThan($dayEnd)) {
            $checkOutEnd = $dayEnd;
        }

        return [
            'mode' => 'gtt_schedule',
            'can_attend' => true,
            'reason' => null,
            'schedule_start' => substr($firstStartRaw, 0, 5),
            'schedule_end' => substr($lastEndRaw, 0, 5),
            'schedule_count' => $scheduleCount,
            'special_grant' => null,
            'check_in_start' => $checkInStart,
            'check_in_end' => $checkInEnd,
            'late_after' => $lateAfter,
            'check_out_start' => $checkOutStart,
            'check_out_end' => $checkOutEnd,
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

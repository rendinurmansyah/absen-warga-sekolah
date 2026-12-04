<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;

class AttendanceService
{
    public function __construct(private QrTokenService $qrTokenService) {}

    /**
     * @return array{success: bool, message: string, attendance?: Attendance, type?: string}
     */
    public function processGateScan(
        User $user,
        string $rawQr,
        ?float $lat = null,
        ?float $lng = null,
        ?CarbonImmutable $now = null,
    ): array {
        if (! $this->qrTokenService->isValidGateQr($rawQr)) {
            return [
                'success' => false,
                'message' => 'QR Code absensi tidak valid atau bukan QR Gerbang Sekolah.',
            ];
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

    private function parseWindowTime(CarbonImmutable $reference, ?string $time): CarbonImmutable
    {
        $parts = explode(':', $time ?: '07:00');
        $hour = (int) ($parts[0] ?? 7);
        $minute = (int) ($parts[1] ?? 0);

        return $reference->setTime($hour, $minute, 0);
    }
}

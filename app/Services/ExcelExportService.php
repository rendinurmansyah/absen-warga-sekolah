<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\EarlyCheckoutRequest;
use App\Models\LeaveReport;
use App\Models\OutOfSchoolPermit;
use App\Models\RoomActivity;
use App\Models\User;
use Illuminate\Support\Str;
use Shuchkin\SimpleXLSXGen;
use Symfony\Component\HttpFoundation\Response;

class ExcelExportService
{
    public function downloadRecap(?string $startDate = null, ?string $endDate = null, ?int $userId = null, ?string $unit = null): Response
    {
        $start = $startDate ?: today()->startOfMonth()->toDateString();
        $end = $endDate ?: today()->toDateString();
        $selectedUser = $userId ? User::query()->find($userId) : null;

        $attendances = Attendance::query()
            ->with('user')
            ->whereDate('date', '>=', $start)
            ->whereDate('date', '<=', $end)
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($unit, fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('unit', $unit)))
            ->orderByDesc('date')
            ->get();

        $attendanceSheet = [
            ['<b>Tanggal</b>', '<b>NUPTK</b>', '<b>Nama</b>', '<b>Role</b>', '<b>Status Kepegawaian</b>', '<b>Unit</b>', '<b>Jadwal / Mode</b>', '<b>Jam Masuk</b>', '<b>Jam Pulang</b>', '<b>Total Scan</b>', '<b>Status</b>', '<b>Sah</b>', '<b>Catatan</b>'],
        ];

        foreach ($attendances as $row) {
            $modeLabel = match ($row->attendance_mode) {
                'gtt_schedule' => ($row->scheduled_start_time && $row->scheduled_end_time)
                    ? 'Jadwal '.substr($row->scheduled_start_time, 0, 5).'-'.substr($row->scheduled_end_time, 0, 5)
                    : 'Sesuai Jadwal',
                'gtt_special' => 'Absen Khusus',
                default => 'Reguler',
            };

            $attendanceSheet[] = [
                $row->date?->format('Y-m-d') ?? '-',
                $row->user?->nip ?? '-',
                $row->user?->name ?? '-',
                $row->user?->role?->label() ?? '-',
                $row->user?->isGuru() ? ($row->user?->isGuruTidakTetap() ? 'GTT' : 'GTY') : 'Tetap',
                $row->user?->unit?->label() ?? '-',
                $modeLabel,
                $row->check_in_at?->format('H:i:s') ?? '-',
                $row->check_out_at?->format('H:i:s') ?? '-',
                (int) $row->scan_count,
                $row->status?->label() ?? '-',
                $row->is_valid ? 'YA' : 'TIDAK',
                $row->notes ?? '-',
            ];
        }

        $activities = RoomActivity::query()
            ->with(['user', 'room.building'])
            ->whereBetween('entered_at', [$start.' 00:00:00', $end.' 23:59:59'])
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($unit, fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('unit', $unit)))
            ->orderByDesc('entered_at')
            ->get();

        $roomSheet = [
            ['<b>Tanggal</b>', '<b>Nama</b>', '<b>Gedung</b>', '<b>Ruangan</b>', '<b>Masuk</b>', '<b>Keluar</b>', '<b>Durasi</b>', '<b>Status GPS</b>', '<b>Status Sesi</b>'],
        ];

        foreach ($activities as $act) {
            $seconds = $act->status === 'active'
                ? (int) $act->entered_at->diffInSeconds(now())
                : (int) $act->duration_seconds;

            $roomSheet[] = [
                $act->entered_at?->format('Y-m-d') ?? '-',
                $act->user?->name ?? '-',
                $act->room?->building?->name ?? '-',
                $act->room?->name ?? '-',
                $act->entered_at?->format('H:i:s') ?? '-',
                $act->exited_at?->format('H:i:s') ?? '-',
                gmdate('H:i:s', max(0, $seconds)),
                $act->last_gps_status?->label() ?? '-',
                strtoupper($act->status),
            ];
        }

        $leaves = LeaveReport::query()
            ->with('user')
            ->whereDate('date', '>=', $start)
            ->whereDate('date', '<=', $end)
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($unit, fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('unit', $unit)))
            ->orderByDesc('date')
            ->get();

        $leaveSheet = [
            ['<b>Tanggal</b>', '<b>NUPTK</b>', '<b>Nama</b>', '<b>Jenis</b>', '<b>Alasan</b>', '<b>WA Terkirim</b>'],
        ];

        foreach ($leaves as $leave) {
            $leaveSheet[] = [
                $leave->date?->format('Y-m-d') ?? '-',
                $leave->user?->nip ?? '-',
                $leave->user?->name ?? '-',
                $leave->type?->label() ?? '-',
                $leave->reason,
                $leave->wa_sent_at?->format('Y-m-d H:i') ?? 'Draft',
            ];
        }

        $outPermits = OutOfSchoolPermit::query()
            ->with('user')
            ->whereDate('date', '>=', $start)
            ->whereDate('date', '<=', $end)
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($unit, fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('unit', $unit)))
            ->orderByDesc('departed_at')
            ->get();

        $outPermitSheet = [
            ['<b>Tanggal</b>', '<b>NUPTK</b>', '<b>Nama</b>', '<b>Kategori</b>', '<b>Keterangan / Tujuan</b>', '<b>Jam Keluar</b>', '<b>Jam Kembali</b>', '<b>Durasi</b>', '<b>Status</b>'],
        ];

        foreach ($outPermits as $permit) {
            $seconds = $permit->status === 'active'
                ? (int) $permit->departed_at->diffInSeconds(now())
                : (int) $permit->duration_seconds;

            $outPermitSheet[] = [
                $permit->date?->format('Y-m-d') ?? '-',
                $permit->user?->nip ?? '-',
                $permit->user?->name ?? '-',
                $permit->typeLabel(),
                $permit->destination_or_note ?: '-',
                $permit->departed_at?->format('H:i:s') ?? '-',
                $permit->returned_at?->format('H:i:s') ?? '-',
                gmdate('H:i:s', max(0, $seconds)),
                $permit->status === 'active' ? 'DI LUAR SEKOLAH' : 'KEMBALI',
            ];
        }

        $earlyCheckouts = EarlyCheckoutRequest::query()
            ->with(['user', 'reviewer'])
            ->whereDate('date', '>=', $start)
            ->whereDate('date', '<=', $end)
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($unit, fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('unit', $unit)))
            ->orderByDesc('date')
            ->get();

        $earlyCheckoutSheet = [
            ['<b>Tanggal</b>', '<b>NUPTK</b>', '<b>Nama</b>', '<b>Kategori</b>', '<b>Alasan</b>', '<b>Status Approval</b>', '<b>Penyetuju</b>', '<b>Catatan Approval</b>', '<b>Jam Scan Pulang</b>'],
        ];

        foreach ($earlyCheckouts as $ec) {
            $earlyCheckoutSheet[] = [
                $ec->date?->format('Y-m-d') ?? '-',
                $ec->user?->nip ?? '-',
                $ec->user?->name ?? '-',
                $ec->reason_type?->label() ?? '-',
                $ec->reason,
                $ec->status?->label() ?? '-',
                $ec->reviewer?->name ?? '-',
                $ec->review_note ?? '-',
                $ec->checked_out_at?->format('H:i:s') ?? '-',
            ];
        }

        $xlsx = SimpleXLSXGen::fromArray($attendanceSheet, 'Rekap Absensi');
        $xlsx->addSheet($roomSheet, 'Aktivitas Ruangan');
        $xlsx->addSheet($leaveSheet, 'Laporan Izin');
        $xlsx->addSheet($outPermitSheet, 'Izin Keluar Sekolah');
        $xlsx->addSheet($earlyCheckoutSheet, 'Izin Pulang Awal');

        $userSlug = $selectedUser ? '-'.Str::slug($selectedUser->name) : '';
        $unitSlug = $unit ? '-'.Str::slug($unit) : '';
        $filename = "rekap-absensi{$unitSlug}{$userSlug}-{$start}-sd-{$end}.xlsx";
        $binary = $xlsx->__toString();

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}

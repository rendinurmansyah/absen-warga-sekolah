@extends('layouts.app')

@section('title', 'Laporan & Dashboard Chart')

@section('content')
<div class="space-y-4">
    {{-- Filter Tanggal, Per User & Export Excel --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div>
                <h1 class="text-lg font-extrabold text-slate-900">Monitoring, Laporan &amp; Dashboard Chart</h1>
                <p class="text-xs text-slate-500">Rekap kehadiran masuk/pulang, aktivitas ruangan, dan laporan ketidakhadiran.</p>
            </div>

            <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Dari</label>
                    <input type="date" name="start_date" value="{{ $startDate }}" class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Sampai</label>
                    <input type="date" name="end_date" value="{{ $endDate }}" class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Unit</label>
                    <select name="unit" class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
                        <option value="">Semua Unit</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->value }}" @selected($unitFilter === $unit->value)>{{ $unit->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Filter Per User</label>
                    <select name="user_id" class="rounded-xl border border-slate-200 px-3 py-2 text-xs min-w-[200px]">
                        <option value="">Semua Warga Sekolah</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" @selected((int) $userId === (int) $u->id)>
                                {{ $u->name }} ({{ $u->role?->label() }}{{ $u->isGuru() ? ' - ' . ($u->isGuruTidakTetap() ? 'GTT' : 'GTY') : '' }}{{ $u->unit ? ' • ' . $u->unit->shortLabel() : '' }}{{ $u->nip ? ' • ' . $u->nip : '' }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">Filter</button>
                @if($selectedUser || $unitFilter)
                    <a href="{{ route('reports.index', ['start_date' => $startDate, 'end_date' => $endDate]) }}"
                       class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                        Reset Filter
                    </a>
                @endif
                <a href="{{ route('reports.export', array_filter(['start_date' => $startDate, 'end_date' => $endDate, 'user_id' => $userId, 'unit' => $unitFilter])) }}"
                   class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-sm">
                    Export Excel (.xlsx)
                </a>
            </form>
        </div>

        @if($selectedUser)
            <div class="rounded-2xl border border-blue-200 bg-blue-50/70 px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div>
                    <p class="font-extrabold text-blue-950">
                        Menampilkan Laporan Khusus: {{ $selectedUser->name }}
                        <span class="font-semibold text-blue-700">({{ $selectedUser->role?->label() }}{{ $selectedUser->isGuru() ? ' • ' . ($selectedUser->isGuruTidakTetap() ? 'GTT' : 'GTY') : '' }} &bull; NUPTK: {{ $selectedUser->nip ?? '-' }})</span>
                    </p>
                    <p class="text-[11px] text-blue-700 mt-0.5">Periode {{ $startDate }} s/d {{ $endDate }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 font-bold">
                    <span class="px-2.5 py-1 rounded-lg bg-white text-blue-800 border border-blue-200">Hadir: {{ $filteredSummary['present'] }}</span>
                    <span class="px-2.5 py-1 rounded-lg bg-white text-emerald-700 border border-emerald-200">Sah (2x): {{ $filteredSummary['valid'] }}</span>
                    <span class="px-2.5 py-1 rounded-lg bg-white text-amber-700 border border-amber-200">Terlambat: {{ $filteredSummary['late'] }}</span>
                    <span class="px-2.5 py-1 rounded-lg bg-white text-indigo-700 border border-indigo-200">Sesi Ruangan: {{ $filteredSummary['room_sessions'] }}</span>
                    <span class="px-2.5 py-1 rounded-lg bg-white text-orange-700 border border-orange-200">Izin Keluar: {{ $filteredSummary['out_permits'] }}</span>
                    <span class="px-2.5 py-1 rounded-lg bg-white text-purple-700 border border-purple-200">Izin/Sakit: {{ $filteredSummary['leaves'] }}</span>
                </div>
            </div>
        @endif
    </section>

    {{-- Summary Cards Hari Ini --}}
    <section class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
        <div class="rounded-2xl bg-white border border-slate-200 p-3.5">
            <p class="text-[11px] text-slate-400 font-semibold">Total Guru/Staff</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['total_guru_staff'] }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-3.5">
            <p class="text-[11px] text-slate-400 font-semibold">Hadir Hari Ini</p>
            <p class="text-2xl font-extrabold text-blue-600 mt-1">{{ $stats['today_present'] }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-3.5">
            <p class="text-[11px] text-slate-400 font-semibold">Absensi Sah (2x)</p>
            <p class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $stats['today_valid'] }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-3.5">
            <p class="text-[11px] text-slate-400 font-semibold">Terlambat</p>
            <p class="text-2xl font-extrabold text-amber-600 mt-1">{{ $stats['today_late'] }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-3.5">
            <p class="text-[11px] text-slate-400 font-semibold">Izin / Sakit</p>
            <p class="text-2xl font-extrabold text-purple-600 mt-1">{{ $stats['today_leave'] }}</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-3.5">
            <p class="text-[11px] text-slate-400 font-semibold">Aktif di Ruangan</p>
            <p class="text-2xl font-extrabold text-indigo-600 mt-1">{{ $stats['active_in_rooms'] }}</p>
        </div>
    </section>

    {{-- Persetujuan Izin Pulang Lebih Awal --}}
    @include('components.early-checkout-approvals', ['requests' => $earlyCheckoutApprovals])

    {{-- Dashboard Charts --}}
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 rounded-3xl bg-white shadow-sm border border-slate-200 p-5">
            <h2 class="text-sm font-extrabold text-slate-900 mb-3">Grafik Kehadiran 7 Hari Terakhir</h2>
            <div class="h-64">
                <canvas id="dailyAttendanceChart"></canvas>
            </div>
        </div>
        <div class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5">
            <h2 class="text-sm font-extrabold text-slate-900 mb-3">Aktivitas Ruangan Terbanyak</h2>
            <div class="h-64">
                <canvas id="roomUsageChart"></canvas>
            </div>
        </div>
    </section>

    {{-- Tabel Rekap Absensi --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-3">
        <h2 class="text-sm font-extrabold text-slate-900">Rekap Absensi Masuk &amp; Pulang</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead>
                <tr class="border-b border-slate-200 text-slate-400 uppercase">
                    <th class="py-2 pr-3">Tanggal</th>
                    <th class="py-2 pr-3">Nama</th>
                    <th class="py-2 pr-3">Role / Tipe</th>
                    <th class="py-2 pr-3">Masuk</th>
                    <th class="py-2 pr-3">Pulang</th>
                    <th class="py-2 pr-3">Scan</th>
                    <th class="py-2">Status</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse($attendances as $row)
                    <tr>
                        <td class="py-2.5 pr-3 font-medium">{{ $row->date?->format('d/m/Y') }}</td>
                        <td class="py-2.5 pr-3 font-bold text-slate-900">
                            <a href="{{ route('reports.index', ['start_date' => $startDate, 'end_date' => $endDate, 'user_id' => $row->user_id]) }}" class="hover:text-blue-600 hover:underline">
                                {{ $row->user?->name }}
                            </a>
                        </td>
                        <td class="py-2.5 pr-3 text-slate-500">
                            <span>{{ $row->user?->role?->label() }}</span>
                            @if($row->user?->isGuruTidakTetap())
                                <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">GTT</span>
                            @elseif($row->user?->isGuru())
                                <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600">GTY</span>
                            @endif
                            @if($row->user?->unit)
                                <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">{{ $row->user->unit->shortLabel() }}</span>
                            @endif
                            @if($row->attendance_mode === 'gtt_schedule' && $row->scheduled_start_time && $row->scheduled_end_time)
                                <span class="block text-[10px] font-mono text-slate-400">Jadwal {{ substr($row->scheduled_start_time, 0, 5) }}-{{ substr($row->scheduled_end_time, 0, 5) }}</span>
                            @elseif($row->attendance_mode === 'gtt_special')
                                <span class="block text-[10px] font-semibold text-indigo-600">Absen Khusus</span>
                            @endif
                        </td>
                        <td class="py-2.5 pr-3 font-mono">{{ $row->check_in_at?->format('H:i:s') ?? '-' }}</td>
                        <td class="py-2.5 pr-3 font-mono">{{ $row->check_out_at?->format('H:i:s') ?? '-' }}</td>
                        <td class="py-2.5 pr-3 font-mono">{{ $row->scan_count }}/2</td>
                        <td class="py-2.5">
                            <span class="px-2 py-0.5 rounded-full font-bold {{ $row->is_valid ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ $row->status?->label() }}
                            </span>
                            @if($row->notes)
                                <span class="block text-[10px] text-slate-500 mt-0.5">{{ $row->notes }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-6 text-center text-slate-400">Belum ada data absensi pada rentang tanggal ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Tabel Aktivitas Ruangan & Laporan Izin --}}
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900">Log Masuk &amp; Keluar Ruangan</h2>
            <div class="overflow-x-auto max-h-80">
                <table class="w-full text-xs text-left">
                    <thead>
                    <tr class="border-b border-slate-200 text-slate-400 uppercase">
                        <th class="py-2 pr-2">Nama</th>
                        <th class="py-2 pr-2">Ruangan</th>
                        <th class="py-2 pr-2">Durasi</th>
                        <th class="py-2">GPS</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    @forelse($roomActivities as $act)
                        <tr>
                            <td class="py-2 pr-2 font-bold text-slate-900">
                                <a href="{{ route('reports.index', ['start_date' => $startDate, 'end_date' => $endDate, 'user_id' => $act->user_id]) }}" class="hover:text-blue-600 hover:underline">
                                    {{ $act->user?->name }}
                                </a>
                            </td>
                            <td class="py-2 pr-2">{{ $act->room?->name }}</td>
                            <td class="py-2 pr-2 font-mono">
                                {{ $act->status === 'active' ? 'AKTIF' : gmdate('H:i:s', $act->duration_seconds) }}
                            </td>
                            <td class="py-2">
                                <span>{{ $act->last_gps_status?->label() }}</span>
                                @if($act->wifi_verified)
                                    <span class="ml-1 px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-emerald-100 text-emerald-800">Wi-Fi</span>
                                @endif
                                @if($act->exit_lat !== null && $act->exit_lng !== null)
                                    <span class="block text-[10px] font-mono text-slate-400">Keluar: {{ number_format($act->exit_lat, 5) }}, {{ number_format($act->exit_lng, 5) }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-slate-400">Belum ada log ruangan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900">Laporan Tidak Masuk / Izin</h2>
            <div class="overflow-x-auto max-h-80">
                <table class="w-full text-xs text-left">
                    <thead>
                    <tr class="border-b border-slate-200 text-slate-400 uppercase">
                        <th class="py-2 pr-2">Tanggal</th>
                        <th class="py-2 pr-2">Nama</th>
                        <th class="py-2 pr-2">Jenis</th>
                        <th class="py-2">Alasan</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    @forelse($leaveReports as $leave)
                        <tr>
                            <td class="py-2 pr-2">{{ $leave->date?->format('d/m/Y') }}</td>
                            <td class="py-2 pr-2 font-bold text-slate-900">
                                <a href="{{ route('reports.index', ['start_date' => $startDate, 'end_date' => $endDate, 'user_id' => $leave->user_id]) }}" class="hover:text-blue-600 hover:underline">
                                    {{ $leave->user?->name }}
                                </a>
                            </td>
                            <td class="py-2 pr-2">{{ $leave->type?->label() }}</td>
                            <td class="py-2 text-slate-600">{{ $leave->reason }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-slate-400">Tidak ada laporan izin.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- Log Izin Keluar Sekolah / Pembelajaran di Luar Sekolah --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-3">
        <h2 class="text-sm font-extrabold text-slate-900">Log Izin Keluar Sekolah &amp; Pembelajaran di Luar Sekolah</h2>
        <div class="overflow-x-auto max-h-80">
            <table class="w-full text-xs text-left">
                <thead>
                <tr class="border-b border-slate-200 text-slate-400 uppercase">
                    <th class="py-2 pr-3">Tanggal</th>
                    <th class="py-2 pr-3">Nama</th>
                    <th class="py-2 pr-3">Kategori</th>
                    <th class="py-2 pr-3">Keterangan</th>
                    <th class="py-2 pr-3">Keluar</th>
                    <th class="py-2 pr-3">Kembali</th>
                    <th class="py-2">Status / Durasi</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse($outPermits as $permit)
                    <tr>
                        <td class="py-2.5 pr-3">{{ $permit->date?->format('d/m/Y') }}</td>
                        <td class="py-2.5 pr-3 font-bold text-slate-900">
                            <a href="{{ route('reports.index', ['start_date' => $startDate, 'end_date' => $endDate, 'user_id' => $permit->user_id]) }}" class="hover:text-blue-600 hover:underline">
                                {{ $permit->user?->name }}
                            </a>
                        </td>
                        <td class="py-2.5 pr-3">{{ $permit->typeLabel() }}</td>
                        <td class="py-2.5 pr-3 text-slate-600">{{ $permit->destination_or_note ?: '-' }}</td>
                        <td class="py-2.5 pr-3 font-mono">{{ $permit->departed_at?->format('H:i:s') }}</td>
                        <td class="py-2.5 pr-3 font-mono">{{ $permit->returned_at?->format('H:i:s') ?? '-' }}</td>
                        <td class="py-2.5">
                            @if($permit->status === 'active')
                                <span class="px-2 py-0.5 rounded-full font-bold bg-amber-100 text-amber-800">DI LUAR SEKOLAH</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full font-mono font-bold bg-emerald-100 text-emerald-700">{{ gmdate('H:i:s', $permit->duration_seconds) }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-6 text-center text-slate-400">Belum ada data izin keluar atau pembelajaran di luar sekolah pada rentang tanggal ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const dailyData = @js($dailyChart);
    const roomData = @js($roomChart);

    if (window.Chart && document.getElementById('dailyAttendanceChart')) {
        new window.Chart(document.getElementById('dailyAttendanceChart'), {
            type: 'bar',
            data: {
                labels: dailyData.labels,
                datasets: [
                    { label: 'Total Hadir', data: dailyData.present, backgroundColor: '#6b8cb3', borderRadius: 6 },
                    { label: 'Absen Sah (2x)', data: dailyData.valid, backgroundColor: '#6ca88f', borderRadius: 6 },
                    { label: 'Terlambat', data: dailyData.late, backgroundColor: '#dfa960', borderRadius: 6 },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } },
            },
        });
    }

    if (window.Chart && document.getElementById('roomUsageChart')) {
        new window.Chart(document.getElementById('roomUsageChart'), {
            type: 'doughnut',
            data: {
                labels: roomData.labels.length ? roomData.labels : ['Belum ada data'],
                datasets: [{
                    data: roomData.counts.length ? roomData.counts : [1],
                    backgroundColor: ['#6b8cb3', '#6ca88f', '#dfa960', '#8d89b8', '#cf899a', '#68aba6'],
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
            },
        });
    }
});
</script>
@endpush
@endsection

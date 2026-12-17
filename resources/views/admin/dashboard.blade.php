@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
<div class="space-y-4">
    <section class="rounded-3xl bg-gradient-to-br from-[#4f6885] via-[#5e7894] to-[#6e7e99] text-white p-5 shadow-md">
        <h1 class="text-xl font-extrabold">Dashboard Administrator</h1>
        <p class="text-xs text-blue-200 mt-1">Kelola warga sekolah, virtual map sekolah multi-gedung, barcode QR terenkripsi, import CSV, dan laporan Excel.</p>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-4">
            <div class="rounded-2xl bg-white/10 p-3">
                <p class="text-[11px] text-blue-200">Total Warga Aktif</p>
                <p class="text-2xl font-extrabold mt-0.5">{{ $stats['total_users'] }}</p>
            </div>
            <div class="rounded-2xl bg-white/10 p-3">
                <p class="text-[11px] text-blue-200">Gedung &amp; Ruangan</p>
                <p class="text-2xl font-extrabold mt-0.5">{{ $stats['total_buildings'] }} / {{ $stats['total_rooms'] }}</p>
            </div>
            <div class="rounded-2xl bg-white/10 p-3">
                <p class="text-[11px] text-emerald-300">Hadir / Sah Hari Ini</p>
                <p class="text-2xl font-extrabold mt-0.5">{{ $stats['today_present'] }} / {{ $stats['today_valid'] }}</p>
            </div>
            <div class="rounded-2xl bg-white/10 p-3">
                <p class="text-[11px] text-amber-300">Aktif di Ruangan</p>
                <p class="text-2xl font-extrabold mt-0.5">{{ $stats['active_in_rooms'] }}</p>
            </div>
        </div>
    </section>

    <section class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs font-bold">
        <a href="{{ route('map.index') }}" class="rounded-2xl bg-white border border-slate-200 hover:border-blue-400 p-4 shadow-sm">
            <p class="text-blue-600 text-sm">Virtual Map Sekolah</p>
            <p class="text-slate-500 font-normal mt-1">Pantau avatar guru/staff di peta virtual 3D</p>
        </a>
        <a href="{{ route('admin.qr-center') }}" class="rounded-2xl bg-white border border-slate-200 hover:border-blue-400 p-4 shadow-sm">
            <p class="text-indigo-600 text-sm">Cetak QR Code</p>
            <p class="text-slate-500 font-normal mt-1">Kartu login, QR gerbang, &amp; QR ruangan</p>
        </a>
        <a href="{{ route('admin.imports') }}" class="rounded-2xl bg-white border border-slate-200 hover:border-blue-400 p-4 shadow-sm">
            <p class="text-emerald-600 text-sm">Import CSV</p>
            <p class="text-slate-500 font-normal mt-1">Import massal guru, staff &amp; ruangan</p>
        </a>
        <a href="{{ route('reports.index') }}" class="rounded-2xl bg-white border border-slate-200 hover:border-blue-400 p-4 shadow-sm">
            <p class="text-amber-600 text-sm">Laporan &amp; Excel</p>
            <p class="text-slate-500 font-normal mt-1">Dashboard chart &amp; export rekap .xlsx</p>
        </a>
        <a href="{{ route('docs.index') }}" class="rounded-2xl bg-white border border-slate-200 hover:border-blue-400 p-4 shadow-sm sm:col-span-4">
            <p class="text-slate-800 text-sm">Dokumentasi &amp; Panduan Lengkap Aplikasi</p>
            <p class="text-slate-500 font-normal mt-1">Panduan operasional seluruh modul lengkap dengan screenshot antarmuka terbaru ({{ config('version.current') }})</p>
        </a>
    </section>

    {{-- Mobile Admin Menu Grid --}}
    <section class="lg:hidden rounded-3xl bg-white border border-slate-200 p-4 grid grid-cols-2 gap-2 text-xs font-bold">
        <a href="{{ route('admin.users') }}" class="px-3 py-2.5 rounded-xl bg-slate-100 text-slate-800">Master Guru &amp; Staff</a>
        <a href="{{ route('admin.rooms') }}" class="px-3 py-2.5 rounded-xl bg-slate-100 text-slate-800">Gedung &amp; Ruangan</a>
        <a href="{{ route('admin.map-studio') }}" class="px-3 py-2.5 rounded-xl bg-indigo-50 text-indigo-800">Studio Konversi Denah</a>
        <a href="{{ route('assignments.index') }}" class="px-3 py-2.5 rounded-xl bg-slate-100 text-slate-800">Jadwal &amp; Ruang Kerja</a>
        <a href="{{ route('admin.settings') }}" class="px-3 py-2.5 rounded-xl bg-slate-100 text-slate-800">Pengaturan Sistem</a>
        <a href="{{ route('docs.index') }}" class="px-3 py-2.5 rounded-xl bg-blue-50 text-blue-800">Dokumentasi Aplikasi</a>
        <a href="{{ route('admin.version-log') }}" class="col-span-2 px-3 py-2.5 rounded-xl bg-slate-100 text-slate-800">Log Versi ({{ config('version.current') }})</a>
    </section>

    @if($earlyCheckoutApprovals->isNotEmpty())
        @include('components.early-checkout-approvals', ['requests' => $earlyCheckoutApprovals])
    @endif

    <section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="rounded-3xl bg-white border border-slate-200 p-5">
            <h2 class="text-sm font-extrabold text-slate-900 mb-3">Aktivitas Ruangan Live</h2>
            <div class="space-y-2">
                @forelse($activeRooms as $act)
                    <div class="rounded-2xl bg-slate-50 border border-slate-100 px-3.5 py-2.5 flex items-center justify-between text-xs">
                        <div>
                            <p class="font-bold text-slate-900">{{ $act->user?->name }}</p>
                            <p class="text-slate-500">{{ $act->room?->name }} ({{ $act->room?->building?->name }})</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 font-bold">{{ $act->last_gps_status?->label() }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">Belum ada sesi ruangan aktif.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-3xl bg-white border border-slate-200 p-5">
            <h2 class="text-sm font-extrabold text-slate-900 mb-3">Absensi Terbaru Hari Ini</h2>
            <div class="space-y-2">
                @forelse($todayAttendances as $att)
                    <div class="rounded-2xl bg-slate-50 border border-slate-100 px-3.5 py-2.5 flex items-center justify-between text-xs">
                        <div>
                            <p class="font-bold text-slate-900">{{ $att->user?->name }}</p>
                            <p class="text-slate-500">Masuk {{ $att->check_in_at?->format('H:i') ?? '-' }} &bull; Pulang {{ $att->check_out_at?->format('H:i') ?? '-' }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full font-bold {{ $att->is_valid ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ $att->status?->label() }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">Belum ada absensi hari ini.</p>
                @endforelse
            </div>
        </div>
    </section>
</div>
@endsection

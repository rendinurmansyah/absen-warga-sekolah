@extends('layouts.app')

@section('title', 'Profil & Jadwal - ' . $user->name)

@section('content')
<div class="space-y-4">
    {{-- Kartu Profil Utama (Foto, Biodata, Jabatan, Tugas Tambahan) --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5">
        <div class="flex items-start gap-4">
            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-20 h-20 rounded-2xl object-cover ring-4 ring-blue-50 shrink-0">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-100 text-blue-700">{{ $user->role->label() }}</span>
                    @if($user->nip)
                        <span class="text-xs font-mono text-slate-500">NIP: {{ $user->nip }}</span>
                    @endif
                </div>
                <h1 class="text-lg font-extrabold text-slate-900 mt-1 leading-snug">{{ $user->name }}</h1>
                <p class="text-sm font-semibold text-indigo-700">{{ $user->position ?? 'Warga Sekolah' }}</p>
                @if($user->additional_duty)
                    <p class="text-xs text-slate-600 mt-0.5">Tugas Tambahan: <span class="font-semibold text-slate-800">{{ $user->additional_duty }}</span></p>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-4 pt-4 border-t border-slate-100 text-xs">
            <div>
                <p class="text-slate-400">Jenis Kelamin</p>
                <p class="font-semibold text-slate-800">{{ $user->gender === 'L' ? 'Laki-laki' : ($user->gender === 'P' ? 'Perempuan' : '-') }}</p>
            </div>
            <div>
                <p class="text-slate-400">No. Telepon / WA</p>
                <p class="font-semibold text-slate-800">{{ $user->phone ?? '-' }}</p>
            </div>
            <div class="col-span-2">
                <p class="text-slate-400">Alamat</p>
                <p class="font-semibold text-slate-800 truncate">{{ $user->address ?? '-' }}</p>
            </div>
        </div>
    </section>

    {{-- Ringkasan Kehadiran Hari Ini & Aksi Cepat --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div class="rounded-3xl bg-white shadow-sm border border-slate-200 p-4 flex items-center justify-between gap-3">
            <div>
                <p class="text-xs text-slate-500 font-medium">Status Absensi Hari Ini</p>
                @if($user->todayAttendance)
                    <p class="text-base font-extrabold text-slate-900 mt-0.5">{{ $user->todayAttendance->status->label() }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Masuk: <strong>{{ $user->todayAttendance->check_in_at?->format('H:i') ?? '-' }}</strong>
                        &bull; Pulang: <strong>{{ $user->todayAttendance->check_out_at?->format('H:i') ?? '-' }}</strong>
                    </p>
                @else
                    <p class="text-base font-extrabold text-amber-600 mt-0.5">Belum Scan Masuk</p>
                    <p class="text-xs text-slate-500 mt-0.5">Scan QR Gerbang untuk absen masuk.</p>
                @endif
            </div>
            <a href="{{ route('attendance.index') }}" class="px-4 py-2.5 rounded-2xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow-sm shrink-0">
                Scan Absen
            </a>
        </div>

        <div class="rounded-3xl bg-white shadow-sm border border-slate-200 p-4 flex items-center justify-between gap-3">
            <div>
                <p class="text-xs text-slate-500 font-medium">Aktivitas Ruangan Saat Ini</p>
                @if($user->activeRoomActivity)
                    <p class="text-base font-extrabold text-emerald-700 mt-0.5">{{ $user->activeRoomActivity->room?->name }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">Masuk pukul {{ $user->activeRoomActivity->entered_at?->format('H:i:s') }} &bull; GPS Aktif</p>
                @else
                    <p class="text-base font-extrabold text-slate-800 mt-0.5">Belum Masuk Ruangan</p>
                    <p class="text-xs text-slate-500 mt-0.5">Scan QR ruangan saat mengajar/bertugas.</p>
                @endif
            </div>
            <a href="{{ route('rooms.scan.index') }}" class="px-4 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-sm shrink-0">
                Scan Ruangan
            </a>
        </div>
    </section>

    {{-- Akses Cepat Petugas / Admin --}}
    @if($user->canManageAcademicAndWorkrooms())
        <section class="rounded-3xl bg-gradient-to-r from-slate-900 to-slate-800 text-white p-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs text-slate-300">Akses {{ $user->role->label() }}</p>
                <p class="text-sm font-bold">Pantau Simulasi Map Sekolah, Jadwal Guru, Ruang Kerja Staff &amp; Rekap</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('map.index') }}" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-xs font-bold">Map Isometrik</a>
                <a href="{{ route('assignments.index') }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-xs font-bold">Jadwal &amp; Ruang Kerja</a>
                <a href="{{ route('reports.index') }}" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-bold">Laporan</a>
            </div>
        </section>
    @endif

    {{-- Konten Khusus Staff: Ruangan Kerja --}}
    @if($user->isStaff() || $user->workRoom)
        <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-extrabold text-slate-900">Ruangan Kerja Saya</h2>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700">Penempatan Resmi</span>
            </div>

            @if($user->workRoom)
                <div class="rounded-2xl bg-indigo-50/70 border border-indigo-100 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold text-indigo-600">{{ $user->workRoom->building?->name }} &bull; Lantai {{ $user->workRoom->floor }}</p>
                        <p class="text-lg font-extrabold text-slate-900">{{ $user->workRoom->name }} ({{ $user->workRoom->code }})</p>
                        @if($user->work_shift)
                            <p class="text-xs text-slate-600 mt-1">Jam / Shift Kerja: <strong>{{ $user->work_shift }}</strong></p>
                        @endif
                    </div>
                    <a href="{{ route('rooms.scan.index') }}" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold text-center">
                        Scan Masuk Ruangan Kerja
                    </a>
                </div>
            @else
                <p class="text-sm text-slate-500">Ruangan kerja belum ditetapkan oleh Petugas/Admin.</p>
            @endif
        </section>
    @endif

    {{-- Konten Khusus Guru: Mata Pelajaran & Jadwal Mengajar --}}
    @if($user->isGuru() || $user->schedules->isNotEmpty())
        <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Mata Pelajaran yang Diampu</h2>
                <div class="flex flex-wrap gap-2 mt-2">
                    @forelse($user->subjects ?? [] as $subject)
                        <span class="px-3 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-100 text-xs font-semibold">{{ $subject }}</span>
                    @empty
                        <span class="text-xs text-slate-400">Belum ada mata pelajaran terdaftar.</span>
                    @endforelse
                </div>
            </div>

            @if($currentSchedule)
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Sedang Berlangsung Sekarang</p>
                    <p class="text-base font-extrabold text-slate-900 mt-0.5">{{ $currentSchedule->subject_name }} &mdash; Kelas {{ $currentSchedule->class_name }}</p>
                    <p class="text-xs text-slate-600 mt-0.5">
                        {{ substr($currentSchedule->start_time, 0, 5) }} - {{ substr($currentSchedule->end_time, 0, 5) }}
                        &bull; {{ $currentSchedule->room?->name }} ({{ $currentSchedule->room?->building?->name }})
                    </p>
                </div>
            @endif

            <div>
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-sm font-extrabold text-slate-900">Jadwal Mengajar</h3>
                    <span class="text-xs text-slate-400">Diatur oleh Admin / Petugas</span>
                </div>

                @if($schedulesByDay->isEmpty())
                    <p class="text-sm text-slate-500">Belum ada jadwal mengajar yang ditambahkan.</p>
                @else
                    <div class="space-y-3">
                        @foreach($schedulesByDay as $day => $items)
                            <div class="rounded-2xl border {{ (int) $day === now()->dayOfWeekIso ? 'border-blue-300 bg-blue-50/40' : 'border-slate-100 bg-slate-50/60' }} p-3">
                                <div class="flex items-center justify-between mb-2">
                                    <p class="text-xs font-extrabold uppercase tracking-wide {{ (int) $day === now()->dayOfWeekIso ? 'text-blue-700' : 'text-slate-600' }}">
                                        {{ $items->first()->day_name }}
                                        @if((int) $day === now()->dayOfWeekIso)
                                            <span class="ml-1 px-2 py-0.5 rounded-full bg-blue-600 text-white text-[10px]">Hari Ini</span>
                                        @endif
                                    </p>
                                </div>
                                <div class="space-y-2">
                                    @foreach($items as $schedule)
                                        <div class="rounded-xl bg-white border border-slate-100 px-3 py-2.5 flex items-center justify-between gap-2 text-xs">
                                            <div>
                                                <p class="font-bold text-slate-900">{{ $schedule->subject_name }} <span class="text-blue-600">({{ $schedule->class_name }})</span></p>
                                                <p class="text-slate-500">{{ $schedule->room?->name }} &bull; {{ $schedule->room?->building?->name }}</p>
                                            </div>
                                            <span class="font-mono font-bold text-slate-700 bg-slate-100 px-2.5 py-1 rounded-lg shrink-0">
                                                {{ substr($schedule->start_time, 0, 5) }} - {{ substr($schedule->end_time, 0, 5) }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif
</div>
@endsection

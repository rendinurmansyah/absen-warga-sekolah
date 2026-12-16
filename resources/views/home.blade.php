@extends('layouts.app')

@section('title', 'Profil & Jadwal - ' . $user->name)

@section('content')
<div class="space-y-4" x-data="profileEditor({ avatarUrl: @js($user->avatar_url) })">
    {{-- Kartu Profil Utama (Banner, Foto Berbingkai, Biodata, Jabatan, Tugas Tambahan) --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 overflow-hidden">
        <div class="min-h-28 bg-gradient-to-r from-[#587699] via-[#6b86a4] to-[#566b7d] relative px-4 sm:px-5 pt-4 pb-16 sm:pb-14 flex items-start justify-between gap-2">
            <span class="min-w-0 px-3 py-1 rounded-2xl sm:rounded-full text-[11px] leading-snug font-bold bg-white/15 text-white backdrop-blur-xs border border-white/20">
                {{ $user->role->label() }}
                @if($user->isGuru())
                    ({{ $user->isGuruTidakTetap() ? 'GTT' : 'GTY' }})
                @endif
                &bull; {{ $schoolName }}
            </span>
            <button type="button"
                    @click="openModal = true"
                    class="shrink-0 whitespace-nowrap px-3 sm:px-3.5 py-1.5 rounded-xl bg-white/95 hover:bg-white text-slate-900 text-[11px] sm:text-xs font-extrabold shadow-sm transition">
                Edit Profil &amp; Foto
            </button>
        </div>

        <div class="px-5 pb-5">
            <div class="flex flex-col sm:flex-row sm:items-end gap-4 -mt-12 relative z-10">
                <div class="relative w-24 h-24 shrink-0">
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-24 h-24 rounded-3xl object-cover ring-4 ring-white shadow-lg bg-white">
                    <span class="absolute -bottom-1 -right-1 w-5 h-5 rounded-full bg-emerald-500 ring-2 ring-white" title="Akun Aktif"></span>
                </div>
                <div class="min-w-0 flex-1 pt-1">
                    <div class="flex flex-wrap items-center gap-2">
                        @if($user->nip)
                            <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-xs font-mono font-bold text-slate-600">NUPTK: {{ $user->nip }}</span>
                        @endif
                        @if($user->unit)
                            <span class="px-2.5 py-0.5 rounded-lg bg-emerald-50 text-xs font-bold text-emerald-700 border border-emerald-200">{{ $user->unit->label() }}</span>
                        @endif
                        @if($user->additional_duty)
                            <span class="px-2.5 py-0.5 rounded-lg bg-indigo-50 text-xs font-bold text-indigo-700">{{ $user->additional_duty }}</span>
                        @endif
                    </div>
                    <h1 class="text-xl font-extrabold text-slate-900 mt-1 leading-snug">{{ $user->name }}</h1>
                    <p class="text-sm font-semibold text-blue-700">{{ $user->position ?? 'Warga Sekolah' }}</p>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-5 pt-4 border-t border-slate-100 text-xs">
                <div class="rounded-2xl bg-slate-50 p-3">
                    <p class="text-slate-400">Jenis Kelamin</p>
                    <p class="font-bold text-slate-800 mt-0.5">{{ $user->gender === 'L' ? 'Laki-laki' : ($user->gender === 'P' ? 'Perempuan' : '-') }}</p>
                </div>
                <div class="rounded-2xl bg-slate-50 p-3">
                    <p class="text-slate-400">No. Telepon / WA</p>
                    <p class="font-bold text-slate-800 mt-0.5">{{ $user->phone ?? '-' }}</p>
                </div>
                <div class="rounded-2xl bg-slate-50 p-3">
                    <p class="text-slate-400">Email</p>
                    <p class="font-bold text-slate-800 mt-0.5 truncate">{{ $user->email ?? '-' }}</p>
                </div>
                <div class="rounded-2xl bg-slate-50 p-3">
                    <p class="text-slate-400">Alamat</p>
                    <p class="font-bold text-slate-800 mt-0.5 truncate">{{ $user->address ?? '-' }}</p>
                </div>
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
                    @if($user->activeOutOfSchoolPermit)
                        <p class="text-[11px] font-bold text-amber-700 mt-1">
                            Sedang di luar: {{ $user->activeOutOfSchoolPermit->typeLabel() }} (sejak {{ $user->activeOutOfSchoolPermit->departed_at?->format('H:i') }})
                        </p>
                    @endif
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

    {{-- Akses Cepat Pimpinan / Pengelola / Admin --}}
    @if($user->canManageAcademicAndWorkrooms())
        <section class="rounded-3xl bg-gradient-to-r from-[#4b5d6d] to-[#5f7486] text-white p-4 flex flex-wrap items-center justify-between gap-3 shadow-sm">
            <div>
                <p class="text-xs text-slate-300">Akses {{ $user->role->label() }}</p>
                <p class="text-sm font-bold">
                    @if($user->isKepsek())
                        Pantau Virtual Map Sekolah, Laporan Kehadiran &amp; Supervisi Akademik
                    @elseif($user->isKurikulum())
                        Kelola Jadwal Pelajaran Guru, Pantau Virtual Map &amp; Rekap Mengajar
                    @elseif($user->isStafKepegawaian())
                        Kelola Data Pegawai, Penempatan Ruang Kerja Staff &amp; Monitoring Absensi
                    @else
                        Pantau Virtual Map Sekolah, Jadwal Guru, Ruang Kerja Staff &amp; Rekap
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('map.index') }}" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-xs font-bold">Virtual Map</a>
                <a href="{{ route('assignments.index') }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-xs font-bold">
                    {{ $user->isKurikulum() ? 'Jadwal Guru' : ($user->isStafKepegawaian() ? 'Ruang Kerja Staff' : 'Jadwal & Ruang') }}
                </a>
                @if($user->canManageUsers())
                    <a href="{{ route('admin.users') }}" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-xs font-bold">Data Pegawai</a>
                    <a href="{{ route('docs.index') }}" class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-xs font-bold">Dokumentasi</a>
                @endif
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
                <p class="text-sm text-slate-500">Ruangan kerja belum ditetapkan oleh Staf Kepegawaian / Admin.</p>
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
                    <span class="text-xs text-slate-400">Diatur oleh Kurikulum / Admin</span>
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

    {{-- Modal Edit Profil & Foto Mandiri --}}
    <div x-show="openModal"
         x-cloak
         @keydown.escape.window="openModal = false"
         @click.self="openModal = false"
         class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full shadow-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-blue-300 font-bold">Profil Saya</p>
                    <h2 class="text-base font-extrabold">Perbarui Biodata &amp; Foto</h2>
                </div>
                <button type="button" @click="openModal = false" class="px-3 py-1 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold">Tutup</button>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="p-5 space-y-4">
                @csrf
                @method('PUT')

                <div class="flex items-center gap-4 bg-slate-50 border border-slate-200 rounded-2xl p-3.5">
                    <img :src="previewPhotoUrl" alt="Preview" class="w-16 h-16 rounded-2xl object-cover ring-2 ring-white shadow">
                    <div class="flex-1 text-xs space-y-1">
                        <label class="block font-bold text-slate-700">Foto Profil</label>
                        <input type="file" name="photo" accept="image/*" @change="onFileChange($event)"
                               class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:bg-blue-600 file:text-white file:font-bold">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">No. Telepon / WhatsApp</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jenis Kelamin</label>
                        <select name="gender" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                            <option value="">-- Pilih --</option>
                            <option value="L" @selected(old('gender', $user->gender) === 'L')>Laki-laki</option>
                            <option value="P" @selected(old('gender', $user->gender) === 'P')>Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jabatan (Info)</label>
                        <input type="text" value="{{ $user->position ?? '-' }}" disabled class="w-full rounded-xl border border-slate-100 bg-slate-100 text-slate-500 px-3 py-2">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">Alamat</label>
                        <textarea name="address" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2">{{ old('address', $user->address) }}</textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="openModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-xs font-bold text-slate-700">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow">Simpan Profil</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('profileEditor', ({ avatarUrl }) => ({
        openModal: false,
        previewPhotoUrl: avatarUrl,
        onFileChange(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (e) => {
                this.previewPhotoUrl = e.target.result;
            };
            reader.readAsDataURL(file);
        },
    }));
});
</script>
@endpush
@endsection

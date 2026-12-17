@extends('layouts.app')

@section('title', 'Kelola Jadwal Guru & Ruangan Kerja Staff')

@section('content')
@php
    $canManageSchedules = auth()->user()?->canManageSchedules();
    $canManageWorkrooms = auth()->user()?->canManageWorkrooms();
    $canManageSpecialAttendance = auth()->user()?->canManageSchedules() || auth()->user()?->canManageUsers();
@endphp
<div class="space-y-5">
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5">
        <h1 class="text-lg font-extrabold text-slate-900">Kelola Jadwal Guru &amp; Ruangan Kerja Staff</h1>
        <p class="text-xs text-slate-500 mt-0.5">
            Jadwal mengajar dikelola oleh <strong>Kurikulum &amp; Admin</strong>; penempatan ruang kerja &amp; shift staff dikelola oleh <strong>Staf Kepegawaian &amp; Admin</strong>; <strong>Kepala Sekolah</strong> memantau seluruh penempatan.
        </p>
    </section>

    {{-- PERSETUJUAN IZIN PULANG LEBIH AWAL --}}
    @include('components.early-checkout-approvals', ['requests' => $earlyCheckoutApprovals])

    {{-- BAGIAN KHUSUS: ABSEN KHUSUS GURU TIDAK TETAP (GTT) HARI INI --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Absen Khusus Hari Ini (Guru Tidak Tetap / GTT)</h2>
                <p class="text-[11px] text-slate-500">
                    GTT otomatis mengikuti jam jadwal mengajar pertama s.d. terakhir. Gunakan tombol khusus ini jika GTT hadir di hari tanpa jadwal (rapat, piket, atau guru pengganti).
                </p>
            </div>
            <span class="px-3 py-1 rounded-full bg-amber-50 text-amber-800 text-[11px] font-bold">
                {{ today()->translatedFormat('l, d M Y') }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead>
                <tr class="border-b border-slate-200 text-slate-400 uppercase">
                    <th class="py-2 pr-3">Nama Guru (GTT)</th>
                    <th class="py-2 pr-3">Jadwal Hari Ini</th>
                    <th class="py-2 pr-3">Status Izin Khusus</th>
                    @if($canManageSpecialAttendance)
                        <th class="py-2 text-right">Tombol Khusus</th>
                    @endif
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse($gttUsers as $gtt)
                    @php
                        $todayMin = $gtt->schedules->min('start_time');
                        $todayMax = $gtt->schedules->max('end_time');
                        $grant = $gtt->todaySpecialAttendanceGrant;
                    @endphp
                    <tr>
                        <td class="py-2.5 pr-3 font-bold text-slate-900">
                            {{ $gtt->name }}
                            <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">GTT</span>
                            @if($gtt->unit)
                                <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">{{ $gtt->unit->shortLabel() }}</span>
                            @endif
                        </td>
                        <td class="py-2.5 pr-3 font-mono">
                            @if($gtt->schedules->isNotEmpty())
                                <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 font-bold">
                                    {{ substr((string) $todayMin, 0, 5) }} - {{ substr((string) $todayMax, 0, 5) }} ({{ $gtt->schedules->count() }} sesi)
                                </span>
                            @else
                                <span class="text-slate-400">Tidak ada jadwal hari ini</span>
                            @endif
                        </td>
                        <td class="py-2.5 pr-3">
                            @if($grant)
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Aktif</span>
                                <span class="text-[11px] text-slate-500 ml-1">{{ $grant->reason }}</span>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        @if($canManageSpecialAttendance)
                            <td class="py-2.5 text-right">
                                <form method="POST" action="{{ route('assignments.special-attendance.toggle', $gtt) }}" class="inline-flex items-center gap-1.5 justify-end">
                                    @csrf
                                    @if(! $grant)
                                        <input type="text" name="reason" placeholder="Catatan (mis: Rapat / Inval)" maxlength="255" class="rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] w-44">
                                    @endif
                                    <button type="submit" class="px-3 py-1 rounded-lg font-bold {{ $grant ? 'bg-rose-50 hover:bg-rose-100 text-rose-700' : 'bg-indigo-600 hover:bg-indigo-500 text-white' }}">
                                        {{ $grant ? 'Batalkan Absen Khusus' : 'Aktifkan Absen Khusus' }}
                                    </button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canManageSpecialAttendance ? 4 : 3 }}" class="py-4 text-center text-slate-400">Belum ada akun Guru Tidak Tetap (GTT).</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- BAGIAN 1: TAMBAH & DAFTAR JADWAL PELAJARAN GURU --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Jadwal Pelajaran Guru</h2>
                @if(! $canManageSchedules)
                    <p class="text-[11px] text-slate-400">Mode pantau (perubahan jadwal dilakukan oleh Kurikulum / Admin)</p>
                @endif
            </div>
            <form method="GET" action="{{ route('assignments.index') }}" class="flex items-center gap-2">
                <select name="guru_id" onchange="this.form.submit()" class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs">
                    <option value="">Semua Guru</option>
                    @foreach($gurus as $guru)
                        <option value="{{ $guru->id }}" @selected($selectedGuruId === $guru->id)>{{ $guru->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        @if($canManageSchedules)
            @if(session('import_result'))
                @php $res = session('import_result'); @endphp
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 space-y-1.5 text-xs text-emerald-900">
                    <h3 class="font-extrabold text-sm">{{ $res['title'] }}</h3>
                    <p>Baru ditambahkan: <strong>{{ $res['imported'] }}</strong> &bull; Diperbarui: <strong>{{ $res['updated'] }}</strong> &bull; Dilewati: <strong>{{ $res['skipped'] }}</strong></p>
                    @if(!empty($res['errors']))
                        <ul class="list-disc list-inside text-rose-700 max-h-36 overflow-y-auto">
                            @foreach($res['errors'] as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif

            {{-- Import Massal Jadwal Guru via CSV --}}
            <div class="rounded-2xl border border-indigo-200 bg-indigo-50/40 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wide">Import Massal Jadwal Mengajar (CSV)</h3>
                        <p class="text-[11px] text-slate-600 mt-0.5">
                            Kolom: <code class="bg-white/80 px-1.5 py-0.5 rounded border border-indigo-100">nuptk, nama_guru, kode_ruangan, hari, jam_mulai, jam_selesai, mapel, kelas, catatan</code>
                        </p>
                    </div>
                    <a href="{{ route('assignments.schedules.template') }}" class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-50 border border-indigo-200 text-xs font-bold text-indigo-700 shadow-2xs shrink-0">
                        Download Template CSV
                    </a>
                </div>

                <form method="POST" action="{{ route('assignments.schedules.import') }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row sm:items-center gap-3">
                    @csrf
                    <input type="file" name="csv_file" accept=".csv,.txt" required class="flex-1 text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:bg-indigo-600 file:text-white file:font-bold">
                    <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 shrink-0 cursor-pointer">
                        <input type="checkbox" name="replace_existing" value="1" class="rounded border-slate-300">
                        Ganti jadwal lama guru di file
                    </label>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold shadow-sm shrink-0">
                        Upload &amp; Import Jadwal
                    </button>
                </form>
            </div>

            <form method="POST" action="{{ route('assignments.schedules.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 bg-slate-50 border border-slate-100 rounded-2xl p-4">
            @csrf
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Guru</label>
                <select name="user_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                    @foreach($gurus as $guru)
                        <option value="{{ $guru->id }}">{{ $guru->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Ruangan Mengajar</label>
                <select name="room_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                    @foreach($rooms as $room)
                        <option value="{{ $room->id }}">{{ $room->code }} - {{ $room->name }} ({{ $room->building?->code }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Hari</label>
                <select name="day_of_week" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                    <option value="1">Senin</option>
                    <option value="2">Selasa</option>
                    <option value="3">Rabu</option>
                    <option value="4">Kamis</option>
                    <option value="5">Jumat</option>
                    <option value="6">Sabtu</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Mulai</label>
                    <input type="time" name="start_time" value="07:30" required class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Selesai</label>
                    <input type="time" name="end_time" value="09:00" required class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs">
                </div>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Mata Pelajaran</label>
                <input type="text" name="subject_name" required placeholder="Contoh: Matematika" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Kelas / Rombel</label>
                <input type="text" name="class_name" required placeholder="Contoh: XI-IPA 1" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Catatan (Opsional)</label>
                <input type="text" name="notes" placeholder="Catatan singkat" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full py-2 px-4 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow-sm">
                    + Tambah Jadwal
                </button>
            </div>
        </form>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead>
                <tr class="border-b border-slate-200 text-slate-400 uppercase">
                    <th class="py-2 pr-3">Hari &amp; Jam</th>
                    <th class="py-2 pr-3">Guru</th>
                    <th class="py-2 pr-3">Mata Pelajaran</th>
                    <th class="py-2 pr-3">Kelas</th>
                    <th class="py-2 pr-3">Ruangan</th>
                    @if($canManageSchedules)
                        <th class="py-2 text-right">Aksi</th>
                    @endif
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse($schedules as $schedule)
                    <tr>
                        <td class="py-2.5 pr-3">
                            <span class="font-bold text-slate-900">{{ $schedule->day_name }}</span>
                            <span class="font-mono text-slate-500 ml-1">{{ substr($schedule->start_time, 0, 5) }} - {{ substr($schedule->end_time, 0, 5) }}</span>
                        </td>
                        <td class="py-2.5 pr-3 font-bold text-slate-900">
                            {{ $schedule->user?->name }}
                            @if($schedule->user?->isGuruTidakTetap())
                                <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">GTT</span>
                            @endif
                        </td>
                        <td class="py-2.5 pr-3">{{ $schedule->subject_name }}</td>
                        <td class="py-2.5 pr-3 font-semibold text-blue-700">{{ $schedule->class_name }}</td>
                        <td class="py-2.5 pr-3">{{ $schedule->room?->name }} ({{ $schedule->room?->building?->code }})</td>
                        @if($canManageSchedules)
                            <td class="py-2.5 text-right">
                                <form method="POST" action="{{ route('assignments.schedules.destroy', $schedule) }}" onsubmit="return confirm('Hapus jadwal ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold">Hapus</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canManageSchedules ? 6 : 5 }}" class="py-5 text-center text-slate-400">Belum ada jadwal mengajar.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- BAGIAN 2: PENEMPATAN RUANGAN KERJA STAFF --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">Ruangan Kerja Staff</h2>
            @if(! $canManageWorkrooms)
                <p class="text-[11px] text-slate-400">Mode pantau (penempatan ruang kerja dikelola oleh Staf Kepegawaian / Admin)</p>
            @endif
        </div>
        <div class="space-y-3">
            @forelse($staffs as $staff)
                @if($canManageWorkrooms)
                    <form method="POST" action="{{ route('assignments.staff.update', $staff) }}" class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                        @csrf
                        @method('PUT')
                        <div>
                            <p class="text-xs font-extrabold text-slate-900">{{ $staff->name }}</p>
                            <p class="text-[11px] text-slate-500">
                                {{ $staff->position ?? 'Staff' }} &bull; NUPTK: {{ $staff->nip ?? '-' }}
                                @if($staff->unit)
                                    &bull; <span class="font-semibold text-emerald-700">{{ $staff->unit->label() }}</span>
                                @endif
                            </p>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Ruangan Kerja</label>
                            <select name="work_room_id" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                                <option value="">-- Belum Ditetapkan --</option>
                                @foreach($rooms as $room)
                                    <option value="{{ $room->id }}" @selected($staff->work_room_id === $room->id)>
                                        {{ $room->code }} - {{ $room->name }} ({{ $room->building?->name }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Jam / Shift Kerja</label>
                            <input type="text" name="work_shift" value="{{ $staff->work_shift }}" placeholder="Contoh: Senin-Jumat 07:00-15:00" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                        </div>
                        <div>
                            <button type="submit" class="w-full py-2 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold">
                                Simpan Ruangan Kerja
                            </button>
                        </div>
                    </form>
                @else
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 grid grid-cols-1 md:grid-cols-3 gap-3 items-center text-xs">
                        <div>
                            <p class="font-extrabold text-slate-900">{{ $staff->name }}</p>
                            <p class="text-[11px] text-slate-500">{{ $staff->position ?? 'Staff' }} &bull; NUPTK: {{ $staff->nip ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] text-slate-400">Ruangan Kerja</p>
                            <p class="font-bold text-slate-800">{{ $staff->workRoom ? $staff->workRoom->code . ' - ' . $staff->workRoom->name : 'Belum Ditetapkan' }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] text-slate-400">Jam / Shift Kerja</p>
                            <p class="font-bold text-slate-800">{{ $staff->work_shift ?? '-' }}</p>
                        </div>
                    </div>
                @endif
            @empty
                <p class="text-xs text-slate-500">Belum ada akun Staff yang terdaftar.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection

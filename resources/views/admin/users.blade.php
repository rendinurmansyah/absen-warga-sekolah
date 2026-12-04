@extends('layouts.app')

@section('title', 'Master Data Guru & Staff')

@section('content')
<div class="space-y-4">
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-lg font-extrabold text-slate-900">Data Guru, Staff, Petugas &amp; Admin</h1>
                <p class="text-xs text-slate-500">Setiap pengguna otomatis mendapatkan kode QR login terenkripsi.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.qr-center') }}" class="px-3.5 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold">Cetak Kartu QR</a>
                <a href="{{ route('admin.imports') }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">Import CSV</a>
            </div>
        </div>

        {{-- Form Tambah Warga Sekolah --}}
        <form method="POST" action="{{ route('admin.users.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 bg-slate-50 border border-slate-100 rounded-2xl p-4">
            @csrf
            <input type="text" name="nip" placeholder="NIP / ID Pegawai" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="text" name="name" required placeholder="Nama Lengkap *" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <select name="role" required class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                @foreach($roles as $role)
                    <option value="{{ $role->value }}">{{ $role->label() }}</option>
                @endforeach
            </select>
            <select name="gender" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                <option value="">Jenis Kelamin</option>
                <option value="L">Laki-laki</option>
                <option value="P">Perempuan</option>
            </select>
            <input type="text" name="phone" placeholder="No. HP / WhatsApp" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="text" name="position" placeholder="Jabatan (misal: Guru Matematika)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="text" name="additional_duty" placeholder="Tugas Tambahan (misal: Wali Kelas)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="text" name="subjects_text" placeholder="Mapel (pisahkan koma, untuk Guru)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <select name="work_room_id" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                <option value="">Ruangan Kerja (khusus Staff)</option>
                @foreach($rooms as $room)
                    <option value="{{ $room->id }}">{{ $room->code }} - {{ $room->name }}</option>
                @endforeach
            </select>
            <input type="text" name="work_shift" placeholder="Shift Kerja Staff" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="file" name="photo" accept="image/*" class="text-xs text-slate-500">
            <button type="submit" class="py-2 px-4 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold">+ Tambah &amp; Generate QR</button>
        </form>

        {{-- Filter Role --}}
        <div class="flex flex-wrap gap-2 text-xs">
            <a href="{{ route('admin.users') }}" class="px-3 py-1.5 rounded-lg font-bold {{ $roleFilter === '' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600' }}">Semua</a>
            @foreach($roles as $role)
                <a href="{{ route('admin.users', ['role' => $role->value]) }}" class="px-3 py-1.5 rounded-lg font-bold {{ $roleFilter === $role->value ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $role->label() }}</a>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead>
                <tr class="border-b border-slate-200 text-slate-400 uppercase">
                    <th class="py-2 pr-3">Nama &amp; NIP</th>
                    <th class="py-2 pr-3">Role</th>
                    <th class="py-2 pr-3">Jabatan / Mapel / Ruang Kerja</th>
                    <th class="py-2 pr-3">Versi QR</th>
                    <th class="py-2 text-right">Aksi</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @foreach($users as $item)
                    <tr>
                        <td class="py-2.5 pr-3">
                            <div class="flex items-center gap-2.5">
                                <img src="{{ $item->avatar_url }}" class="w-8 h-8 rounded-full object-cover">
                                <div>
                                    <p class="font-bold text-slate-900">{{ $item->name }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $item->nip ?? '-' }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="py-2.5 pr-3">
                            <span class="px-2 py-0.5 rounded-full font-bold bg-blue-50 text-blue-700">{{ $item->role->label() }}</span>
                        </td>
                        <td class="py-2.5 pr-3">
                            <p class="font-semibold text-slate-800">{{ $item->position ?? '-' }}</p>
                            @if($item->additional_duty)
                                <p class="text-[11px] text-slate-500">Tugas: {{ $item->additional_duty }}</p>
                            @endif
                            @if(!empty($item->subjects))
                                <p class="text-[11px] text-indigo-600">Mapel: {{ implode(', ', $item->subjects) }}</p>
                            @endif
                            @if($item->workRoom)
                                <p class="text-[11px] text-emerald-700">Ruang Kerja: {{ $item->workRoom->name }}</p>
                            @endif
                        </td>
                        <td class="py-2.5 pr-3 font-mono">v{{ $item->token_version }}</td>
                        <td class="py-2.5 text-right">
                            <div class="inline-flex gap-1.5">
                                <form method="POST" action="{{ route('admin.users.regenerate-qr', $item) }}">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold">Reset QR</button>
                                </form>
                                @if($item->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.destroy', $item) }}" onsubmit="return confirm('Hapus pengguna ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

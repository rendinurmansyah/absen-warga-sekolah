@extends('layouts.app')

@section('title', 'Import Data CSV')

@section('content')
<div class="space-y-5">
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5">
        <h1 class="text-lg font-extrabold text-slate-900">Import Data Massal via CSV</h1>
        <p class="text-xs text-slate-500 mt-0.5">Data guru, staff, dan ruangan yang di-import otomatis mendapatkan QR Code terenkripsi.</p>
    </section>

    @if(session('import_result'))
        @php $res = session('import_result'); @endphp
        <section class="rounded-3xl bg-emerald-50 border border-emerald-200 p-5 space-y-2 text-xs text-emerald-900">
            <h2 class="font-extrabold text-sm">{{ $res['title'] }}</h2>
            <p>Baru ditambahkan: <strong>{{ $res['imported'] }}</strong> &bull; Diperbarui: <strong>{{ $res['updated'] }}</strong> &bull; Dilewati: <strong>{{ $res['skipped'] }}</strong></p>
            @if(!empty($res['errors']))
                <ul class="list-disc list-inside text-rose-700">
                    @foreach($res['errors'] as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif

    <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
        {{-- Import Guru & Staff --}}
        <div class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Import CSV Guru &amp; Staff</h2>
                <p class="text-xs text-slate-500 mt-1">Kolom: <code class="text-[11px] bg-slate-100 px-1 rounded">nuptk, name, role, employment_type, unit, phone, gender, position, additional_duty, subjects, work_room_code, work_shift, address</code></p>
            </div>
            <a href="{{ route('admin.imports.template', 'users') }}" class="inline-block px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700">
                Download Template CSV Guru/Staff
            </a>
            <form method="POST" action="{{ route('admin.imports.users') }}" enctype="multipart/form-data" class="space-y-3 pt-2 border-t border-slate-100">
                @csrf
                <input type="file" name="csv_file" accept=".csv,.txt" required class="w-full text-xs text-slate-600">
                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold">
                    Upload &amp; Import Guru/Staff
                </button>
            </form>
        </div>

        {{-- Import Ruangan --}}
        <div class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Import CSV Ruangan</h2>
                <p class="text-xs text-slate-500 mt-1">Kolom: <code class="text-[11px] bg-slate-100 px-1 rounded">building_code, floor, code, name, type, iso_x, iso_y, iso_w, iso_h, latitude, longitude, radius_meters</code></p>
            </div>
            <a href="{{ route('admin.imports.template', 'rooms') }}" class="inline-block px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700">
                Download Template CSV Ruangan
            </a>
            <form method="POST" action="{{ route('admin.imports.rooms') }}" enctype="multipart/form-data" class="space-y-3 pt-2 border-t border-slate-100">
                @csrf
                <input type="file" name="csv_file" accept=".csv,.txt" required class="w-full text-xs text-slate-600">
                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold">
                    Upload &amp; Import Ruangan
                </button>
            </form>
        </div>

        {{-- Import Jadwal Mengajar Guru --}}
        <div class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Import CSV Jadwal Mengajar</h2>
                <p class="text-xs text-slate-500 mt-1">Kolom: <code class="text-[11px] bg-slate-100 px-1 rounded">nuptk, nama_guru, kode_ruangan, hari, jam_mulai, jam_selesai, mapel, kelas, catatan</code></p>
            </div>
            <a href="{{ route('admin.imports.template', 'schedules') }}" class="inline-block px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700">
                Download Template CSV Jadwal
            </a>
            <form method="POST" action="{{ route('admin.imports.schedules') }}" enctype="multipart/form-data" class="space-y-3 pt-2 border-t border-slate-100">
                @csrf
                <input type="file" name="csv_file" accept=".csv,.txt" required class="w-full text-xs text-slate-600">
                <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-600 cursor-pointer">
                    <input type="checkbox" name="replace_existing" value="1" class="rounded border-slate-300">
                    Ganti jadwal lama milik guru di file
                </label>
                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold">
                    Upload &amp; Import Jadwal
                </button>
            </form>
        </div>
    </section>
</div>
@endsection

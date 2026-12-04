@extends('layouts.app')

@section('title', 'Kelola Gedung & Ruangan')

@section('content')
<div class="space-y-5">
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
        <div>
            <h1 class="text-lg font-extrabold text-slate-900">Kelola Gedung &amp; Ruangan (Isometrik + GPS)</h1>
            <p class="text-xs text-slate-500">Atur koordinat denah isometrik, upload denah kustom per gedung, dan atur koordinat GPS tiap ruangan.</p>
        </div>

        {{-- Tambah Gedung --}}
        <form method="POST" action="{{ route('admin.buildings.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 bg-slate-50 border border-slate-100 rounded-2xl p-4">
            @csrf
            <input type="text" name="code" required placeholder="Kode (GD-D) *" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="text" name="name" required placeholder="Nama Gedung *" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="number" name="floors" value="2" min="1" max="10" required placeholder="Jml Lantai" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="number" name="iso_x" value="200" required placeholder="Iso X" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="number" name="iso_y" value="200" required placeholder="Iso Y" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="text" name="description" placeholder="Deskripsi singkat" class="sm:col-span-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="number" name="radius_meters" value="70" required placeholder="Radius GPS (m)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="file" name="map_image" accept="image/*" class="text-xs text-slate-500">
            <button type="submit" class="py-2 px-4 rounded-xl bg-slate-900 text-white text-xs font-bold">+ Tambah Gedung</button>
        </form>

        {{-- Tambah Ruangan --}}
        <form method="POST" action="{{ route('admin.rooms.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 bg-blue-50/50 border border-blue-100 rounded-2xl p-4">
            @csrf
            <select name="building_id" required class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                @foreach($buildings as $b)
                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                @endforeach
            </select>
            <input type="number" name="floor" value="1" min="1" max="10" required placeholder="Lantai" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="text" name="code" required placeholder="Kode (A-106)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="text" name="name" required placeholder="Nama Ruangan" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <select name="type" required class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                <option value="kelas">Kelas</option>
                <option value="lab">Laboratorium</option>
                <option value="kantor">Kantor / Staff</option>
                <option value="perpus">Perpustakaan</option>
                <option value="aula">Aula</option>
            </select>
            <input type="number" name="radius_meters" value="35" required placeholder="Radius GPS (m)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="number" name="iso_x" value="100" required placeholder="Iso X" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="number" name="iso_y" value="100" required placeholder="Iso Y" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="number" name="iso_w" value="140" required placeholder="Lebar Iso" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="number" name="iso_h" value="100" required placeholder="Tinggi Iso" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="text" name="latitude" placeholder="Latitude (opsional)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="text" name="longitude" placeholder="Longitude (opsional)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <button type="submit" class="sm:col-span-2 lg:col-span-6 py-2 px-4 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold">
                + Tambah Ruangan &amp; Generate QR Otomatis
            </button>
        </form>
    </section>

    {{-- Daftar Gedung dan Ruangan --}}
    @foreach($buildings as $building)
        <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">{{ $building->name }} ({{ $building->code }})</h2>
                    <p class="text-xs text-slate-500">{{ $building->floors }} Lantai &bull; Iso ({{ $building->iso_x }}, {{ $building->iso_y }}) &bull; {{ $building->rooms->count() }} Ruangan</p>
                </div>
                <form method="POST" action="{{ route('admin.buildings.update', $building) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2 text-xs">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="code" value="{{ $building->code }}">
                    <input type="hidden" name="name" value="{{ $building->name }}">
                    <input type="hidden" name="floors" value="{{ $building->floors }}">
                    <input type="hidden" name="iso_x" value="{{ $building->iso_x }}">
                    <input type="hidden" name="iso_y" value="{{ $building->iso_y }}">
                    <input type="hidden" name="radius_meters" value="{{ $building->radius_meters }}">
                    <label class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-semibold cursor-pointer">
                        Upload Denah Asli
                        <input type="file" name="map_image" accept="image/*" class="hidden" onchange="this.form.submit()">
                    </label>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead>
                    <tr class="border-b border-slate-200 text-slate-400 uppercase">
                        <th class="py-2 pr-3">Kode</th>
                        <th class="py-2 pr-3">Nama Ruangan</th>
                        <th class="py-2 pr-3">Lt.</th>
                        <th class="py-2 pr-3">Iso (X,Y)</th>
                        <th class="py-2 pr-3">Koordinat GPS &amp; Radius</th>
                        <th class="py-2 text-right">Aksi</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach($building->rooms as $room)
                        <tr>
                            <td class="py-2 pr-3 font-mono font-bold text-blue-700">{{ $room->code }}</td>
                            <td class="py-2 pr-3 font-bold text-slate-900">{{ $room->name }}</td>
                            <td class="py-2 pr-3">{{ $room->floor }}</td>
                            <td class="py-2 pr-3 font-mono">{{ $room->iso_x }}, {{ $room->iso_y }}</td>
                            <td class="py-2 pr-3 font-mono text-[11px]">{{ $room->latitude ?? '-' }}, {{ $room->longitude ?? '-' }} ({{ $room->radius_meters }}m)</td>
                            <td class="py-2 text-right">
                                <div class="inline-flex gap-1.5">
                                    <form method="POST" action="{{ route('admin.rooms.regenerate-qr', $room) }}">
                                        @csrf
                                        <button type="submit" class="px-2 py-1 rounded-lg bg-amber-50 text-amber-800 font-bold">Reset QR</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.rooms.destroy', $room) }}" onsubmit="return confirm('Hapus ruangan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2 py-1 rounded-lg bg-rose-50 text-rose-700 font-bold">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
</div>
@endsection

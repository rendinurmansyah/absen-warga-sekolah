@extends('layouts.app')

@section('title', 'Kelola Gedung & Ruangan')

@section('content')
<div class="space-y-5" x-data="roomsGpsManager()">
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
        <div>
            <h1 class="text-lg font-extrabold text-slate-900">Kelola Gedung &amp; Ruangan (Isometrik + GPS Ketat)</h1>
            <p class="text-xs text-slate-500">Atur koordinat denah isometrik, upload denah kustom per gedung, dan kalibrasi koordinat GPS serta radius ketat tiap ruangan.</p>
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
            <input type="number" name="radius_meters" value="10" min="2" max="300" required placeholder="Radius GPS (m)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="number" name="iso_x" value="100" required placeholder="Iso X" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="number" name="iso_y" value="100" required placeholder="Iso Y" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="number" name="iso_w" value="140" required placeholder="Lebar Iso" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="number" name="iso_h" value="100" required placeholder="Tinggi Iso" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="text" name="latitude" x-model="newLat" placeholder="Latitude (opsional)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-mono">
            <input type="text" name="longitude" x-model="newLng" placeholder="Longitude (opsional)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-mono">
            <button type="button" @click="captureCreateGps()" class="sm:col-span-2 lg:col-span-2 py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold">
                Ambil GPS Ruangan Ini
            </button>
            <button type="submit" class="sm:col-span-2 lg:col-span-4 py-2 px-4 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold">
                + Tambah Ruangan &amp; Generate QR Otomatis
            </button>
            <p x-show="createGpsNote" x-text="createGpsNote" class="sm:col-span-2 lg:col-span-6 text-[11px] font-semibold text-emerald-700"></p>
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
                        @php
                            $roomEditPayload = [
                                'id' => $room->id,
                                'update_url' => route('admin.rooms.update', $room, false),
                                'building_id' => (string) $room->building_id,
                                'floor' => (int) $room->floor,
                                'code' => $room->code,
                                'name' => $room->name,
                                'type' => $room->type,
                                'iso_x' => (int) $room->iso_x,
                                'iso_y' => (int) $room->iso_y,
                                'iso_w' => (int) $room->iso_w,
                                'iso_h' => (int) $room->iso_h,
                                'color' => $room->color ?? '#0ea5e9',
                                'latitude' => $room->latitude !== null ? (string) $room->latitude : '',
                                'longitude' => $room->longitude !== null ? (string) $room->longitude : '',
                                'radius_meters' => (int) $room->radius_meters,
                            ];
                        @endphp
                        <tr>
                            <td class="py-2 pr-3 font-mono font-bold text-blue-700">{{ $room->code }}</td>
                            <td class="py-2 pr-3 font-bold text-slate-900">{{ $room->name }}</td>
                            <td class="py-2 pr-3">{{ $room->floor }}</td>
                            <td class="py-2 pr-3 font-mono">{{ $room->iso_x }}, {{ $room->iso_y }}</td>
                            <td class="py-2 pr-3 font-mono text-[11px]">{{ $room->latitude ?? '-' }}, {{ $room->longitude ?? '-' }} ({{ $room->radius_meters }}m)</td>
                            <td class="py-2 text-right">
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    <button type="button" @click='openEditRoom(@json($roomEditPayload))' class="px-2 py-1 rounded-lg bg-blue-50 text-blue-700 font-bold">Kalibrasi GPS</button>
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

    {{-- Modal Kalibrasi Koordinat GPS & Radius Ruangan --}}
    <div x-show="editingRoom !== null"
         x-cloak
         @keydown.escape.window="editingRoom = null"
         @click.self="editingRoom = null"
         class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full shadow-2xl border border-slate-200 overflow-hidden" x-if="editingRoom">
            <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-emerald-300 font-bold">Kalibrasi Koordinat &amp; Radius Ketat Ruangan</p>
                    <h2 class="text-base font-extrabold" x-text="editingRoom.code + ' — ' + editingRoom.name"></h2>
                </div>
                <button type="button" @click="editingRoom = null" class="px-3 py-1 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold">Tutup</button>
            </div>

            <form method="POST" :action="editingRoom.update_url" class="p-5 space-y-3 text-xs">
                @csrf
                @method('PUT')
                <input type="hidden" name="building_id" x-model="editingRoom.building_id">
                <input type="hidden" name="floor" x-model="editingRoom.floor">
                <input type="hidden" name="code" x-model="editingRoom.code">
                <input type="hidden" name="type" x-model="editingRoom.type">
                <input type="hidden" name="iso_x" x-model="editingRoom.iso_x">
                <input type="hidden" name="iso_y" x-model="editingRoom.iso_y">
                <input type="hidden" name="iso_w" x-model="editingRoom.iso_w">
                <input type="hidden" name="iso_h" x-model="editingRoom.iso_h">
                <input type="hidden" name="color" x-model="editingRoom.color">

                <div class="flex items-center justify-between gap-2 bg-emerald-50 border border-emerald-200 rounded-2xl p-3">
                    <span class="text-emerald-900 font-semibold">Berdiri di dalam ruangan lalu tekan tombol untuk mengunci koordinat GPS presisi tinggi.</span>
                    <button type="button" @click="captureEditGps()" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold shrink-0">
                        Ambil GPS Sekarang
                    </button>
                </div>

                <p x-show="editGpsNote" x-text="editGpsNote" class="text-[11px] font-semibold text-emerald-700"></p>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Ruangan</label>
                    <input type="text" name="name" x-model="editingRoom.name" required class="w-full rounded-xl border border-slate-200 px-3 py-2">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Latitude</label>
                        <input type="text" name="latitude" x-model="editingRoom.latitude" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Longitude</label>
                        <input type="text" name="longitude" x-model="editingRoom.longitude" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Radius Ketat (m)</label>
                        <input type="number" name="radius_meters" x-model="editingRoom.radius_meters" min="2" max="300" required class="w-full rounded-xl border border-slate-200 px-3 py-2">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editingRoom = null" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold">Simpan Kalibrasi</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('roomsGpsManager', () => ({
        newLat: '',
        newLng: '',
        createGpsNote: '',
        editingRoom: null,
        editGpsNote: '',

        async captureCreateGps() {
            this.createGpsNote = 'Mengambil sinyal GPS presisi tinggi...';
            const gps = await window.getCurrentGps(8000, 12);
            if (gps.latitude !== null && gps.longitude !== null) {
                this.newLat = gps.latitude.toFixed(7);
                this.newLng = gps.longitude.toFixed(7);
                this.createGpsNote = 'Koordinat terkunci (±' + Math.round(gps.accuracy || 0) + 'm)';
            } else {
                this.createGpsNote = gps.error || 'Gagal membaca GPS.';
            }
        },

        openEditRoom(room) {
            this.editGpsNote = '';
            this.editingRoom = { ...room };
        },

        async captureEditGps() {
            if (!this.editingRoom) return;
            this.editGpsNote = 'Mengambil sinyal GPS presisi tinggi...';
            const gps = await window.getCurrentGps(8000, 12);
            if (gps.latitude !== null && gps.longitude !== null) {
                this.editingRoom.latitude = gps.latitude.toFixed(7);
                this.editingRoom.longitude = gps.longitude.toFixed(7);
                this.editGpsNote = 'Koordinat terkunci (±' + Math.round(gps.accuracy || 0) + 'm)';
            } else {
                this.editGpsNote = gps.error || 'Gagal membaca GPS.';
            }
        },
    }));
});
</script>
@endpush
@endsection

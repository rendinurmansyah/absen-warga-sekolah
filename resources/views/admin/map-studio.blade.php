@extends('layouts.app')

@section('title', 'Studio & Konversi Denah ke Virtual Map Sekolah')

@section('content')
<div class="space-y-4" x-data="mapConverterStudio({
    buildings: @js($buildings->map(fn ($b) => [
        'id' => $b->id,
        'code' => $b->code,
        'name' => $b->name,
        'floors' => $b->floors,
    ])->values()),
    defaultImageUrl: @js($referenceFloorplanUrl),
    importUrl: '{{ route('admin.map-studio.import', [], false) }}',
    uploadUrl: '{{ route('admin.map-studio.upload', [], false) }}',
    mapUrl: '{{ route('map.index', [], false) }}',
    csrfToken: '{{ csrf_token() }}'
})">
    {{-- Header Studio --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-slate-900">Studio Konversi Gambar Denah &rarr; Virtual Map Sekolah</h1>
            <p class="text-xs text-slate-500">
                Upload gambar denah sekolah/gedung, deteksi otomatis blok ruangan (atau gambar manual di atas denah), pilih properti ruangan, lalu simpan ke Virtual Map Sekolah.
            </p>
        </div>
        <a href="{{ route('map.index') }}" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">
            Buka Virtual Map Sekolah
        </a>
    </section>

    {{-- Kontrol Upload & Deteksi --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">1. Upload Gambar Denah (PNG/JPG)</label>
                <input type="file" accept="image/*" @change="loadLocalImage($event)" class="w-full text-xs text-slate-600 file:mr-2 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-blue-50 file:text-blue-700 file:font-bold">
            </div>

            <div class="flex flex-wrap gap-2">
                @if($referenceFloorplanUrl)
                    <button type="button" @click="loadImageUrl(defaultImageUrl)" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700">
                        Muat Denah Tersimpan
                    </button>
                @endif
                <button type="button" @click="autoDetectRooms()" :disabled="!imageLoaded" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold disabled:opacity-40">
                    Deteksi Otomatis Blok Warna
                </button>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2">
                <span class="text-[11px] text-slate-500">Mode Pointer:</span>
                <button type="button" @click="drawMode = 'draw'" class="px-3 py-1.5 rounded-lg text-xs font-bold" :class="drawMode === 'draw' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600'">
                    + Gambar Kotak
                </button>
                <button type="button" @click="drawMode = 'select'" class="px-3 py-1.5 rounded-lg text-xs font-bold" :class="drawMode === 'select' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600'">
                    Pilih / Edit
                </button>
                <button type="button" @click="rooms = []; drawOverlay(); syncPreview()" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-bold">
                    Bersihkan
                </button>
            </div>
        </div>

        {{-- Dual View: Gambar Denah Interaktif & Preview Isometrik AI-Office --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-700">Kanvas Denah Asli (Drag untuk tambah kotak ruangan)</span>
                    <span class="text-slate-400" x-text="rooms.length + ' blok terdeteksi'"></span>
                </div>
                <div class="relative rounded-2xl border border-slate-200 bg-slate-900 overflow-hidden">
                    <canvas x-ref="sourceCanvas" class="w-full h-[360px] object-contain block cursor-crosshair touch-none"></canvas>
                </div>
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-700">Preview Langsung Virtual Map Sekolah + Properti</span>
                    <div class="flex items-center gap-1">
                        <template x-for="fl in [1, 2, 3]" :key="'prev-fl-' + fl">
                            <button type="button" @click="previewFloor = fl; syncPreview()"
                                    class="px-2 py-0.5 rounded text-[11px] font-bold"
                                    :class="previewFloor === fl ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600'"
                                    x-text="'Lt.' + fl"></button>
                        </template>
                    </div>
                </div>
                <div class="rounded-2xl border border-stone-300 bg-[#ede7dd] overflow-hidden h-[360px]">
                    <canvas x-ref="previewCanvas" class="w-full h-full block touch-none"></canvas>
                </div>
            </div>
        </div>
    </section>

    {{-- Pengaturan Target Gedung & Tabel Edit Ruangan Hasil Konversi --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end bg-slate-50 border border-slate-100 rounded-2xl p-4">
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Pilih Gedung Target / Baru</label>
                <select @change="applyExistingBuilding($event.target.value)" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                    <option value="">-- Buat Gedung Baru --</option>
                    <template x-for="b in existingBuildings" :key="'opt-' + b.id">
                        <option :value="b.code" x-text="b.code + ' - ' + b.name"></option>
                    </template>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Kode Gedung</label>
                <input type="text" x-model="buildingCode" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Gedung</label>
                <input type="text" x-model="buildingName" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Jumlah Lantai</label>
                <input type="number" min="1" max="10" x-model.number="buildingFloors" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            </div>
        </div>

        <template x-if="feedback">
            <div class="rounded-2xl px-4 py-3 text-xs font-bold"
                 :class="isError ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'"
                 x-text="feedback"></div>
        </template>

        <div class="overflow-x-auto max-h-80">
            <table class="w-full text-xs text-left">
                <thead>
                <tr class="border-b border-slate-200 text-slate-400 uppercase">
                    <th class="py-2 pr-2">#</th>
                    <th class="py-2 pr-2">Kode</th>
                    <th class="py-2 pr-2">Nama Ruangan</th>
                    <th class="py-2 pr-2">Lt.</th>
                    <th class="py-2 pr-2">Properti Interior</th>
                    <th class="py-2 pr-2">Iso (X,Y,W,H)</th>
                    <th class="py-2 text-right">Hapus</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                <template x-if="rooms.length === 0">
                    <tr><td colspan="7" class="py-6 text-center text-slate-400">Upload gambar denah lalu klik "Deteksi Otomatis Blok Warna" atau gambar kotak ruangan secara manual.</td></tr>
                </template>
                <template x-for="(rm, idx) in rooms" :key="rm.uid">
                    <tr :class="selectedUid === rm.uid ? 'bg-blue-50/70' : ''">
                        <td class="py-2 pr-2 font-mono text-slate-400" x-text="idx + 1"></td>
                        <td class="py-2 pr-2">
                            <input type="text" x-model="rm.code" @input="syncPreview()" class="w-24 rounded-lg border border-slate-200 px-2 py-1 text-xs font-mono">
                        </td>
                        <td class="py-2 pr-2">
                            <input type="text" x-model="rm.name" @input="syncPreview()" class="w-40 rounded-lg border border-slate-200 px-2 py-1 text-xs font-semibold">
                        </td>
                        <td class="py-2 pr-2">
                            <select x-model.number="rm.floor" @change="previewFloor = rm.floor; syncPreview(); drawOverlay()" class="rounded-lg border border-slate-200 px-2 py-1 text-xs">
                                <option value="1">1</option>
                                <option value="2">2</option>
                                <option value="3">3</option>
                            </select>
                        </td>
                        <td class="py-2 pr-2">
                            <select x-model="rm.preset" @change="syncRoomType(rm); syncPreview()" class="rounded-lg border border-slate-200 px-2 py-1 text-xs">
                                <option value="classroom">Kelas (Meja Siswa &amp; Papan)</option>
                                <option value="computer_lab">Lab Komputer (PC Menyala &amp; Server)</option>
                                <option value="office">Kantor / Ruang Guru / TU</option>
                                <option value="executive">Ruang Kepsek (Sofa &amp; Meja)</option>
                                <option value="library">Perpustakaan (Rak Buku)</option>
                                <option value="mushola">Mushola (Sajadah &amp; Mimbar)</option>
                                <option value="aula">Aula (Panggung &amp; Kursi)</option>
                                <option value="gym">Ruang Gym</option>
                                <option value="sewing_lab">Tata Busana (Mesin Jahit)</option>
                                <option value="storage">Gudang</option>
                            </select>
                        </td>
                        <td class="py-2 pr-2 font-mono text-[11px] text-slate-500" x-text="`${rm.iso_x},${rm.iso_y} (${rm.iso_w}x${rm.iso_h})`"></td>
                        <td class="py-2 text-right">
                            <button type="button" @click="removeRoom(rm.uid)" class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold">&times;</button>
                        </td>
                    </tr>
                </template>
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" @click="saveToSystem()" :disabled="saving || rooms.length === 0"
                    class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-extrabold shadow disabled:opacity-40">
                <span x-text="saving ? 'Menyimpan...' : 'Simpan & Konversi ke Virtual Map Sekolah'"></span>
            </button>
        </div>
    </section>
</div>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('mapConverterStudio', ({ buildings, defaultImageUrl, importUrl, uploadUrl, mapUrl, csrfToken }) => ({
        existingBuildings: buildings,
        defaultImageUrl,
        buildingCode: buildings[0]?.code || 'GD-BARU',
        buildingName: buildings[0]?.name || 'Gedung Baru',
        buildingFloors: buildings[0]?.floors || 3,
        imageLoaded: false,
        imgEl: null,
        drawMode: 'draw',
        drawing: false,
        dragStart: null,
        dragCurrent: null,
        rooms: [],
        selectedUid: null,
        previewFloor: 1,
        previewRenderer: null,
        feedback: '',
        isError: false,
        saving: false,

        init() {
            this.$nextTick(() => {
                if (this.$refs.previewCanvas && window.createIsoOfficeRenderer) {
                    this.previewRenderer = window.createIsoOfficeRenderer(this.$refs.previewCanvas, {
                        buildings: this.buildPreviewPayload(),
                        live: { avatars: [], building_counts: {}, room_counts: {} },
                    });
                    this.previewRenderer.setState({ viewMode: 'building', selectedBuildingId: 1, selectedFloor: 1 });
                }

                this.setupSourceCanvasEvents();
                if (this.defaultImageUrl) {
                    this.loadImageUrl(this.defaultImageUrl);
                }
            });
        },

        applyExistingBuilding(code) {
            const found = this.existingBuildings.find(b => b.code === code);
            if (found) {
                this.buildingCode = found.code;
                this.buildingName = found.name;
                this.buildingFloors = found.floors;
            } else {
                this.buildingCode = 'GD-BARU';
                this.buildingName = 'Gedung Baru';
                this.buildingFloors = 3;
            }
            this.syncPreview();
        },

        loadLocalImage(event) {
            const file = event.target.files?.[0];
            if (!file) return;

            const fd = new FormData();
            fd.append('floorplan', file);
            fetch(uploadUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                body: fd,
            }).catch(() => {});

            const reader = new FileReader();
            reader.onload = (e) => this.loadImageUrl(e.target.result);
            reader.readAsDataURL(file);
        },

        loadImageUrl(url) {
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => {
                this.imgEl = img;
                this.imageLoaded = true;
                this.drawOverlay();
            };
            img.src = url;
        },

        setupSourceCanvasEvents() {
            const canvas = this.$refs.sourceCanvas;
            if (!canvas) return;

            const getCanvasCoords = (e) => {
                const rect = canvas.getBoundingClientRect();
                return {
                    x: ((e.clientX - rect.left) / rect.width) * canvas.width,
                    y: ((e.clientY - rect.top) / rect.height) * canvas.height,
                };
            };

            canvas.addEventListener('pointerdown', (e) => {
                if (!this.imageLoaded) return;
                const pt = getCanvasCoords(e);
                if (this.drawMode === 'select') {
                    const hit = this.rooms.find(r => pt.x >= r.px && pt.x <= r.px + r.pw && pt.y >= r.py && pt.y <= r.py + r.ph);
                    this.selectedUid = hit ? hit.uid : null;
                    if (hit) this.previewFloor = hit.floor;
                    this.drawOverlay();
                    this.syncPreview();
                    return;
                }
                this.drawing = true;
                this.dragStart = pt;
                this.dragCurrent = pt;
            });

            canvas.addEventListener('pointermove', (e) => {
                if (!this.drawing) return;
                this.dragCurrent = getCanvasCoords(e);
                this.drawOverlay();
            });

            canvas.addEventListener('pointerup', () => {
                if (!this.drawing || !this.dragStart || !this.dragCurrent) return;
                this.drawing = false;

                const x = Math.min(this.dragStart.x, this.dragCurrent.x);
                const y = Math.min(this.dragStart.y, this.dragCurrent.y);
                const w = Math.abs(this.dragCurrent.x - this.dragStart.x);
                const h = Math.abs(this.dragCurrent.y - this.dragStart.y);

                if (w >= 16 && h >= 16) {
                    const canvas = this.$refs.sourceCanvas;
                    const idx = this.rooms.length + 1;
                    const rm = this.createRoomFromCanvasRect(x, y, w, h, canvas.width, canvas.height, this.previewFloor, idx);
                    this.rooms.push(rm);
                    this.selectedUid = rm.uid;
                    this.syncPreview();
                }

                this.dragStart = null;
                this.dragCurrent = null;
                this.drawOverlay();
            });
        },

        createRoomFromCanvasRect(px, py, pw, ph, cw, ch, floor, index) {
            const isoX = Math.max(20, Math.min(350, Math.round((px / cw) * 390 + 18)));
            const isoY = Math.max(20, Math.min(340, Math.round((py / ch) * 375 + 18)));
            const isoW = Math.max(55, Math.min(210, Math.round((pw / cw) * 390)));
            const isoH = Math.max(50, Math.min(180, Math.round((ph / ch) * 375)));
            const prefix = this.buildingCode.replace('GD-', 'G');
            return {
                uid: `${Date.now()}-${Math.random()}`,
                px, py, pw, ph,
                code: `${prefix}.${floor}.${index}`,
                name: `Ruang ${index}`,
                floor,
                type: 'kelas',
                preset: 'classroom',
                iso_x: isoX,
                iso_y: isoY,
                iso_w: isoW,
                iso_h: isoH,
            };
        },

        // Deteksi otomatis blok ruangan berwarna (Biru=Lt1, Kuning=Lt2, Hijau=Lt3) dari gambar denah
        autoDetectRooms() {
            if (!this.imgEl) return;
            const w = 480;
            const h = Math.round((this.imgEl.height / this.imgEl.width) * w) || 360;
            const off = document.createElement('canvas');
            off.width = w;
            off.height = h;
            const octx = off.getContext('2d');
            octx.drawImage(this.imgEl, 0, 0, w, h);

            const data = octx.getImageData(0, 0, w, h).data;
            const visited = new Uint8Array(w * h);

            const classifyPixel = (i) => {
                const r = data[i];
                const g = data[i + 1];
                const b = data[i + 2];
                // Biru (Lantai 1)
                if (b > 175 && r < 90 && g > 110 && g < 215) return 1;
                // Kuning (Lantai 2)
                if (r > 205 && g > 190 && b < 90) return 2;
                // Hijau terang ruangan (Lantai 3)
                if (g > 140 && r < 80 && b < 120) return 3;
                return 0;
            };

            const detected = [];
            const stack = new Int32Array(w * h);

            for (let y = 0; y < h; y += 2) {
                for (let x = 0; x < w; x += 2) {
                    const pos = y * w + x;
                    if (visited[pos]) continue;
                    const floor = classifyPixel(pos * 4);
                    if (!floor) continue;

                    let top = 0;
                    stack[top++] = pos;
                    visited[pos] = 1;

                    let minX = x, maxX = x, minY = y, maxY = y, count = 0;
                    while (top > 0) {
                        const curr = stack[--top];
                        const cx = curr % w;
                        const cy = (curr - cx) / w;
                        count++;
                        if (cx < minX) minX = cx;
                        if (cx > maxX) maxX = cx;
                        if (cy < minY) minY = cy;
                        if (cy > maxY) maxY = cy;

                        const neighbors = [curr - 1, curr + 1, curr - w, curr + w];
                        for (let n = 0; n < 4; n++) {
                            const np = neighbors[n];
                            if (np < 0 || np >= w * h || visited[np]) continue;
                            if (classifyPixel(np * 4) === floor) {
                                visited[np] = 1;
                                stack[top++] = np;
                            }
                        }
                    }

                    const bw = maxX - minX;
                    const bh = maxY - minY;
                    if (count > 120 && bw >= 16 && bh >= 14 && bw < w * 0.45 && bh < h * 0.45) {
                        detected.push({ floor, minX, minY, bw, bh });
                    }
                }
            }

            const canvas = this.$refs.sourceCanvas;
            const sx = canvas.width / w;
            const sy = canvas.height / h;

            this.rooms = detected.slice(0, 60).map((d, idx) =>
                this.createRoomFromCanvasRect(
                    d.minX * sx,
                    d.minY * sy,
                    d.bw * sx,
                    d.bh * sy,
                    canvas.width,
                    canvas.height,
                    d.floor,
                    idx + 1
                )
            );

            this.feedback = `Terdeteksi ${this.rooms.length} blok ruangan dari gambar denah. Silakan sesuaikan nama & properti di tabel bawah.`;
            this.isError = false;
            this.drawOverlay();
            this.syncPreview();
        },

        drawOverlay() {
            const canvas = this.$refs.sourceCanvas;
            if (!canvas || !this.imgEl) return;
            canvas.width = 640;
            canvas.height = Math.round((this.imgEl.height / this.imgEl.width) * 640) || 420;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(this.imgEl, 0, 0, canvas.width, canvas.height);

            this.rooms.forEach((rm, idx) => {
                const color = rm.floor === 1 ? '#0ea5e9' : (rm.floor === 2 ? '#eab308' : '#10b981');
                ctx.fillStyle = this.selectedUid === rm.uid ? 'rgba(255,255,255,0.35)' : 'rgba(15,23,42,0.35)';
                ctx.fillRect(rm.px, rm.py, rm.pw, rm.ph);
                ctx.strokeStyle = this.selectedUid === rm.uid ? '#ffffff' : color;
                ctx.lineWidth = this.selectedUid === rm.uid ? 3 : 2;
                ctx.strokeRect(rm.px, rm.py, rm.pw, rm.ph);

                ctx.fillStyle = '#ffffff';
                ctx.font = 'bold 11px sans-serif';
                ctx.fillText(`#${idx + 1}`, rm.px + 4, rm.py + 13);
            });

            if (this.drawing && this.dragStart && this.dragCurrent) {
                const x = Math.min(this.dragStart.x, this.dragCurrent.x);
                const y = Math.min(this.dragStart.y, this.dragCurrent.y);
                const w = Math.abs(this.dragCurrent.x - this.dragStart.x);
                const h = Math.abs(this.dragCurrent.y - this.dragStart.y);
                ctx.strokeStyle = '#38bdf8';
                ctx.lineWidth = 2;
                ctx.setLineDash([5, 4]);
                ctx.strokeRect(x, y, w, h);
                ctx.setLineDash([]);
            }
        },

        syncRoomType(rm) {
            const map = {
                classroom: 'kelas',
                computer_lab: 'lab',
                sewing_lab: 'lab',
                office: 'kantor',
                executive: 'kantor',
                library: 'perpus',
                mushola: 'mushola',
                aula: 'aula',
                gym: 'aula',
                storage: 'gudang',
            };
            rm.type = map[rm.preset] || 'kelas';
        },

        removeRoom(uid) {
            this.rooms = this.rooms.filter(r => r.uid !== uid);
            this.drawOverlay();
            this.syncPreview();
        },

        buildPreviewPayload() {
            return [{
                id: 1,
                code: this.buildingCode,
                name: this.buildingName,
                floors: this.buildingFloors,
                iso_x: 100,
                iso_y: 100,
                iso_w: 160,
                iso_h: 120,
                color: '#2563eb',
                rooms: this.rooms.map((r, i) => ({
                    id: i + 1,
                    building_id: 1,
                    floor: r.floor,
                    code: r.code,
                    name: r.name,
                    type: r.type,
                    iso_x: r.iso_x,
                    iso_y: r.iso_y,
                    iso_w: r.iso_w,
                    iso_h: r.iso_h,
                    color: r.floor === 1 ? '#0ea5e9' : (r.floor === 2 ? '#eab308' : '#10b981'),
                    props: { preset: r.preset },
                })),
            }];
        },

        syncPreview() {
            if (!this.previewRenderer) return;
            this.previewRenderer.setState({
                buildings: this.buildPreviewPayload(),
                viewMode: 'building',
                selectedBuildingId: 1,
                selectedFloor: this.previewFloor,
            });
        },

        async saveToSystem() {
            if (this.rooms.length === 0 || this.saving) return;
            this.saving = true;
            this.feedback = '';
            this.isError = false;

            try {
                const res = await fetch(importUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        building_code: this.buildingCode,
                        building_name: this.buildingName,
                        building_floors: this.buildingFloors,
                        rooms: this.rooms.map(r => ({
                            code: r.code,
                            name: r.name,
                            floor: r.floor,
                            type: r.type,
                            preset: r.preset,
                            iso_x: r.iso_x,
                            iso_y: r.iso_y,
                            iso_w: r.iso_w,
                            iso_h: r.iso_h,
                        })),
                    }),
                });

                const data = await res.json();
                if (!res.ok || !data.success) {
                    this.isError = true;
                    this.feedback = data.message || 'Gagal menyimpan hasil konversi denah.';
                } else {
                    this.feedback = data.message + ' Mengarahkan ke Virtual Map Sekolah...';
                    setTimeout(() => {
                        window.location.href = mapUrl;
                    }, 1200);
                }
            } catch (_) {
                this.isError = true;
                this.feedback = 'Terjadi kesalahan saat menyimpan ke server.';
            } finally {
                this.saving = false;
            }
        },
    }));
});
</script>
@endpush
@endsection

@extends('layouts.app')

@section('title', 'Simulasi Map Sekolah Isometrik')

@section('content')
@php
    $buildingsPayload = $buildings->map(fn ($b) => [
        'id' => $b->id,
        'code' => $b->code,
        'name' => $b->name,
        'description' => $b->description,
        'floors' => $b->floors,
        'iso_x' => $b->iso_x,
        'iso_y' => $b->iso_y,
        'iso_w' => $b->iso_w,
        'iso_h' => $b->iso_h,
        'color' => $b->color,
        'map_image' => $b->map_image ? asset('storage/' . $b->map_image) : null,
        'rooms' => $b->rooms->map(fn ($r) => [
            'id' => $r->id,
            'building_id' => $r->building_id,
            'floor' => $r->floor,
            'code' => $r->code,
            'name' => $r->name,
            'type' => $r->type,
            'iso_x' => $r->iso_x,
            'iso_y' => $r->iso_y,
            'iso_w' => $r->iso_w,
            'iso_h' => $r->iso_h,
            'color' => $r->color,
            'radius_meters' => $r->radius_meters,
        ])->values(),
    ])->values();
@endphp

<div class="space-y-4" x-data="isometricSchoolMap({
    buildings: @js($buildingsPayload),
    initialLive: @js($initialLiveData),
    liveUrl: '{{ route('map.live', [], false) }}'
})">
    {{-- Header & Ringkasan Live --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-4 sm:p-5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-extrabold text-slate-900">Simulasi Map Sekolah Isometrik</h1>
                <p class="text-xs text-slate-500">
                    Berdasarkan Denah Kelas 2026-2027 (Gedung 1 &ndash; Gedung 8) &bull; Validasi GPS realtime.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                @if($referenceFloorplanUrl)
                    <button type="button" @click="showReferenceModal = true" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">
                        Lihat Denah Asli 2D
                    </button>
                @endif
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                    Live &bull; <span x-text="live.updated_at"></span>
                </span>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-2.5 text-center">
            <div class="rounded-2xl bg-blue-50 border border-blue-100 p-2.5">
                <p class="text-[11px] text-blue-700 font-medium">Aktif di Ruangan</p>
                <p class="text-xl font-extrabold text-blue-900" x-text="live.total_active"></p>
            </div>
            <div class="rounded-2xl bg-emerald-50 border border-emerald-100 p-2.5">
                <p class="text-[11px] text-emerald-700 font-medium">GPS Terverifikasi</p>
                <p class="text-xl font-extrabold text-emerald-900" x-text="live.valid_gps_count"></p>
            </div>
            <div class="rounded-2xl bg-rose-50 border border-rose-100 p-2.5">
                <p class="text-[11px] text-rose-700 font-medium">Di Luar Radius</p>
                <p class="text-xl font-extrabold text-rose-900" x-text="live.alert_gps_count"></p>
            </div>
        </div>

        {{-- Switcher Kampus / Gedung 1..8 --}}
        <div class="flex flex-wrap items-center gap-1.5 pt-1">
            <button type="button"
                    @click="selectCampus()"
                    class="px-3 py-2 rounded-xl text-xs font-bold transition"
                    :class="viewMode === 'campus' ? 'bg-slate-900 text-white shadow' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'">
                Overview Kampus
            </button>

            <template x-for="b in buildings" :key="b.id">
                <button type="button"
                        @click="selectBuilding(b.id)"
                        class="px-3 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5"
                        :class="viewMode === 'building' && selectedBuildingId === b.id ? 'bg-blue-600 text-white shadow' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'">
                    <span x-text="b.code.replace('GD-', 'Gedung ')"></span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px]"
                          :class="viewMode === 'building' && selectedBuildingId === b.id ? 'bg-white/20 text-white' : 'bg-blue-100 text-blue-700'"
                          x-text="buildingActiveCount(b.id)"></span>
                </button>
            </template>
        </div>

        {{-- Switcher Lantai (Sesuai Legenda Warna Denah: Biru=Lt1, Kuning=Lt2, Hijau=Lt3) --}}
        <template x-if="viewMode === 'building' && currentBuilding()">
            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-extrabold text-slate-800" x-text="currentBuilding().name + ':'"></span>
                    <template x-for="fl in Array.from({ length: currentBuilding().floors }, (_, i) => i + 1)" :key="fl">
                        <button type="button"
                                @click="selectedFloor = fl"
                                class="px-3 py-1 rounded-lg text-xs font-bold flex items-center gap-1.5 transition"
                                :class="selectedFloor === fl ? 'bg-slate-900 text-white shadow' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'">
                            <span class="w-2.5 h-2.5 rounded-sm"
                                  :class="fl === 1 ? 'bg-sky-500' : (fl === 2 ? 'bg-yellow-400' : 'bg-emerald-500')"></span>
                            <span x-text="'Lantai ' + fl"></span>
                        </button>
                    </template>
                </div>
                <p class="text-[11px] text-slate-500" x-text="currentBuilding().description"></p>
            </div>
        </template>
    </section>

    {{-- Canvas / SVG Simulasi Isometrik --}}
    <section class="rounded-3xl bg-slate-950 border border-slate-800 shadow-xl overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-900/90 border-b border-slate-800 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-300">
            <div class="flex flex-wrap items-center gap-3">
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span> GPS Valid</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span> Sinyal Lemah</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Di Luar Radius</span>
                <span class="hidden sm:inline text-slate-500">|</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-sky-500"></span> Lt. 1</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-yellow-400"></span> Lt. 2</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span> Lt. 3</span>
            </div>
            <span class="text-slate-400" x-text="viewMode === 'campus' ? 'Klik gedung untuk melihat ruangan per lantai' : 'Klik karakter atau ruangan untuk info detail'"></span>
        </div>

        <div class="relative w-full overflow-x-auto bg-[radial-gradient(circle_at_top,_#1e293b_0%,_#090d16_100%)]">
            {{-- LEVEL 1: CAMPUS OVERVIEW ISOMETRIK (SESUAI DENAH 8 GEDUNG + LAPANGAN + LANDMARK) --}}
            <div x-show="viewMode === 'campus'" class="min-w-[740px]">
                <svg viewBox="0 0 1100 620" class="w-full h-auto select-none">
                    <defs>
                        <linearGradient id="campusBase" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#172536"/>
                            <stop offset="100%" stop-color="#0b1320"/>
                        </linearGradient>
                    </defs>

                    {{-- Landasan Utama Kampus (0..660, 0..640) --}}
                    <polygon :points="campusFootprintPoints(0, 0, 660, 640)" fill="url(#campusBase)" stroke="#334155" stroke-width="2"/>

                    {{-- Area Gedung G Univ Djuanda (Landmark sisi timur atas) --}}
                    <polygon :points="campusFootprintPoints(440, 45, 130, 145)" fill="#334155" fill-opacity="0.45" stroke="#64748b" stroke-dasharray="4 4"/>
                    <g :transform="`translate(${campusCenter(440, 45, 130, 145, 2).x}, ${campusCenter(440, 45, 130, 145, 2).y})`">
                        <text x="0" y="-2" text-anchor="middle" fill="#94a3b8" font-size="10" font-weight="800">GEDUNG G</text>
                        <text x="0" y="10" text-anchor="middle" fill="#64748b" font-size="8.5" font-weight="700">UNIV DJUANDA</text>
                    </g>

                    {{-- Lapangan Basket (Cekungan L Gedung 2) --}}
                    <polygon :points="campusFootprintPoints(118, 125, 96, 65)" fill="#15803d" stroke="#86efac" stroke-width="1.2"/>
                    <polygon :points="campusFootprintPoints(130, 134, 72, 47)" fill="#9a3412" stroke="#fed7aa" stroke-width="1"/>
                    <g :transform="`translate(${campusCenter(118, 125, 96, 65, 2).x}, ${campusCenter(118, 125, 96, 65, 2).y})`">
                        <text x="0" y="3" text-anchor="middle" fill="#fef3c7" font-size="8.5" font-weight="800">LAP. BASKET</text>
                    </g>

                    {{-- Lapangan Tengah / Voli (antara Gedung 2 & Gedung 1) --}}
                    <polygon :points="campusFootprintPoints(235, 110, 75, 85)" fill="#16a34a" fill-opacity="0.6" stroke="#86efac" stroke-width="1"/>
                    <polygon :points="campusFootprintPoints(235, 132, 75, 42)" fill="#b45309" fill-opacity="0.85" stroke="#fde68a" stroke-width="1"/>

                    {{-- Lapangan Sepak Bola Hijau (antara Gedung 5 & Gedung 3) --}}
                    <polygon :points="campusFootprintPoints(105, 325, 175, 78)" fill="#15803d" stroke="#86efac" stroke-width="1.5"/>
                    <g :transform="`translate(${campusCenter(105, 325, 175, 78, 2).x}, ${campusCenter(105, 325, 175, 78, 2).y})`">
                        <text x="0" y="3" text-anchor="middle" fill="#dcfce7" font-size="9.5" font-weight="800">LAPANGAN BOLA HIJAU</text>
                    </g>

                    {{-- Kantin 1, 2, 3 & Area FILKOM --}}
                    <polygon :points="campusFootprintPoints(35, 225, 42, 35)" fill="#fdba74" fill-opacity="0.7" stroke="#f97316"/>
                    <polygon :points="campusFootprintPoints(445, 200, 85, 34)" fill="#fdba74" fill-opacity="0.7" stroke="#f97316"/>
                    <g :transform="`translate(${campusCenter(445, 200, 85, 34, 2).x}, ${campusCenter(445, 200, 85, 34, 2).y})`">
                        <text x="0" y="3" text-anchor="middle" fill="#fff7ed" font-size="8.5" font-weight="700">KANTIN 3</text>
                    </g>
                    <polygon :points="campusFootprintPoints(530, 245, 55, 165)" fill="#475569" fill-opacity="0.5" stroke="#94a3b8" stroke-dasharray="3 3"/>
                    <g :transform="`translate(${campusCenter(530, 245, 55, 165, 2).x}, ${campusCenter(530, 245, 55, 165, 2).y})`">
                        <text x="0" y="3" text-anchor="middle" fill="#cbd5e1" font-size="9" font-weight="700">FILKOM</text>
                    </g>

                    {{-- Render Semua 8 Gedung Terurut Sesuai Kedalaman Isometrik --}}
                    <template x-for="b in sortedBuildings()" :key="'iso-b-' + b.id">
                        <g @click="selectBuilding(b.id)" class="cursor-pointer group">
                            {{-- Khusus GD-2 bentuk L-shape (sayap atas + sayap kiri) --}}
                            <template x-if="b.code === 'GD-2'">
                                <g>
                                    {{-- Sayap Kiri GD-2 --}}
                                    <polygon :points="campusFootprintPoints(b.iso_x + 10, b.iso_y + 10, 62, b.iso_h)" fill="#020617" fill-opacity="0.55"/>
                                    <polygon :points="campusLeftWallPoints(b.iso_x, b.iso_y, 62, b.iso_h, 46)" :fill="shadeColor(b.color, -35)" stroke="#0f172a"/>
                                    <polygon :points="campusRightWallPoints(b.iso_x, b.iso_y, 62, b.iso_h, 46)" :fill="shadeColor(b.color, -18)" stroke="#0f172a"/>
                                    <polygon :points="campusRoofPoints(b.iso_x, b.iso_y, 62, b.iso_h, 46)" :fill="b.color" stroke="#e2e8f0" stroke-opacity="0.7"/>

                                    {{-- Sayap Atas GD-2 --}}
                                    <polygon :points="campusFootprintPoints(b.iso_x + 10, b.iso_y + 10, b.iso_w, 60)" fill="#020617" fill-opacity="0.55"/>
                                    <polygon :points="campusLeftWallPoints(b.iso_x, b.iso_y, b.iso_w, 60, 46)" :fill="shadeColor(b.color, -35)" stroke="#0f172a"/>
                                    <polygon :points="campusRightWallPoints(b.iso_x, b.iso_y, b.iso_w, 60, 46)" :fill="shadeColor(b.color, -18)" stroke="#0f172a"/>
                                    <polygon :points="campusRoofPoints(b.iso_x, b.iso_y, b.iso_w, 60, 46)" :fill="b.color" stroke="#e2e8f0" stroke-opacity="0.7"/>
                                </g>
                            </template>

                            {{-- Gedung Standar --}}
                            <template x-if="b.code !== 'GD-2'">
                                <g>
                                    <polygon :points="campusFootprintPoints(b.iso_x + 10, b.iso_y + 10, b.iso_w, b.iso_h)"
                                             fill="#020617" fill-opacity="0.55"/>
                                    <polygon :points="campusLeftWallPoints(b.iso_x, b.iso_y, b.iso_w, b.iso_h, 22 + (b.floors * 11))"
                                             :fill="shadeColor(b.color, -35)" stroke="#0f172a" stroke-width="1.2"/>
                                    <polygon :points="campusRightWallPoints(b.iso_x, b.iso_y, b.iso_w, b.iso_h, 22 + (b.floors * 11))"
                                             :fill="shadeColor(b.color, -18)" stroke="#0f172a" stroke-width="1.2"/>
                                    <polygon :points="campusRoofPoints(b.iso_x, b.iso_y, b.iso_w, b.iso_h, 22 + (b.floors * 11))"
                                             :fill="b.color" stroke="#e2e8f0" stroke-opacity="0.65" stroke-width="1.4"
                                             class="transition opacity-95 group-hover:opacity-100"/>
                                </g>
                            </template>

                            {{-- Badge Label Gedung + Jumlah Warga Aktif --}}
                            <g :transform="`translate(${campusCenter(b.iso_x, b.iso_y, b.code === 'GD-2' ? 95 : b.iso_w, b.code === 'GD-2' ? 70 : b.iso_h, 28 + (b.floors * 11)).x}, ${campusCenter(b.iso_x, b.iso_y, b.code === 'GD-2' ? 95 : b.iso_w, b.code === 'GD-2' ? 70 : b.iso_h, 28 + (b.floors * 11)).y})`">
                                <rect x="-52" y="-19" width="104" height="38" rx="9" fill="#0f172a" fill-opacity="0.88" stroke="#64748b" stroke-width="1"/>
                                <text x="0" y="-3" text-anchor="middle" fill="#ffffff" font-size="10.5" font-weight="800" x-text="b.code.replace('GD-', 'GEDUNG ')"></text>
                                <text x="0" y="12" text-anchor="middle" :fill="buildingActiveCount(b.id) > 0 ? '#6ee7b7' : '#cbd5e1'" font-size="9.5" font-weight="700"
                                      x-text="buildingActiveCount(b.id) + ' aktif • ' + b.floors + ' Lt'"></text>
                            </g>
                        </g>
                    </template>
                </svg>
            </div>

            {{-- LEVEL 2: BUILDING ISOMETRIC FLOOR VIEW + LIVING AVATARS --}}
            <div x-show="viewMode === 'building'" class="min-w-[700px] relative">
                <template x-if="currentBuilding()?.map_image">
                    <div class="px-4 py-2 bg-slate-900/70 border-b border-slate-800 flex items-center justify-between text-xs text-slate-300">
                        <span>Denah kustom terdeteksi untuk gedung ini.</span>
                        <button type="button" @click="showCustomOverlay = !showCustomOverlay" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 font-semibold">
                            <span x-text="showCustomOverlay ? 'Sembunyikan Overlay Denah' : 'Tampilkan Overlay Denah'"></span>
                        </button>
                    </div>
                </template>

                <div class="relative">
                    <img x-show="showCustomOverlay && currentBuilding()?.map_image"
                         :src="currentBuilding()?.map_image"
                         alt="Denah Gedung"
                         class="absolute inset-0 w-full h-full object-contain opacity-25 pointer-events-none">

                    <svg viewBox="0 0 960 560" class="w-full h-auto select-none relative z-10">
                        {{-- Lantai Gedung Isometrik --}}
                        <polygon points="480,55 890,265 480,485 70,265" fill="#0f172a" stroke="#334155" stroke-width="2"/>
                        <polygon points="480,70 865,265 480,470 95,265" fill="#1e293b" fill-opacity="0.55" stroke="#475569" stroke-dasharray="4 4"/>

                        {{-- Render Ruangan Pada Lantai Aktif (Depth Sorted) --}}
                        <template x-for="room in currentFloorRooms()" :key="'iso-r-' + room.id">
                            <g @click="selectedRoom = room; selectedAvatar = null" class="cursor-pointer">
                                <polygon :points="isoFootprintPoints(room.iso_x + 8, room.iso_y + 8, room.iso_w, room.iso_h)"
                                         fill="#020617" fill-opacity="0.5"/>
                                <polygon :points="isoLeftWallPoints(room.iso_x, room.iso_y, room.iso_w, room.iso_h, 28)"
                                         :fill="shadeColor(room.color, -40)" stroke="#0f172a" stroke-width="1.2"/>
                                <polygon :points="isoRightWallPoints(room.iso_x, room.iso_y, room.iso_w, room.iso_h, 28)"
                                         :fill="shadeColor(room.color, -20)" stroke="#0f172a" stroke-width="1.2"/>
                                <polygon :points="isoRoofPoints(room.iso_x, room.iso_y, room.iso_w, room.iso_h, 28)"
                                         :fill="room.color" fill-opacity="0.9"
                                         :stroke="selectedRoom?.id === room.id ? '#ffffff' : '#0f172a'"
                                         :stroke-width="selectedRoom?.id === room.id ? 2.5 : 1.2"/>

                                {{-- Room Code + Name Tag --}}
                                <g :transform="`translate(${isoCenter(room.iso_x, room.iso_y, room.iso_w, room.iso_h, 28).x}, ${isoCenter(room.iso_x, room.iso_y, room.iso_w, room.iso_h, 28).y + 20})`">
                                    <rect x="-54" y="-14" width="108" height="28" rx="6" fill="#0f172a" fill-opacity="0.88"/>
                                    <text x="0" y="-2" text-anchor="middle" fill="#93c5fd" font-size="8.5" font-weight="800" x-text="room.code"></text>
                                    <text x="0" y="9" text-anchor="middle" fill="#f8fafc" font-size="9" font-weight="700" x-text="truncate(room.name, 16)"></text>
                                </g>
                            </g>
                        </template>

                        {{-- Render Living Avatars di Dalam Ruangan --}}
                        <template x-for="(av, idx) in currentFloorAvatars()" :key="'av-' + av.activity_id">
                            <g :transform="`translate(${avatarPosition(av, idx).x}, ${avatarPosition(av, idx).y})`"
                               @click.stop="selectedAvatar = av; selectedRoom = null"
                               class="cursor-pointer">
                                <circle cx="0" cy="4" r="22" :fill="gpsColor(av.gps_status)" fill-opacity="0.22" class="animate-ping"/>
                                <circle cx="0" cy="4" r="18" fill="none" :stroke="gpsColor(av.gps_status)" stroke-width="2.5"/>

                                <g class="animate-avatar-bob">
                                    <path d="M-11,16 C-11,5 11,5 11,16 Z" :fill="av.role === 'staff' ? '#6366f1' : '#2563eb'" stroke="#ffffff" stroke-width="1.5"/>
                                    <circle cx="0" cy="-6" r="13" fill="#ffffff" :stroke="gpsColor(av.gps_status)" stroke-width="2.5"/>
                                    <clipPath :id="'clip-av-' + av.activity_id">
                                        <circle cx="0" cy="-6" r="11"/>
                                    </clipPath>
                                    <image :href="av.avatar_url" x="-11" y="-17" width="22" height="22" :clip-path="`url(#clip-av-${av.activity_id})`" preserveAspectRatio="xMidYMid slice"/>

                                    <rect x="-46" y="-42" width="92" height="20" rx="10" fill="#0f172a" fill-opacity="0.92" :stroke="gpsColor(av.gps_status)" stroke-width="1"/>
                                    <text x="0" y="-29" text-anchor="middle" fill="#ffffff" font-size="8.5" font-weight="700"
                                          x-text="truncate(av.name, 11) + ' ' + formatTimer(av.entered_at_iso)"></text>
                                </g>
                            </g>
                        </template>
                    </svg>
                </div>
            </div>
        </div>
    </section>

    {{-- Detail Panel Avatar / Ruangan & Daftar Aktivitas Live --}}
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5">
            <h2 class="text-sm font-extrabold text-slate-900 mb-3">Detail Lokasi &amp; Validasi GPS</h2>

            <template x-if="selectedAvatar">
                <div class="space-y-3">
                    <div class="flex items-center gap-3">
                        <img :src="selectedAvatar.avatar_url" class="w-12 h-12 rounded-2xl object-cover ring-2 ring-blue-100">
                        <div>
                            <p class="font-extrabold text-slate-900" x-text="selectedAvatar.name"></p>
                            <p class="text-xs text-blue-600 font-semibold" x-text="selectedAvatar.role_label + ' • ' + selectedAvatar.activity_note"></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="rounded-xl bg-slate-50 p-2.5">
                            <p class="text-slate-400">Ruangan</p>
                            <p class="font-bold text-slate-800" x-text="selectedAvatar.room_name + ' (' + selectedAvatar.room_code + ')'"></p>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-2.5">
                            <p class="text-slate-400">Durasi Berjalan</p>
                            <p class="font-mono font-bold text-slate-800" x-text="formatTimer(selectedAvatar.entered_at_iso)"></p>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-2.5">
                            <p class="text-slate-400">Status GPS</p>
                            <p class="font-bold" :class="gpsTextClass(selectedAvatar.gps_status)" x-text="selectedAvatar.gps_label"></p>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-2.5">
                            <p class="text-slate-400">Jarak / Ping Terakhir</p>
                            <p class="font-bold text-slate-800" x-text="(selectedAvatar.distance_meters !== null ? Math.round(selectedAvatar.distance_meters) + ' m' : '-') + ' • ' + (selectedAvatar.last_gps_at || '-')"></p>
                        </div>
                    </div>
                </div>
            </template>

            <template x-if="!selectedAvatar && selectedRoom">
                <div class="space-y-2 text-xs">
                    <p class="text-base font-extrabold text-slate-900" x-text="selectedRoom.name + ' (' + selectedRoom.code + ')'"></p>
                    <p class="text-slate-500" x-text="'Lantai ' + selectedRoom.floor + ' • Radius Validasi GPS: ' + selectedRoom.radius_meters + ' meter'"></p>
                    <p class="font-semibold text-blue-700" x-text="'Penghuni aktif saat ini: ' + (live.room_counts[selectedRoom.id] || 0) + ' orang'"></p>
                </div>
            </template>

            <template x-if="!selectedAvatar && !selectedRoom">
                <p class="text-xs text-slate-500">Pilih salah satu dari 8 gedung, ruangan, atau karakter avatar untuk melihat posisi realtime dan status validasi GPS.</p>
            </template>
        </div>

        <div class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5">
            <h2 class="text-sm font-extrabold text-slate-900 mb-3">Warga Sekolah Aktif di Ruangan</h2>
            <div class="space-y-2 max-h-64 overflow-y-auto pr-1">
                <template x-if="live.avatars.length === 0">
                    <p class="text-xs text-slate-500">Belum ada guru atau staff yang sedang melakukan scan masuk ruangan.</p>
                </template>
                <template x-for="av in live.avatars" :key="'list-' + av.activity_id">
                    <button type="button"
                            @click="focusAvatar(av)"
                            class="w-full text-left rounded-2xl border border-slate-100 hover:border-blue-300 bg-slate-50/80 px-3 py-2.5 flex items-center justify-between gap-2 text-xs transition">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="`background:${gpsColor(av.gps_status)}`"></span>
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 truncate" x-text="av.name"></p>
                                <p class="text-slate-500 truncate" x-text="av.room_code + ' ' + av.room_name + ' • ' + av.activity_note"></p>
                            </div>
                        </div>
                        <span class="font-mono font-bold text-slate-700 bg-white px-2 py-1 rounded-lg border border-slate-200 shrink-0"
                              x-text="formatTimer(av.entered_at_iso)"></span>
                    </button>
                </template>
            </div>
        </div>
    </section>

    {{-- Modal Denah Referensi 2D --}}
    @if($referenceFloorplanUrl)
        <div x-show="showReferenceModal" x-cloak class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" @click.self="showReferenceModal = false">
            <div class="bg-white rounded-3xl max-w-5xl w-full p-4 space-y-3 shadow-2xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-slate-900">Referensi Denah Sekolah 2026-2027 (Gedung 1 &ndash; Gedung 8)</h3>
                    <button type="button" @click="showReferenceModal = false" class="px-3 py-1 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold">Tutup</button>
                </div>
                <div class="max-h-[75vh] overflow-auto rounded-2xl border border-slate-200">
                    <img src="{{ $referenceFloorplanUrl }}" alt="Denah Sekolah 2026-2027" class="w-full h-auto">
                </div>
            </div>
        </div>
    @endif
</div>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('isometricSchoolMap', ({ buildings, initialLive, liveUrl }) => ({
        buildings,
        live: initialLive,
        viewMode: 'campus',
        selectedBuildingId: buildings[0]?.id || null,
        selectedFloor: 1,
        selectedRoom: null,
        selectedAvatar: null,
        showCustomOverlay: false,
        showReferenceModal: false,
        nowTick: Date.now(),

        init() {
            setInterval(() => {
                this.nowTick = Date.now();
            }, 1000);

            setInterval(() => this.refreshLive(), 5000);
        },

        async refreshLive() {
            try {
                const res = await fetch(liveUrl, { headers: { Accept: 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                this.live = data;
                if (this.selectedAvatar) {
                    const updated = data.avatars.find(a => a.activity_id === this.selectedAvatar.activity_id);
                    if (updated) this.selectedAvatar = updated;
                }
            } catch (_) {}
        },

        selectCampus() {
            this.viewMode = 'campus';
            this.selectedRoom = null;
            this.selectedAvatar = null;
        },

        selectBuilding(buildingId) {
            this.selectedBuildingId = buildingId;
            this.selectedFloor = 1;
            this.viewMode = 'building';
            this.selectedRoom = null;
            this.selectedAvatar = null;
        },

        focusAvatar(av) {
            this.selectedBuildingId = av.building_id;
            this.selectedFloor = av.floor || 1;
            this.viewMode = 'building';
            this.selectedAvatar = av;
            this.selectedRoom = null;
        },

        currentBuilding() {
            return this.buildings.find(b => b.id === this.selectedBuildingId) || null;
        },

        sortedBuildings() {
            return [...this.buildings].sort((a, b) => (a.iso_x + a.iso_y) - (b.iso_x + b.iso_y));
        },

        currentFloorRooms() {
            const b = this.currentBuilding();
            if (!b) return [];
            return b.rooms
                .filter(r => Number(r.floor) === Number(this.selectedFloor))
                .sort((a, b) => (a.iso_x + a.iso_y) - (b.iso_x + b.iso_y));
        },

        currentFloorAvatars() {
            return this.live.avatars.filter(
                a => Number(a.building_id) === Number(this.selectedBuildingId) && Number(a.floor) === Number(this.selectedFloor)
            );
        },

        buildingActiveCount(buildingId) {
            return this.live.building_counts?.[buildingId] || 0;
        },

        // Proyeksi Kampus (0..660, 0..640) ke viewBox 1100x620
        projectCampus(x, y, z = 0) {
            const originX = 550;
            const originY = 55;
            const scale = 0.72;
            const px = originX + (x - y) * 0.9 * scale;
            const py = originY + (x + y) * 0.45 * scale - z;
            return { x: Math.round(px * 10) / 10, y: Math.round(py * 10) / 10 };
        },

        campusFootprintPoints(x, y, w, h) {
            const p1 = this.projectCampus(x, y, 0);
            const p2 = this.projectCampus(x + w, y, 0);
            const p3 = this.projectCampus(x + w, y + h, 0);
            const p4 = this.projectCampus(x, y + h, 0);
            return `${p1.x},${p1.y} ${p2.x},${p2.y} ${p3.x},${p3.y} ${p4.x},${p4.y}`;
        },

        campusRoofPoints(x, y, w, h, z) {
            const p1 = this.projectCampus(x, y, z);
            const p2 = this.projectCampus(x + w, y, z);
            const p3 = this.projectCampus(x + w, y + h, z);
            const p4 = this.projectCampus(x, y + h, z);
            return `${p1.x},${p1.y} ${p2.x},${p2.y} ${p3.x},${p3.y} ${p4.x},${p4.y}`;
        },

        campusLeftWallPoints(x, y, w, h, z) {
            const b1 = this.projectCampus(x, y + h, 0);
            const b2 = this.projectCampus(x + w, y + h, 0);
            const t2 = this.projectCampus(x + w, y + h, z);
            const t1 = this.projectCampus(x, y + h, z);
            return `${b1.x},${b1.y} ${b2.x},${b2.y} ${t2.x},${t2.y} ${t1.x},${t1.y}`;
        },

        campusRightWallPoints(x, y, w, h, z) {
            const b1 = this.projectCampus(x + w, y, 0);
            const b2 = this.projectCampus(x + w, y + h, 0);
            const t2 = this.projectCampus(x + w, y + h, z);
            const t1 = this.projectCampus(x + w, y, z);
            return `${b1.x},${b1.y} ${b2.x},${b2.y} ${t2.x},${t2.y} ${t1.x},${t1.y}`;
        },

        campusCenter(x, y, w, h, z = 0) {
            return this.projectCampus(x + w / 2, y + h / 2, z);
        },

        // Proyeksi Lantai Gedung (0..450, 0..420) ke viewBox 960x560
        projectIso(x, y, z = 0) {
            const originX = 480;
            const originY = 75;
            const scale = 0.72;
            const px = originX + (x - y) * 0.9 * scale;
            const py = originY + (x + y) * 0.45 * scale - z;
            return { x: Math.round(px * 10) / 10, y: Math.round(py * 10) / 10 };
        },

        isoFootprintPoints(x, y, w, h) {
            const p1 = this.projectIso(x, y, 0);
            const p2 = this.projectIso(x + w, y, 0);
            const p3 = this.projectIso(x + w, y + h, 0);
            const p4 = this.projectIso(x, y + h, 0);
            return `${p1.x},${p1.y} ${p2.x},${p2.y} ${p3.x},${p3.y} ${p4.x},${p4.y}`;
        },

        isoRoofPoints(x, y, w, h, z) {
            const p1 = this.projectIso(x, y, z);
            const p2 = this.projectIso(x + w, y, z);
            const p3 = this.projectIso(x + w, y + h, z);
            const p4 = this.projectIso(x, y + h, z);
            return `${p1.x},${p1.y} ${p2.x},${p2.y} ${p3.x},${p3.y} ${p4.x},${p4.y}`;
        },

        isoLeftWallPoints(x, y, w, h, z) {
            const b1 = this.projectIso(x, y + h, 0);
            const b2 = this.projectIso(x + w, y + h, 0);
            const t2 = this.projectIso(x + w, y + h, z);
            const t1 = this.projectIso(x, y + h, z);
            return `${b1.x},${b1.y} ${b2.x},${b2.y} ${t2.x},${t2.y} ${t1.x},${t1.y}`;
        },

        isoRightWallPoints(x, y, w, h, z) {
            const b1 = this.projectIso(x + w, y, 0);
            const b2 = this.projectIso(x + w, y + h, 0);
            const t2 = this.projectIso(x + w, y + h, z);
            const t1 = this.projectIso(x + w, y, z);
            return `${b1.x},${b1.y} ${b2.x},${b2.y} ${t2.x},${t2.y} ${t1.x},${t1.y}`;
        },

        isoCenter(x, y, w, h, z = 0) {
            return this.projectIso(x + w / 2, y + h / 2, z);
        },

        avatarPosition(av, indexInFloor) {
            const room = this.currentFloorRooms().find(r => r.id === av.room_id);
            if (!room) return { x: 480, y: 260 };
            const sameRoomAvatars = this.currentFloorAvatars().filter(a => a.room_id === av.room_id);
            const posIdx = sameRoomAvatars.findIndex(a => a.activity_id === av.activity_id);
            const offsetX = (posIdx % 2 === 0 ? -16 : 16) * (sameRoomAvatars.length > 1 ? 1 : 0);
            const offsetY = Math.floor(posIdx / 2) * 14;
            const center = this.isoCenter(room.iso_x, room.iso_y, room.iso_w, room.iso_h, 30);
            return { x: center.x + offsetX, y: center.y - 6 + offsetY };
        },

        gpsColor(status) {
            if (status === 'valid') return '#10b981';
            if (status === 'weak_signal') return '#f59e0b';
            if (status === 'out_of_range') return '#ef4444';
            return '#94a3b8';
        },

        gpsTextClass(status) {
            if (status === 'valid') return 'text-emerald-600';
            if (status === 'weak_signal') return 'text-amber-600';
            if (status === 'out_of_range') return 'text-rose-600';
            return 'text-slate-600';
        },

        formatTimer(iso) {
            if (!iso) return '00:00';
            const start = new Date(iso).getTime();
            const diff = Math.max(0, Math.floor((this.nowTick - start) / 1000));
            const h = Math.floor(diff / 3600);
            const m = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
            const s = String(diff % 60).padStart(2, '0');
            return h > 0 ? `${h}:${m}:${s}` : `${m}:${s}`;
        },

        truncate(text, max) {
            if (!text) return '';
            return text.length > max ? text.slice(0, max - 1) + '…' : text;
        },

        shadeColor(hex, percent) {
            if (!hex || !hex.startsWith('#')) return '#334155';
            let num = parseInt(hex.slice(1), 16);
            let r = Math.min(255, Math.max(0, (num >> 16) + percent));
            let g = Math.min(255, Math.max(0, ((num >> 8) & 0x00FF) + percent));
            let b = Math.min(255, Math.max(0, (num & 0x0000FF) + percent));
            return `rgb(${r},${g},${b})`;
        },
    }));
});
</script>
@endpush
@endsection

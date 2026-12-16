@extends('layouts.app')

@section('title', 'Virtual Map Sekolah')

@section('content')
<div class="space-y-4"
     @keydown.escape.window="if (isFullscreen && !nativeFullscreenActive) exitFullscreen()"
     x-data="isometricSchoolMap({
    buildings: @js($buildings),
    initialLive: @js($initialLiveData),
    liveUrl: '{{ route('map.live', [], false) }}'
})">
    {{-- Header & Ringkasan Live --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-4 sm:p-5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-extrabold text-slate-900">Virtual Map Sekolah</h1>
                <p class="text-xs text-slate-500">
                    Virtual map arsitektural 3D sekolah lengkap dengan interior ruangan, avatar warga sekolah hidup, &amp; validasi GPS realtime.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                @if(auth()->user()?->isAdmin())
                    <a href="{{ route('admin.map-studio') }}" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold shadow-sm">
                        Konversi &amp; Studio Denah
                    </a>
                @endif
                @if($referenceFloorplanUrl)
                    <button type="button" @click="showReferenceModal = true" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">
                        Denah Asli 2D
                    </button>
                @endif
                <button type="button" @click="toggleFullscreen()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold shadow-sm transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-5h-4m4 0v4m0-4l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                    <span>Layar Penuh</span>
                </button>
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

        {{-- Pencarian Guru / Staff di Virtual Map --}}
        <div class="relative" @click.outside="searchFocused = false">
            <div class="flex items-center gap-2 rounded-2xl border border-slate-200 bg-slate-50/80 px-3.5 py-2 focus-within:bg-white focus-within:border-blue-400 transition">
                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input
                    type="text"
                    x-model="searchQuery"
                    @focus="searchFocused = true"
                    @keydown.enter.prevent="focusFirstMatch()"
                    @keydown.escape="searchFocused = false"
                    placeholder="Cari nama guru / staff, NUPTK, mapel, atau kode ruangan..."
                    class="w-full bg-transparent text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:shadow-none"
                >
                <button
                    type="button"
                    x-show="searchQuery.trim().length > 0"
                    x-cloak
                    @click="clearSearch()"
                    class="px-2 py-0.5 rounded-lg bg-slate-200/80 hover:bg-slate-300 text-[11px] font-bold text-slate-600 shrink-0"
                >
                    Reset
                </button>
            </div>

            {{-- Dropdown Hasil Pencarian Cepat --}}
            <div
                x-show="searchFocused && searchQuery.trim().length > 0"
                x-cloak
                class="absolute left-0 right-0 mt-1.5 z-40 rounded-2xl bg-white border border-slate-200 shadow-xl max-h-80 overflow-y-auto divide-y divide-slate-100"
            >
                <template x-if="filteredMembers().length === 0">
                    <div class="p-4 text-center text-xs text-slate-500">
                        Tidak ada guru atau staff yang cocok dengan "<span class="font-bold text-slate-700" x-text="searchQuery"></span>".
                    </div>
                </template>
                <template x-for="m in filteredMembers().slice(0, 12)" :key="'search-m-' + m.user_id">
                    <button
                        type="button"
                        @click="focusMember(m)"
                        class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 flex items-center justify-between gap-3 text-xs transition"
                    >
                        <div class="flex items-center gap-2.5 min-w-0">
                            <img :src="m.avatar_url" :alt="m.name" class="w-8 h-8 rounded-full object-cover ring-1 ring-slate-200 shrink-0">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-bold text-slate-900 truncate" x-text="m.name"></span>
                                    <template x-if="m.employment_short">
                                        <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold"
                                              :class="m.employment_short === 'GTT' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600'"
                                              x-text="m.employment_short"></span>
                                    </template>
                                    <template x-if="m.unit_label">
                                        <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-emerald-50 text-emerald-700"
                                              x-text="m.unit_label"></span>
                                    </template>
                                </div>
                                <p class="text-[11px] text-slate-500 truncate" x-text="m.role_label + (m.nip ? ' • ' + m.nip : '') + (m.position ? ' • ' + m.position : '')"></p>
                            </div>
                        </div>

                        <div class="text-right shrink-0 space-y-0.5">
                            <span
                                class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold"
                                :class="{
                                    'bg-emerald-100 text-emerald-800': m.presence_status === 'in_room' && m.gps_status === 'valid',
                                    'bg-amber-100 text-amber-800': m.presence_status === 'in_room' && m.gps_status !== 'valid' && m.gps_status !== 'out_of_range',
                                    'bg-rose-100 text-rose-800': m.presence_status === 'in_room' && m.gps_status === 'out_of_range',
                                    'bg-blue-100 text-blue-800': m.presence_status === 'checked_in',
                                    'bg-orange-100 text-orange-800': m.presence_status === 'out_permit',
                                    'bg-purple-100 text-purple-800': m.presence_status === 'on_leave',
                                    'bg-slate-100 text-slate-600': m.presence_status === 'checked_out' || m.presence_status === 'not_present'
                                }"
                                x-text="m.presence_label"
                            ></span>
                            <template x-if="m.presence_status === 'in_room'">
                                <p class="text-[10px] font-bold text-blue-600">Klik untuk sorot di peta &rarr;</p>
                            </template>
                        </div>
                    </button>
                </template>
                <template x-if="filteredMembers().length > 12">
                    <div class="px-3.5 py-2 text-[11px] text-slate-400 text-center bg-slate-50">
                        Menampilkan 12 dari <span x-text="filteredMembers().length"></span> hasil. Ketik lebih spesifik untuk mempersempit.
                    </div>
                </template>
            </div>

            {{-- Info status bila pegawai yang dicari belum berada di dalam ruangan --}}
            <template x-if="searchNotice">
                <div class="mt-2 rounded-2xl border border-blue-200 bg-blue-50/70 px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs text-blue-950">
                    <span x-text="searchNotice.text"></span>
                    <div class="flex items-center gap-2 shrink-0">
                        <template x-if="searchNotice.workRoom">
                            <button
                                type="button"
                                @click="focusWorkRoom(searchNotice.workRoom)"
                                class="px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-[11px] font-bold"
                            >
                                Lihat Ruang Kerja (<span x-text="searchNotice.workRoom.code"></span>)
                            </button>
                        </template>
                        <button type="button" @click="searchNotice = null" class="px-2 py-0.5 rounded-lg bg-white/80 hover:bg-white text-slate-600 font-bold">&times;</button>
                    </div>
                </div>
            </template>
        </div>

        {{-- Switcher Overview Sekolah / Gedung 1..8 --}}
        <div class="flex flex-wrap items-center gap-1.5 pt-1">
            <button type="button"
                    @click="selectSchoolOverview()"
                    class="px-3 py-2 rounded-xl text-xs font-bold transition"
                    :class="viewMode === 'campus' ? 'bg-slate-900 text-white shadow' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'">
                Overview Sekolah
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

        {{-- Switcher Lantai --}}
        <template x-if="viewMode === 'building' && currentBuilding()">
            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-extrabold text-slate-800" x-text="currentBuilding().name + ':'"></span>
                    <template x-for="fl in Array.from({ length: currentBuilding().floors }, (_, i) => i + 1)" :key="fl">
                        <button type="button"
                                @click="selectFloor(fl)"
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

    {{-- Canvas Virtual Map Sekolah --}}
    <section x-ref="mapStage"
             :class="isFullscreen ? 'fixed inset-0 z-50 flex flex-col bg-[#ede7dd]' : 'rounded-3xl bg-[#ede7dd] border border-stone-300/80 shadow-xl overflow-hidden'">
        <div class="px-4 py-2.5 bg-white/95 border-b border-stone-200 flex flex-wrap items-center justify-between gap-2 text-[11px] text-stone-700 shrink-0">
            <div class="flex flex-wrap items-center gap-3">
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> GPS Valid</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Sinyal Lemah</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Di Luar Radius</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-white border border-stone-400"></span> NPC Siswa</span>
                <span class="hidden sm:inline text-stone-300">|</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-sky-500"></span> Lt. 1</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-yellow-400"></span> Lt. 2</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span> Lt. 3</span>
                <template x-if="isFullscreen">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                        <span x-text="live.total_active + ' Aktif • ' + live.updated_at"></span>
                    </span>
                </template>
            </div>
            <div class="flex items-center gap-1.5">
                <button type="button" @click="toggleNpcs()" class="px-2.5 py-1 rounded-lg font-bold transition"
                        :class="showNpcs ? 'bg-emerald-600 text-white shadow-sm' : 'bg-stone-200 text-stone-600'">
                    <span x-text="showNpcs ? 'NPC Siswa: ON' : 'NPC Siswa: OFF'"></span>
                </button>
                <button type="button" @click="renderer?.zoomBy(1.15)" class="px-2 py-1 rounded-lg bg-stone-200 hover:bg-stone-300 font-bold text-stone-800">+</button>
                <button type="button" @click="renderer?.zoomBy(0.87)" class="px-2 py-1 rounded-lg bg-stone-200 hover:bg-stone-300 font-bold text-stone-800">&minus;</button>
                <button type="button" @click="renderer?.resetView()" class="px-2.5 py-1 rounded-lg bg-stone-200 hover:bg-stone-300 font-semibold text-stone-700">Reset</button>
                <button type="button"
                        @click="toggleFullscreen()"
                        :title="isFullscreen ? 'Keluar Layar Penuh (Esc)' : 'Perbesar Layar Penuh'"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg font-bold transition"
                        :class="isFullscreen ? 'bg-rose-600 hover:bg-rose-500 text-white shadow-sm' : 'bg-blue-600 hover:bg-blue-500 text-white shadow-sm'">
                    <svg x-show="!isFullscreen" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-5h-4m4 0v4m0-4l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                    <svg x-show="isFullscreen" x-cloak class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 9V4H4m0 0l5 5M15 9V4h5m0 0l-5 5M9 15v5H4m0 0l5-5m6 5v-5h5m0 0l-5-5"/></svg>
                    <span x-text="isFullscreen ? 'Keluar Fullscreen' : 'Fullscreen'"></span>
                </button>
            </div>
        </div>

        {{-- Bar Navigasi Cepat Gedung & Lantai Saat Mode Fullscreen --}}
        <div x-show="isFullscreen" x-cloak class="px-4 py-2 bg-white/90 border-b border-stone-200 flex flex-wrap items-center justify-between gap-2 text-[11px] shrink-0">
            <div class="flex flex-wrap items-center gap-1.5">
                <div class="relative mr-1" @click.outside="fsSearchFocused = false">
                    <input
                        type="text"
                        x-model="searchQuery"
                        @focus="fsSearchFocused = true"
                        @keydown.enter.prevent="focusFirstMatch()"
                        @keydown.escape="fsSearchFocused = false"
                        placeholder="Cari guru / staff..."
                        class="w-44 sm:w-56 rounded-lg border border-stone-300 bg-white px-2.5 py-1 text-[11px] text-slate-800 placeholder:text-slate-400"
                    >
                    <div
                        x-show="fsSearchFocused && searchQuery.trim().length > 0"
                        x-cloak
                        class="absolute left-0 mt-1 w-72 sm:w-80 z-50 rounded-xl bg-white border border-stone-200 shadow-2xl max-h-64 overflow-y-auto divide-y divide-slate-100"
                    >
                        <template x-if="filteredMembers().length === 0">
                            <p class="p-3 text-center text-[11px] text-slate-500">Tidak ditemukan.</p>
                        </template>
                        <template x-for="m in filteredMembers().slice(0, 8)" :key="'fs-search-m-' + m.user_id">
                            <button
                                type="button"
                                @click="focusMember(m); fsSearchFocused = false"
                                class="w-full text-left px-3 py-2 hover:bg-slate-50 flex items-center justify-between gap-2 text-[11px]"
                            >
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-900 truncate" x-text="m.name"></p>
                                    <p class="text-[10px] text-slate-500 truncate" x-text="m.presence_label"></p>
                                </div>
                                <span x-show="m.presence_status === 'in_room'" class="text-[10px] font-bold text-blue-600 shrink-0">Sorot &rarr;</span>
                            </button>
                        </template>
                    </div>
                </div>
                <button type="button"
                        @click="selectSchoolOverview()"
                        class="px-2.5 py-1 rounded-lg font-bold transition"
                        :class="viewMode === 'campus' ? 'bg-slate-900 text-white shadow-xs' : 'bg-stone-200/80 text-stone-700 hover:bg-stone-300/80'">
                    Overview Sekolah
                </button>
                <template x-for="b in buildings" :key="'fs-b-' + b.id">
                    <button type="button"
                            @click="selectBuilding(b.id)"
                            class="px-2.5 py-1 rounded-lg font-bold transition flex items-center gap-1"
                            :class="viewMode === 'building' && selectedBuildingId === b.id ? 'bg-blue-600 text-white shadow-xs' : 'bg-stone-200/80 text-stone-700 hover:bg-stone-300/80'">
                        <span x-text="b.code.replace('GD-', 'Gd. ')"></span>
                        <span class="px-1 rounded-full text-[10px]"
                              :class="viewMode === 'building' && selectedBuildingId === b.id ? 'bg-white/20 text-white' : 'bg-blue-100 text-blue-700'"
                              x-text="buildingActiveCount(b.id)"></span>
                    </button>
                </template>
            </div>
            <template x-if="viewMode === 'building' && currentBuilding()">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="font-bold text-stone-700" x-text="currentBuilding().name + ':'"></span>
                    <template x-for="fl in Array.from({ length: currentBuilding().floors }, (_, i) => i + 1)" :key="'fs-fl-' + fl">
                        <button type="button"
                                @click="selectFloor(fl)"
                                class="px-2.5 py-1 rounded-lg font-bold transition"
                                :class="selectedFloor === fl ? 'bg-slate-900 text-white shadow-xs' : 'bg-stone-200/80 text-stone-700 hover:bg-stone-300/80'"
                                x-text="'Lt. ' + fl"></button>
                    </template>
                </div>
            </template>
        </div>

        <div class="relative w-full" :class="isFullscreen ? 'flex-1 min-h-0' : 'h-[460px] sm:h-[560px]'">
            <canvas x-ref="isoCanvas" class="w-full h-full block touch-none"></canvas>
            <div class="pointer-events-none absolute bottom-3 left-3 px-3 py-1.5 rounded-xl bg-white/90 border border-stone-200 shadow-sm text-[11px] text-stone-700 font-medium">
                <span x-text="viewMode === 'campus' ? 'Drag untuk geser • Scroll/Pinch zoom • Klik gedung untuk masuk' : 'Drag untuk geser • Klik ruangan atau karakter guru/staff'"></span>
            </div>

            {{-- Kartu Info Mini saat Avatar / Ruangan Dipilih di Fullscreen --}}
            <template x-if="isFullscreen && (selectedAvatar || selectedRoom)">
                <div class="absolute bottom-3 right-3 max-w-xs w-full rounded-2xl bg-white/95 backdrop-blur border border-stone-200 shadow-xl p-3 text-xs space-y-1.5">
                    <div class="flex items-start justify-between gap-2">
                        <template x-if="selectedAvatar">
                            <div class="flex items-center gap-2 min-w-0">
                                <img :src="selectedAvatar.avatar_url" class="w-9 h-9 rounded-xl object-cover ring-1 ring-blue-200 shrink-0">
                                <div class="min-w-0">
                                    <p class="font-extrabold text-slate-900 truncate" x-text="selectedAvatar.name"></p>
                                    <p class="text-[11px] text-blue-600 font-semibold truncate" x-text="selectedAvatar.room_name + ' • ' + formatTimer(selectedAvatar.entered_at_iso)"></p>
                                    <p class="text-[11px] font-bold" :class="gpsTextClass(selectedAvatar.gps_status)" x-text="selectedAvatar.gps_label"></p>
                                </div>
                            </div>
                        </template>
                        <template x-if="!selectedAvatar && selectedRoom">
                            <div class="min-w-0">
                                <p class="font-extrabold text-slate-900 truncate" x-text="selectedRoom.name + ' (' + selectedRoom.code + ')'"></p>
                                <p class="text-[11px] text-slate-500" x-text="'Lt. ' + selectedRoom.floor + ' • Radius ' + selectedRoom.radius_meters + 'm'"></p>
                                <p class="text-[11px] font-bold text-blue-700" x-text="'Penghuni aktif: ' + (live.room_counts[selectedRoom.id] || 0) + ' orang'"></p>
                            </div>
                        </template>
                        <button type="button" @click="selectedAvatar = null; selectedRoom = null" class="px-2 py-0.5 rounded-lg bg-stone-100 hover:bg-stone-200 text-stone-600 font-bold shrink-0">&times;</button>
                    </div>
                </div>
            </template>
        </div>
    </section>

    {{-- Detail Panel Avatar / Ruangan & Daftar Aktivitas Live --}}
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5">
            <h2 class="text-sm font-extrabold text-slate-900 mb-3">Detail Lokasi, Properti &amp; Validasi GPS</h2>

            <template x-if="selectedAvatar">
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <img :src="selectedAvatar.avatar_url" class="w-12 h-12 rounded-2xl object-cover ring-2 ring-blue-100">
                            <div>
                                <p class="font-extrabold text-slate-900" x-text="selectedAvatar.name"></p>
                                <p class="text-xs text-blue-600 font-semibold" x-text="selectedAvatar.role_label + ' • ' + selectedAvatar.activity_note"></p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="remindAvatar(selectedAvatar)"
                            :disabled="remindingId === selectedAvatar.activity_id"
                            class="px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-bold disabled:opacity-50 transition"
                        >
                            <span x-text="remindingId === selectedAvatar.activity_id ? 'Mengirim...' : 'Kirim Pengingat GPS'"></span>
                        </button>
                    </div>
                    <template x-if="remindFeedback">
                        <div class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-[11px] font-semibold text-slate-700" x-text="remindFeedback"></div>
                    </template>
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
                            <p class="text-slate-400">Kesegaran Sinyal &amp; Jarak</p>
                            <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold"
                                      :class="freshnessBadgeClass(selectedAvatar.signal_freshness)"
                                      x-text="selectedAvatar.signal_freshness_label || 'Live'"></span>
                                <span x-show="selectedAvatar.wifi_verified" x-cloak class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Wi-Fi Sekolah</span>
                            </div>
                            <p class="font-bold text-slate-700 mt-1" x-text="(selectedAvatar.distance_meters !== null ? Math.round(selectedAvatar.distance_meters) + ' m' : '-') + ' • Ping ' + (selectedAvatar.last_gps_at || '-')"></p>
                        </div>
                    </div>
                </div>
            </template>

            <template x-if="!selectedAvatar && selectedRoom">
                <div class="space-y-2 text-xs">
                    <p class="text-base font-extrabold text-slate-900" x-text="selectedRoom.name + ' (' + selectedRoom.code + ')'"></p>
                    <p class="text-slate-500" x-text="'Lantai ' + selectedRoom.floor + ' • Preset Interior: ' + (selectedRoom.props?.preset || selectedRoom.type) + ' • Radius GPS: ' + selectedRoom.radius_meters + 'm'"></p>
                    <p class="font-semibold text-blue-700" x-text="'Penghuni aktif saat ini: ' + (live.room_counts[selectedRoom.id] || 0) + ' orang'"></p>
                </div>
            </template>

            <template x-if="!selectedAvatar && !selectedRoom">
                <p class="text-xs text-slate-500">Pilih gedung pada <strong>Overview Sekolah</strong> atau klik ruangan / avatar karakter untuk melihat detail posisi, properti ruangan, dan status GPS.</p>
            </template>
        </div>

        <div class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5">
            <div class="flex items-center justify-between gap-2 mb-3">
                <h2 class="text-sm font-extrabold text-slate-900">Aktivitas Warga Sekolah Live</h2>
                <span x-show="searchQuery.trim().length > 0" x-cloak class="text-[11px] font-semibold text-blue-700"
                      x-text="'Filter: ' + filteredLiveAvatars().length + ' / ' + live.avatars.length"></span>
            </div>
            <div class="space-y-2 max-h-64 overflow-y-auto pr-1">
                <template x-if="live.avatars.length === 0">
                    <p class="text-xs text-slate-500">Belum ada guru atau staff yang sedang melakukan scan masuk ruangan.</p>
                </template>
                <template x-if="live.avatars.length > 0 && filteredLiveAvatars().length === 0">
                    <p class="text-xs text-slate-500">Tidak ada warga aktif di ruangan yang cocok dengan pencarian Anda.</p>
                </template>
                <template x-for="av in filteredLiveAvatars()" :key="'list-' + av.activity_id">
                    <button type="button"
                            @click="focusAvatar(av)"
                            class="w-full text-left rounded-2xl border border-slate-100 hover:border-blue-300 bg-slate-50/80 px-3 py-2.5 flex items-center justify-between gap-2 text-xs transition">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="`background:${gpsColor(av.gps_status)}`"></span>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <p class="font-bold text-slate-900 truncate" x-text="av.name"></p>
                                    <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold"
                                          :class="freshnessBadgeClass(av.signal_freshness)"
                                          x-text="av.signal_freshness_label || 'Live'"></span>
                                </div>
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
                    <h3 class="text-sm font-extrabold text-slate-900">Referensi Denah Sekolah</h3>
                    <button type="button" @click="showReferenceModal = false" class="px-3 py-1 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold">Tutup</button>
                </div>
                <div class="max-h-[75vh] overflow-auto rounded-2xl border border-slate-200">
                    <img src="{{ $referenceFloorplanUrl }}" alt="Denah Sekolah" class="w-full h-auto">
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
        showNpcs: true,
        showReferenceModal: false,
        isFullscreen: false,
        nativeFullscreenActive: false,
        searchQuery: '',
        searchFocused: false,
        fsSearchFocused: false,
        searchNotice: null,
        remindingId: null,
        remindFeedback: '',
        nowTick: Date.now(),
        renderer: null,

        init() {
            const syncFsState = () => {
                const fsEl = document.fullscreenElement || document.webkitFullscreenElement;
                if (fsEl && fsEl === this.$refs.mapStage) {
                    this.nativeFullscreenActive = true;
                    this.isFullscreen = true;
                } else if (this.nativeFullscreenActive) {
                    this.nativeFullscreenActive = false;
                    this.isFullscreen = false;
                }
                document.body.classList.toggle('overflow-hidden', this.isFullscreen);
                this.$nextTick(() => this.renderer?.resetView());
            };
            document.addEventListener('fullscreenchange', syncFsState);
            document.addEventListener('webkitfullscreenchange', syncFsState);

            this.$nextTick(() => {
                if (this.$refs.isoCanvas && window.createIsoOfficeRenderer) {
                    this.renderer = window.createIsoOfficeRenderer(this.$refs.isoCanvas, {
                        buildings: this.buildings,
                        live: this.live,
                        onSelectBuilding: (buildingId) => this.selectBuilding(buildingId),
                        onSelectRoom: (roomId) => {
                            const b = this.currentBuilding();
                            this.selectedRoom = b?.rooms.find((r) => Number(r.id) === Number(roomId)) || null;
                            this.selectedAvatar = null;
                        },
                        onSelectAvatar: (av) => {
                            this.selectedAvatar = av;
                            this.selectedRoom = null;
                            this.remindFeedback = '';
                        },
                    });
                }
            });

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
                this.renderer?.setState({ live: data });
                if (this.selectedAvatar) {
                    const updated = data.avatars.find(a => a.activity_id === this.selectedAvatar.activity_id);
                    if (updated) this.selectedAvatar = updated;
                }
            } catch (_) {}
        },

        selectSchoolOverview() {
            this.viewMode = 'campus';
            this.selectedRoom = null;
            this.selectedAvatar = null;
            this.renderer?.setState({
                viewMode: 'campus',
                selectedRoomId: null,
                selectedAvatarId: null,
            });
            this.renderer?.resetView();
        },

        selectBuilding(buildingId) {
            this.selectedBuildingId = buildingId;
            this.selectedFloor = 1;
            this.viewMode = 'building';
            this.selectedRoom = null;
            this.selectedAvatar = null;
            this.renderer?.setState({
                viewMode: 'building',
                selectedBuildingId: buildingId,
                selectedFloor: 1,
                selectedRoomId: null,
                selectedAvatarId: null,
            });
            this.renderer?.resetView();
        },

        selectFloor(floor) {
            this.selectedFloor = floor;
            this.selectedRoom = null;
            this.selectedAvatar = null;
            this.renderer?.setState({
                selectedFloor: floor,
                selectedRoomId: null,
                selectedAvatarId: null,
            });
        },

        toggleNpcs() {
            this.showNpcs = !this.showNpcs;
            this.renderer?.setState({ showNpcs: this.showNpcs });
        },

        async toggleFullscreen() {
            if (this.isFullscreen) {
                await this.exitFullscreen();
                return;
            }

            this.isFullscreen = true;
            document.body.classList.add('overflow-hidden');

            const stage = this.$refs.mapStage;
            try {
                if (stage?.requestFullscreen) {
                    await stage.requestFullscreen();
                    this.nativeFullscreenActive = true;
                } else if (stage?.webkitRequestFullscreen) {
                    await stage.webkitRequestFullscreen();
                    this.nativeFullscreenActive = true;
                }
            } catch (_) {
                // Fallback CSS fullscreen tetap aktif bila browser memblokir Fullscreen API
                this.nativeFullscreenActive = false;
            }

            this.$nextTick(() => this.renderer?.resetView());
        },

        async exitFullscreen() {
            const fsEl = document.fullscreenElement || document.webkitFullscreenElement;
            try {
                if (fsEl && document.exitFullscreen) {
                    await document.exitFullscreen();
                } else if (fsEl && document.webkitExitFullscreen) {
                    await document.webkitExitFullscreen();
                }
            } catch (_) {}

            this.nativeFullscreenActive = false;
            this.isFullscreen = false;
            document.body.classList.remove('overflow-hidden');
            this.$nextTick(() => this.renderer?.resetView());
        },

        focusAvatar(av) {
            this.searchNotice = null;
            this.selectedBuildingId = av.building_id;
            this.selectedFloor = av.floor || 1;
            this.viewMode = 'building';
            this.selectedAvatar = av;
            this.selectedRoom = null;
            this.renderer?.setState({
                viewMode: 'building',
                selectedBuildingId: av.building_id,
                selectedFloor: av.floor || 1,
                selectedAvatarId: av.activity_id,
                selectedRoomId: null,
            });
            this.renderer?.resetView();
            if (!this.isFullscreen) {
                this.$refs.mapStage?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        },

        clearSearch() {
            this.searchQuery = '';
            this.searchFocused = false;
            this.fsSearchFocused = false;
            this.searchNotice = null;
        },

        filteredMembers() {
            const q = this.searchQuery.trim().toLowerCase();
            const list = Array.isArray(this.live.members) ? this.live.members : [];
            if (!q) return list;

            const rank = (status) => {
                if (status === 'in_room') return 0;
                if (status === 'checked_in') return 1;
                if (status === 'out_permit') return 2;
                if (status === 'on_leave') return 3;
                if (status === 'checked_out') return 4;
                return 5;
            };

            return list
                .filter((m) => {
                    const haystack = [
                        m.name,
                        m.nip,
                        m.role_label,
                        m.employment_short,
                        m.unit_label,
                        m.position,
                        m.room_code,
                        m.room_name,
                        m.work_room_code,
                        m.work_room_name,
                        m.presence_label,
                    ].filter(Boolean).join(' ').toLowerCase();
                    return haystack.includes(q);
                })
                .sort((a, b) => rank(a.presence_status) - rank(b.presence_status));
        },

        filteredLiveAvatars() {
            const q = this.searchQuery.trim().toLowerCase();
            const avatars = Array.isArray(this.live.avatars) ? this.live.avatars : [];
            if (!q) return avatars;

            return avatars.filter((av) => {
                const haystack = [
                    av.name,
                    av.role_label,
                    av.unit_label,
                    av.room_code,
                    av.room_name,
                    av.activity_note,
                ].filter(Boolean).join(' ').toLowerCase();
                return haystack.includes(q);
            });
        },

        focusFirstMatch() {
            const matches = this.filteredMembers();
            if (matches.length === 0) return;
            this.focusMember(matches[0]);
        },

        focusMember(member) {
            this.searchFocused = false;
            this.fsSearchFocused = false;

            if (member.presence_status === 'in_room' && member.activity_id) {
                const avatar = (this.live.avatars || []).find((a) => Number(a.activity_id) === Number(member.activity_id));
                if (avatar) {
                    this.focusAvatar(avatar);
                    return;
                }
            }

            this.searchNotice = {
                text: `${member.name} (${member.role_label}): ${member.presence_label}.`,
                workRoom: member.work_room_id ? {
                    id: member.work_room_id,
                    code: member.work_room_code,
                    name: member.work_room_name,
                    building_id: member.work_building_id,
                    floor: member.work_floor || 1,
                } : null,
            };
        },

        focusWorkRoom(workRoom) {
            if (!workRoom || !workRoom.building_id) return;
            this.selectedBuildingId = workRoom.building_id;
            this.selectedFloor = workRoom.floor || 1;
            this.viewMode = 'building';
            this.selectedAvatar = null;
            const b = this.currentBuilding();
            this.selectedRoom = b?.rooms.find((r) => Number(r.id) === Number(workRoom.id)) || null;
            this.renderer?.setState({
                viewMode: 'building',
                selectedBuildingId: workRoom.building_id,
                selectedFloor: workRoom.floor || 1,
                selectedAvatarId: null,
                selectedRoomId: workRoom.id,
            });
            this.renderer?.resetView();
            if (!this.isFullscreen) {
                this.$refs.mapStage?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        },

        currentBuilding() {
            return this.buildings.find(b => Number(b.id) === Number(this.selectedBuildingId)) || null;
        },

        buildingActiveCount(buildingId) {
            return this.live.building_counts?.[buildingId] || 0;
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

        freshnessBadgeClass(freshness) {
            if (freshness === 'live') return 'bg-emerald-100 text-emerald-800';
            if (freshness === 'standby') return 'bg-sky-100 text-sky-800';
            return 'bg-amber-100 text-amber-800';
        },

        async remindAvatar(av) {
            if (!av?.activity_id || this.remindingId) return;
            this.remindingId = av.activity_id;
            this.remindFeedback = '';
            try {
                const res = await fetch(`/api/map/remind/${av.activity_id}`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                });
                const data = await res.json();
                this.remindFeedback = data.message || 'Selesai memproses pengingat.';
            } catch (_) {
                this.remindFeedback = 'Gagal mengirim pengingat Push.';
            } finally {
                this.remindingId = null;
            }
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
    }));
});
</script>
@endpush
@endsection

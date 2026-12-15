<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f6f3ed">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ \App\Models\Setting::appShortName() }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="{{ $globalAppIconUrl }}">
    <link rel="icon" type="image/png" href="{{ $globalAppIconUrl }}">
    <title>@yield('title', $globalAppName ?? $globalSchoolName ?? 'Absensi Warga Sekolah')</title>
    <style>[x-cloak] { display: none !important; }</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f6f3ed] text-[#333942] antialiased min-h-screen">
@php
    $authUser = auth()->user();
    $isManager = $authUser && $authUser->isManager();
@endphp

<div class="min-h-screen flex flex-col lg:flex-row">
    {{-- Desktop Sidebar untuk Admin, Kepala Sekolah, Kurikulum & Staf Kepegawaian --}}
    @if($isManager)
        <aside class="no-print hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 bg-[#fdfbf7] border-r border-[#e8e1d5] text-[#454a52]">
            <div class="px-5 py-5 border-b border-[#ece6dc] flex items-center gap-3">
                <img src="{{ $globalAppIconUrl }}" alt="Logo {{ $globalAppName }}" class="w-9 h-9 rounded-xl object-cover bg-white border border-[#e5ded2] shadow-xs">
                <div class="min-w-0">
                    <p class="text-sm font-bold truncate text-[#2c323b]">{{ $globalAppName }}</p>
                    <p class="text-[11px] text-[#5e7a99] truncate">{{ $authUser->role->label() }} &bull; {{ $globalSchoolName }}</p>
                </div>
            </div>

            <nav class="flex-1 px-3 py-4 space-y-1 text-sm overflow-y-auto">
                @if($authUser->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.dashboard') ? 'bg-[#eaf0f7] text-[#35537a] border border-[#d6e2ef] font-semibold shadow-xs' : 'text-[#5b616b] hover:bg-[#f2ede4] hover:text-[#2e343d]' }}">
                        <span>Dashboard Admin</span>
                    </a>
                @endif

                <a href="{{ route('map.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('map.*') ? 'bg-[#eaf0f7] text-[#35537a] border border-[#d6e2ef] font-semibold shadow-xs' : 'text-[#5b616b] hover:bg-[#f2ede4] hover:text-[#2e343d]' }}">
                    <span>Virtual Map Sekolah</span>
                </a>

                <a href="{{ route('reports.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('reports.*', 'petugas.monitoring') ? 'bg-[#eaf0f7] text-[#35537a] border border-[#d6e2ef] font-semibold shadow-xs' : 'text-[#5b616b] hover:bg-[#f2ede4] hover:text-[#2e343d]' }}">
                    <span>Laporan &amp; Chart</span>
                </a>

                <a href="{{ route('assignments.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('assignments.*') ? 'bg-[#eaf0f7] text-[#35537a] border border-[#d6e2ef] font-semibold shadow-xs' : 'text-[#5b616b] hover:bg-[#f2ede4] hover:text-[#2e343d]' }}">
                    <span>
                        @if($authUser->isKurikulum())
                            Jadwal Pelajaran Guru
                        @elseif($authUser->isStafKepegawaian())
                            Ruang Kerja Staff
                        @elseif($authUser->isKepsek())
                            Supervisi Jadwal &amp; Ruang
                        @else
                            Jadwal &amp; Ruang Kerja
                        @endif
                    </span>
                </a>

                @if($authUser->canManageUsers())
                    <a href="{{ route('admin.users') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.users*') ? 'bg-[#eaf0f7] text-[#35537a] border border-[#d6e2ef] font-semibold shadow-xs' : 'text-[#5b616b] hover:bg-[#f2ede4] hover:text-[#2e343d]' }}">
                        <span>Data Guru &amp; Pegawai</span>
                    </a>
                    <a href="{{ route('docs.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('docs.*') ? 'bg-[#eaf0f7] text-[#35537a] border border-[#d6e2ef] font-semibold shadow-xs' : 'text-[#5b616b] hover:bg-[#f2ede4] hover:text-[#2e343d]' }}">
                        <span>Dokumentasi Aplikasi</span>
                    </a>
                @endif

                @if($authUser->isAdmin())
                    <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-[#9a9388]">Master &amp; Sistem</div>
                    <a href="{{ route('admin.rooms') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.rooms*', 'admin.buildings*') ? 'bg-[#eaf0f7] text-[#35537a] border border-[#d6e2ef] font-semibold shadow-xs' : 'text-[#5b616b] hover:bg-[#f2ede4] hover:text-[#2e343d]' }}">
                        <span>Gedung &amp; Ruangan</span>
                    </a>
                    <a href="{{ route('admin.map-studio') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.map-studio*') ? 'bg-[#eaf0f7] text-[#35537a] border border-[#d6e2ef] font-semibold shadow-xs' : 'text-[#5b616b] hover:bg-[#f2ede4] hover:text-[#2e343d]' }}">
                        <span>Studio &amp; Konversi Denah</span>
                    </a>
                    <a href="{{ route('admin.qr-center') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.qr-center') ? 'bg-[#eaf0f7] text-[#35537a] border border-[#d6e2ef] font-semibold shadow-xs' : 'text-[#5b616b] hover:bg-[#f2ede4] hover:text-[#2e343d]' }}">
                        <span>Cetak Barcode QR</span>
                    </a>
                    <a href="{{ route('admin.imports') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.imports*') ? 'bg-[#eaf0f7] text-[#35537a] border border-[#d6e2ef] font-semibold shadow-xs' : 'text-[#5b616b] hover:bg-[#f2ede4] hover:text-[#2e343d]' }}">
                        <span>Import Data CSV</span>
                    </a>
                    <a href="{{ route('admin.settings') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.settings*') ? 'bg-[#eaf0f7] text-[#35537a] border border-[#d6e2ef] font-semibold shadow-xs' : 'text-[#5b616b] hover:bg-[#f2ede4] hover:text-[#2e343d]' }}">
                        <span>Pengaturan Sistem</span>
                    </a>
                    <a href="{{ route('admin.version-log') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.version-log') ? 'bg-[#eaf0f7] text-[#35537a] border border-[#d6e2ef] font-semibold shadow-xs' : 'text-[#5b616b] hover:bg-[#f2ede4] hover:text-[#2e343d]' }}">
                        <span>Log Versi ({{ config('version.current') }})</span>
                    </a>
                @endif

                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-[#9a9388]">Mode Mobile</div>
                <a href="{{ route('home') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('home') ? 'bg-[#eaf0f7] text-[#35537a] border border-[#d6e2ef] font-semibold shadow-xs' : 'text-[#5b616b] hover:bg-[#f2ede4] hover:text-[#2e343d]' }}">
                    <span>Halaman Saya</span>
                </a>
                <a href="{{ route('attendance.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('attendance.*') ? 'bg-[#eaf0f7] text-[#35537a] border border-[#d6e2ef] font-semibold shadow-xs' : 'text-[#5b616b] hover:bg-[#f2ede4] hover:text-[#2e343d]' }}">
                    <span>Scan Absen</span>
                </a>
                <a href="{{ route('rooms.scan.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('rooms.scan.*') ? 'bg-[#eaf0f7] text-[#35537a] border border-[#d6e2ef] font-semibold shadow-xs' : 'text-[#5b616b] hover:bg-[#f2ede4] hover:text-[#2e343d]' }}">
                    <span>Scan Ruangan</span>
                </a>
            </nav>

            <div class="p-4 border-t border-[#ece6dc]">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full py-2 px-3 rounded-xl bg-[#f3eee5] hover:bg-[#f9e5e5] hover:text-[#9c3e49] border border-[#e6dfd2] text-xs font-semibold text-[#5b616b] transition">
                        Keluar Akun
                    </button>
                </form>
            </div>
        </aside>
    @endif

    {{-- Main Container --}}
    <div class="flex-1 flex flex-col {{ $isManager ? 'lg:pl-64' : '' }}">
        {{-- Mobile Native App Top Header --}}
        <header class="no-print sticky top-0 z-30 bg-gradient-to-r from-[#fcfaf5]/95 via-[#f6f2ea]/95 to-[#eff3f7]/95 backdrop-blur-md text-[#2d333c] border-b border-[#e5ded2] shadow-[0_2px_12px_rgba(60,52,40,0.05)] safe-top">
            <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    @if($authUser)
                        <img src="{{ $authUser->avatar_url }}" alt="{{ $authUser->name }}" class="w-9 h-9 rounded-full object-cover ring-2 ring-[#dce4ee] bg-white shadow-xs">
                        <div class="min-w-0">
                            <p class="text-sm font-bold leading-tight truncate text-[#2c323b]">{{ $authUser->name }}</p>
                            <p class="text-[11px] text-[#6d7480] truncate">{{ $authUser->role->label() }} &bull; {{ $globalSchoolName }}</p>
                        </div>
                    @endif
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @if($isManager)
                        <a href="{{ route('map.index') }}" class="lg:hidden px-2.5 py-1.5 rounded-lg bg-white/90 hover:bg-white border border-[#dfd8cc] text-[#465568] text-xs font-semibold shadow-2xs">
                            Map
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-white/90 hover:bg-[#f9e5e5] hover:text-[#9c3e49] border border-[#dfd8cc] hover:border-[#ebcaca] text-[#555b65] text-xs font-semibold transition">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </header>

        {{-- Page Content --}}
        <main class="flex-1 w-full max-w-5xl mx-auto px-4 pt-4 pb-36 lg:pb-12">
            @if(session('success'))
                <div class="mb-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm font-medium shadow-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm shadow-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

{{-- Floating Active Room Timer & Continuous GPS Validator --}}
@if($authUser)
    <div
        x-data="globalRoomTracker({
            initialActivity: @js($globalActiveActivity ? [
                'id' => $globalActiveActivity->id,
                'room_name' => $globalActiveActivity->room?->name,
                'room_code' => $globalActiveActivity->room?->code,
                'building_name' => $globalActiveActivity->room?->building?->name,
                'entered_at_iso' => $globalActiveActivity->entered_at?->toIso8601String(),
                'gps_status' => $globalActiveActivity->last_gps_status?->value ?? 'unknown',
                'gps_label' => $globalActiveActivity->last_gps_status?->label() ?? 'Menunggu GPS',
                'distance_meters' => $globalActiveActivity->last_distance_meters,
                'last_gps_at' => $globalActiveActivity->last_gps_at?->format('H:i:s'),
                'last_gps_at_iso' => $globalActiveActivity->last_gps_at?->toIso8601String(),
                'wifi_verified' => (bool) $globalActiveActivity->wifi_verified,
            ] : null),
            heartbeatUrl: '{{ route('rooms.heartbeat') }}',
            pushSubscribeUrl: '{{ route('push.subscribe') }}',
            vapidPublicKey: @js($globalVapidPublicKey),
            csrfToken: '{{ csrf_token() }}'
        })"
        x-show="activity !== null"
        x-cloak
        class="no-print fixed left-3 right-3 bottom-20 lg:bottom-5 lg:left-auto lg:right-6 lg:w-[26rem] z-40"
    >
        <div class="rounded-2xl bg-[#2f3c48]/95 backdrop-blur text-[#f7f4ee] shadow-xl border border-[#495a69] p-3.5 space-y-2.5">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full animate-pulse shrink-0"
                              :class="{
                                  'bg-[#7ec8a7]': gpsStatus === 'valid',
                                  'bg-[#e8b86d]': gpsStatus === 'weak_signal' || gpsStatus === 'unknown',
                                  'bg-[#df7b84]': gpsStatus === 'out_of_range'
                              }"></span>
                        <p class="text-xs font-bold text-[#a6dec3] uppercase tracking-wide truncate" x-text="activity ? (activity.room_name + ' (' + activity.room_code + ')') : ''"></p>
                    </div>
                    <p class="text-[11px] text-[#cfd7df] truncate mt-0.5"
                       x-text="gpsLabel + (distanceMeters !== null ? ' • ' + Math.round(distanceMeters) + 'm' : '') + (lastGpsAt ? ' • ' + lastGpsAt : '')"></p>
                </div>
                <div class="text-right shrink-0 flex items-center gap-2.5">
                    <div>
                        <p class="text-[10px] text-[#aeb9c4] uppercase">Durasi</p>
                        <p class="font-mono text-base font-bold text-white" x-text="elapsedFormatted">00:00:00</p>
                    </div>
                    <a href="{{ route('rooms.scan.index') }}" class="px-3 py-2 rounded-xl bg-[#c86a73] hover:bg-[#b85a63] text-xs font-bold text-white shadow">
                        Keluar
                    </a>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-1.5 pt-2 border-t border-[#425260] text-[10px]">
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button"
                            @click="refreshGpsNow()"
                            :disabled="refreshingGps"
                            class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 font-bold text-[#e5ecf3] disabled:opacity-60 transition">
                        <span x-text="refreshingGps ? 'Memperbarui...' : 'Segarkan GPS'"></span>
                    </button>

                    <template x-if="wakeLockSupported">
                        <button type="button"
                                @click="toggleWakeLock()"
                                class="px-2.5 py-1 rounded-lg font-bold transition"
                                :class="wakeLockActive ? 'bg-[#4f8b73] text-white' : (wakeLockEnabled ? 'bg-[#3f6f5c]/70 text-[#e7f5ee]' : 'bg-white/10 hover:bg-white/20 text-[#cfd7df]')">
                            <span x-text="wakeLockActive ? 'Layar ON' : (wakeLockEnabled ? 'Jaga Layar: ON' : 'Jaga Layar: OFF')"></span>
                        </button>
                    </template>

                    <template x-if="pushSupported && vapidPublicKey && pushPermission !== 'granted'">
                        <button type="button"
                                @click="enablePushNotifications()"
                                class="px-2.5 py-1 rounded-lg bg-[#52739a] hover:bg-[#446285] font-bold text-white transition">
                            Aktifkan Pengingat
                        </button>
                    </template>
                </div>

                <div class="flex items-center gap-1.5 text-[#aeb9c4]">
                    <span x-show="wifiVerified" x-cloak class="px-2 py-0.5 rounded-full bg-[#3f6f5c] text-[#d9f3e6] font-bold">Wi-Fi Sekolah</span>
                    <span x-show="pushPermission === 'granted'" x-cloak class="text-[#a6dec3] font-semibold">Pengingat Aktif</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Mobile Bottom Navigation Bar (Native App Feel) --}}
    <nav class="no-print lg:hidden fixed bottom-0 inset-x-0 z-30 bg-[#fdfbf7]/95 backdrop-blur-md border-t border-[#e6dfd2] safe-bottom shadow-[0_-6px_22px_rgba(45,40,34,0.06)]">
        @if($isManager && ! $authUser->isAdmin())
            <div class="grid {{ $authUser->isStafKepegawaian() ? 'grid-cols-5' : 'grid-cols-4' }} max-w-lg mx-auto text-[11px] font-medium">
                <a href="{{ route('reports.index') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('petugas.monitoring', 'reports.*') ? 'text-[#456791] font-bold' : 'text-[#868179]' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-6m4 6V7m4 10v-4M5 21h14"/></svg>
                    <span>Laporan</span>
                </a>
                <a href="{{ route('map.index') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('map.*') ? 'text-[#456791] font-bold' : 'text-[#868179]' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                    <span>Map</span>
                </a>
                <a href="{{ route('assignments.index') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('assignments.*') ? 'text-[#456791] font-bold' : 'text-[#868179]' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>{{ $authUser->isStafKepegawaian() ? 'Kerja' : 'Jadwal' }}</span>
                </a>
                @if($authUser->isStafKepegawaian())
                    <a href="{{ route('admin.users') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('admin.users*') ? 'text-[#456791] font-bold' : 'text-[#868179]' }}">
                        <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Pegawai</span>
                    </a>
                @endif
                <a href="{{ route('home') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('home') ? 'text-[#456791] font-bold' : 'text-[#868179]' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span>Profil</span>
                </a>
            </div>
        @else
            <div class="grid {{ $authUser->isAdmin() ? 'grid-cols-5' : 'grid-cols-4' }} max-w-lg mx-auto text-[11px] font-medium">
                <a href="{{ route('home') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('home') ? 'text-[#456791] font-bold' : 'text-[#868179]' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span>{{ $authUser->isStaff() ? 'Staff' : 'Guru' }}</span>
                </a>
                <a href="{{ route('attendance.index') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('attendance.*') ? 'text-[#456791] font-bold' : 'text-[#868179]' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    <span>Absen</span>
                </a>
                <a href="{{ route('rooms.scan.index') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('rooms.scan.*') ? 'text-[#456791] font-bold' : 'text-[#868179]' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span>Ruangan</span>
                </a>
                <a href="{{ route('leave.index') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('leave.*') ? 'text-[#456791] font-bold' : 'text-[#868179]' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                    <span>Lapor</span>
                </a>
                @if($authUser->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('admin.*', 'map.*', 'reports.*', 'assignments.*') ? 'text-[#456791] font-bold' : 'text-[#868179]' }}">
                        <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        <span>Admin</span>
                    </a>
                @endif
            </div>
        @endif
    </nav>
@endif

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('globalRoomTracker', ({ initialActivity, heartbeatUrl, pushSubscribeUrl, vapidPublicKey, csrfToken }) => ({
        activity: initialActivity,
        gpsStatus: initialActivity?.gps_status || 'unknown',
        gpsLabel: initialActivity?.gps_label || 'Menunggu GPS',
        distanceMeters: initialActivity?.distance_meters ?? null,
        lastGpsAt: initialActivity?.last_gps_at || null,
        wifiVerified: Boolean(initialActivity?.wifi_verified),
        elapsedFormatted: '00:00:00',
        timerHandle: null,
        heartbeatHandle: null,
        watchId: null,
        lastSentAt: 0,
        lastCoords: null,
        refreshingGps: false,
        wakeLockSupported: 'wakeLock' in navigator,
        wakeLockEnabled: (() => {
            try { return localStorage.getItem('room_wake_lock') !== 'false'; } catch (_) { return true; }
        })(),
        wakeLockActive: false,
        wakeLockSentinel: null,
        pushSupported: ('serviceWorker' in navigator) && ('PushManager' in window) && ('Notification' in window),
        pushPermission: ('Notification' in window) ? Notification.permission : 'denied',

        init() {
            this.startTrackingIfActive();
            this.bindLifecycleListeners();
            if (this.pushSupported && this.pushPermission === 'granted' && vapidPublicKey) {
                this.syncPushSubscription();
            }

            window.addEventListener('room-activity-updated', (e) => {
                this.activity = e.detail;
                if (this.activity) {
                    this.gpsStatus = this.activity.gps_status || 'unknown';
                    this.gpsLabel = this.activity.gps_label || 'Menunggu GPS';
                    this.distanceMeters = this.activity.distance_meters ?? null;
                    this.lastGpsAt = this.activity.last_gps_at || null;
                    this.wifiVerified = Boolean(this.activity.wifi_verified);
                }
                this.stopTracking();
                this.startTrackingIfActive();
            });
        },

        bindLifecycleListeners() {
            document.addEventListener('visibilitychange', () => {
                if (!this.activity) return;
                if (document.visibilityState === 'visible') {
                    this.refreshGpsNow();
                    this.restartWatcher();
                    if (this.wakeLockEnabled && !this.wakeLockSentinel) {
                        this.acquireWakeLock();
                    }
                } else {
                    this.sendBeaconLastKnown();
                }
            });

            document.addEventListener('pointerdown', () => {
                if (this.activity && this.wakeLockSupported && this.wakeLockEnabled && !this.wakeLockSentinel) {
                    this.acquireWakeLock();
                }
            }, { passive: true });

            window.addEventListener('focus', () => {
                if (this.activity && Date.now() - this.lastSentAt >= 5000) {
                    this.refreshGpsNow();
                }
            });

            window.addEventListener('pagehide', () => {
                if (this.activity) {
                    this.sendBeaconLastKnown();
                }
            });
        },

        startTrackingIfActive() {
            if (!this.activity) return;
            this.updateClock();
            this.timerHandle = setInterval(() => this.updateClock(), 1000);

            if ('geolocation' in navigator) {
                this.restartWatcher();

                const pingAgeMs = this.activity.last_gps_at_iso
                    ? Math.max(0, Date.now() - new Date(this.activity.last_gps_at_iso).getTime())
                    : Infinity;
                if (pingAgeMs > 10000) {
                    this.refreshGpsNow();
                }

                this.heartbeatHandle = setInterval(() => this.refreshGpsNow(), 15000);
            }

            if (this.wakeLockSupported && this.wakeLockEnabled) {
                this.acquireWakeLock();
            }
        },

        restartWatcher() {
            if (!('geolocation' in navigator)) return;
            if (this.watchId !== null) {
                navigator.geolocation.clearWatch(this.watchId);
                this.watchId = null;
            }
            this.watchId = navigator.geolocation.watchPosition(
                (pos) => {
                    this.lastCoords = {
                        latitude: pos.coords.latitude,
                        longitude: pos.coords.longitude,
                        accuracy: pos.coords.accuracy,
                    };
                    const now = Date.now();
                    if (now - this.lastSentAt >= 10000) {
                        this.lastSentAt = now;
                        this.sendHeartbeat(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy);
                    }
                },
                () => {},
                { enableHighAccuracy: true, maximumAge: 0, timeout: 10000 }
            );
        },

        async refreshGpsNow() {
            if (!this.activity || this.refreshingGps) return;
            this.refreshingGps = true;
            try {
                const gps = await window.getCurrentGps(6000, 18);
                if (gps.latitude !== null && gps.longitude !== null) {
                    this.lastCoords = {
                        latitude: gps.latitude,
                        longitude: gps.longitude,
                        accuracy: gps.accuracy,
                    };
                    this.lastSentAt = Date.now();
                    await this.sendHeartbeat(gps.latitude, gps.longitude, gps.accuracy);
                }
            } finally {
                this.refreshingGps = false;
            }
        },

        sendBeaconLastKnown() {
            if (!this.activity || !this.lastCoords || !navigator.sendBeacon) return;
            try {
                const form = new FormData();
                form.append('_token', csrfToken);
                form.append('latitude', String(this.lastCoords.latitude));
                form.append('longitude', String(this.lastCoords.longitude));
                if (this.lastCoords.accuracy !== null && this.lastCoords.accuracy !== undefined) {
                    form.append('accuracy', String(this.lastCoords.accuracy));
                }
                navigator.sendBeacon(heartbeatUrl, form);
            } catch (_) {}
        },

        async toggleWakeLock() {
            if (!this.wakeLockSupported) return;
            if (this.wakeLockEnabled) {
                this.wakeLockEnabled = false;
                try { localStorage.setItem('room_wake_lock', 'false'); } catch (_) {}
                await this.releaseWakeLock();
            } else {
                this.wakeLockEnabled = true;
                try { localStorage.setItem('room_wake_lock', 'true'); } catch (_) {}
                await this.acquireWakeLock();
            }
        },

        async acquireWakeLock() {
            if (!this.wakeLockSupported) return;
            try {
                this.wakeLockSentinel = await navigator.wakeLock.request('screen');
                this.wakeLockActive = true;
                this.wakeLockSentinel.addEventListener('release', () => {
                    this.wakeLockSentinel = null;
                    if (document.visibilityState === 'visible') {
                        this.wakeLockActive = false;
                    }
                });
            } catch (_) {
                this.wakeLockActive = false;
            }
        },

        async releaseWakeLock() {
            try {
                await this.wakeLockSentinel?.release();
            } catch (_) {}
            this.wakeLockSentinel = null;
            this.wakeLockActive = false;
        },

        async enablePushNotifications() {
            if (!this.pushSupported || !vapidPublicKey) return;
            try {
                const perm = await Notification.requestPermission();
                this.pushPermission = perm;
                if (perm === 'granted') {
                    await this.syncPushSubscription();
                }
            } catch (_) {}
        },

        async syncPushSubscription() {
            try {
                const reg = await navigator.serviceWorker.ready;
                let sub = await reg.pushManager.getSubscription();
                if (!sub) {
                    sub = await reg.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: this.urlBase64ToUint8Array(vapidPublicKey),
                    });
                }
                const json = sub.toJSON();
                if (!json?.endpoint || !json?.keys?.p256dh || !json?.keys?.auth) return;

                await fetch(pushSubscribeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        endpoint: json.endpoint,
                        keys: json.keys,
                        content_encoding: 'aes128gcm',
                    }),
                });
            } catch (_) {}
        },

        urlBase64ToUint8Array(base64String) {
            const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
            const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
            const rawData = atob(base64);
            const outputArray = new Uint8Array(rawData.length);
            for (let i = 0; i < rawData.length; ++i) {
                outputArray[i] = rawData.charCodeAt(i);
            }
            return outputArray;
        },

        stopTracking() {
            if (this.timerHandle) clearInterval(this.timerHandle);
            if (this.heartbeatHandle) clearInterval(this.heartbeatHandle);
            if (this.watchId !== null && 'geolocation' in navigator) {
                navigator.geolocation.clearWatch(this.watchId);
            }
            this.releaseWakeLock();
            this.timerHandle = null;
            this.heartbeatHandle = null;
            this.watchId = null;
        },

        updateClock() {
            if (!this.activity?.entered_at_iso) return;
            const started = new Date(this.activity.entered_at_iso).getTime();
            const diff = Math.max(0, Math.floor((Date.now() - started) / 1000));
            const h = String(Math.floor(diff / 3600)).padStart(2, '0');
            const m = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
            const s = String(diff % 60).padStart(2, '0');
            this.elapsedFormatted = `${h}:${m}:${s}`;
        },

        async sendHeartbeat(lat, lng, accuracy) {
            try {
                const res = await fetch(heartbeatUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ latitude: lat, longitude: lng, accuracy }),
                });
                const data = await res.json();
                if (data.success && data.active) {
                    this.gpsStatus = data.gps_status;
                    this.gpsLabel = data.gps_label;
                    this.distanceMeters = data.distance_meters;
                    this.lastGpsAt = data.last_gps_at || this.lastGpsAt;
                    this.wifiVerified = Boolean(data.wifi_verified);
                } else if (data.active === false) {
                    this.activity = null;
                    this.stopTracking();
                }
            } catch (_) {}
        },
    }));
});
</script>
@stack('scripts')
</body>
</html>

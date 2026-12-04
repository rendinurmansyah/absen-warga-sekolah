<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1d4ed8">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="AbsenSekolah">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <link rel="icon" type="image/png" href="/icons/icon-192.png">
    <title>@yield('title', $globalSchoolName ?? 'Absensi Warga Sekolah')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-800 antialiased min-h-screen">
@php
    $authUser = auth()->user();
    $isManager = $authUser && ($authUser->isAdmin() || $authUser->isPetugas());
@endphp

<div class="min-h-screen flex flex-col lg:flex-row">
    {{-- Desktop Sidebar untuk Admin & Petugas --}}
    @if($isManager)
        <aside class="no-print hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 bg-slate-900 text-slate-100">
            <div class="px-5 py-5 border-b border-slate-800 flex items-center gap-3">
                <img src="/icons/icon-192.png" alt="Logo" class="w-9 h-9 rounded-xl shadow">
                <div class="min-w-0">
                    <p class="text-sm font-bold truncate">{{ $globalSchoolName }}</p>
                    <p class="text-[11px] text-slate-400">{{ $authUser->role->label() }}</p>
                </div>
            </div>

            <nav class="flex-1 px-3 py-4 space-y-1 text-sm overflow-y-auto">
                @if($authUser->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->routeIs('admin.dashboard') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>Dashboard Admin</span>
                    </a>
                @endif

                <a href="{{ route('map.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->routeIs('map.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                    <span>Simulasi Map Sekolah</span>
                </a>

                <a href="{{ route('reports.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->routeIs('reports.*', 'petugas.monitoring') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                    <span>Laporan &amp; Chart</span>
                </a>

                <a href="{{ route('assignments.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->routeIs('assignments.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                    <span>Jadwal &amp; Ruang Kerja</span>
                </a>

                @if($authUser->isAdmin())
                    <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Master &amp; Sistem</div>
                    <a href="{{ route('admin.users') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->routeIs('admin.users*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>Data Guru &amp; Staff</span>
                    </a>
                    <a href="{{ route('admin.rooms') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->routeIs('admin.rooms*', 'admin.buildings*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>Gedung &amp; Ruangan</span>
                    </a>
                    <a href="{{ route('admin.qr-center') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->routeIs('admin.qr-center') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>Cetak Barcode QR</span>
                    </a>
                    <a href="{{ route('admin.imports') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->routeIs('admin.imports*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>Import Data CSV</span>
                    </a>
                    <a href="{{ route('admin.settings') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->routeIs('admin.settings*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>Pengaturan Sistem</span>
                    </a>
                @endif

                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Mode Mobile</div>
                <a href="{{ route('home') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->routeIs('home') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                    <span>Halaman Saya</span>
                </a>
                <a href="{{ route('attendance.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->routeIs('attendance.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                    <span>Scan Absen</span>
                </a>
                <a href="{{ route('rooms.scan.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->routeIs('rooms.scan.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                    <span>Scan Ruangan</span>
                </a>
            </nav>

            <div class="p-4 border-t border-slate-800">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full py-2 px-3 rounded-xl bg-slate-800 hover:bg-rose-600 text-xs font-semibold text-slate-200 transition">
                        Keluar Akun
                    </button>
                </form>
            </div>
        </aside>
    @endif

    {{-- Main Container --}}
    <div class="flex-1 flex flex-col {{ $isManager ? 'lg:pl-64' : '' }}">
        {{-- Mobile Native App Top Header --}}
        <header class="no-print sticky top-0 z-30 bg-gradient-to-r from-blue-700 to-indigo-700 text-white shadow-md safe-top">
            <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    @if($authUser)
                        <img src="{{ $authUser->avatar_url }}" alt="{{ $authUser->name }}" class="w-9 h-9 rounded-full object-cover ring-2 ring-white/40 bg-white">
                        <div class="min-w-0">
                            <p class="text-sm font-bold leading-tight truncate">{{ $authUser->name }}</p>
                            <p class="text-[11px] text-blue-100 truncate">{{ $authUser->role->label() }} &bull; {{ $globalSchoolName }}</p>
                        </div>
                    @endif
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @if($isManager)
                        <a href="{{ route('map.index') }}" class="lg:hidden px-2.5 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-xs font-semibold">
                            Map
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-white/15 hover:bg-rose-500 text-xs font-semibold transition">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </header>

        {{-- PWA Install Prompt Banner (Android & iPhone) --}}
        <div x-data="pwaInstallBanner()" x-show="visible" x-cloak class="no-print bg-indigo-950 text-white px-4 py-2.5 text-xs">
            <div class="max-w-5xl mx-auto flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="inline-flex w-7 h-7 rounded-lg bg-blue-600 items-center justify-center font-bold shrink-0">+</span>
                    <p x-show="!isIos" class="truncate">Install aplikasi ke layar utama HP untuk akses cepat seperti native app.</p>
                    <p x-show="isIos" class="leading-snug">Pengguna iPhone: ketuk ikon <strong>Share</strong> lalu pilih <strong>Add to Home Screen</strong>.</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button x-show="!isIos" @click="install()" class="px-3 py-1.5 rounded-lg bg-blue-500 hover:bg-blue-400 font-semibold">Install</button>
                    <button @click="dismiss()" class="px-2 py-1 text-slate-300 hover:text-white">&times;</button>
                </div>
            </div>
        </div>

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
            ] : null),
            heartbeatUrl: '{{ route('rooms.heartbeat') }}',
            csrfToken: '{{ csrf_token() }}'
        })"
        x-show="activity !== null"
        x-cloak
        class="no-print fixed left-3 right-3 bottom-20 lg:bottom-5 lg:left-auto lg:right-6 lg:w-96 z-40"
    >
        <div class="rounded-2xl bg-slate-900/95 backdrop-blur text-white shadow-2xl border border-slate-700 p-3.5 flex items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full animate-pulse shrink-0"
                          :class="{
                              'bg-emerald-400': gpsStatus === 'valid',
                              'bg-amber-400': gpsStatus === 'weak_signal' || gpsStatus === 'unknown',
                              'bg-rose-500': gpsStatus === 'out_of_range'
                          }"></span>
                    <p class="text-xs font-bold text-emerald-300 uppercase tracking-wide truncate" x-text="activity ? (activity.room_name + ' (' + activity.room_code + ')') : ''"></p>
                </div>
                <p class="text-[11px] text-slate-300 truncate mt-0.5" x-text="gpsLabel + (distanceMeters !== null ? ' • ' + Math.round(distanceMeters) + 'm' : '')"></p>
            </div>
            <div class="text-right shrink-0 flex items-center gap-2.5">
                <div>
                    <p class="text-[10px] text-slate-400 uppercase">Durasi</p>
                    <p class="font-mono text-base font-bold text-white" x-text="elapsedFormatted">00:00:00</p>
                </div>
                <a href="{{ route('rooms.scan.index') }}" class="px-3 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-xs font-bold text-white shadow">
                    Keluar
                </a>
            </div>
        </div>
    </div>

    {{-- Mobile Bottom Navigation Bar (Native App Feel) --}}
    <nav class="no-print lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur border-t border-slate-200 safe-bottom shadow-[0_-4px_20px_rgba(15,23,42,0.08)]">
        @if($authUser->isPetugas())
            <div class="grid grid-cols-4 max-w-lg mx-auto text-[11px] font-medium">
                <a href="{{ route('petugas.monitoring') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('petugas.monitoring', 'reports.*') ? 'text-blue-600 font-bold' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-6m4 6V7m4 10v-4M5 21h14"/></svg>
                    <span>Monitoring</span>
                </a>
                <a href="{{ route('map.index') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('map.*') ? 'text-blue-600 font-bold' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                    <span>Map</span>
                </a>
                <a href="{{ route('assignments.index') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('assignments.*') ? 'text-blue-600 font-bold' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>Jadwal</span>
                </a>
                <a href="{{ route('home') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('home') ? 'text-blue-600 font-bold' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span>Profil</span>
                </a>
            </div>
        @else
            <div class="grid {{ $authUser->isAdmin() ? 'grid-cols-5' : 'grid-cols-4' }} max-w-lg mx-auto text-[11px] font-medium">
                <a href="{{ route('home') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('home') ? 'text-blue-600 font-bold' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span>{{ $authUser->isStaff() ? 'Staff' : 'Guru' }}</span>
                </a>
                <a href="{{ route('attendance.index') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('attendance.*') ? 'text-blue-600 font-bold' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    <span>Absen</span>
                </a>
                <a href="{{ route('rooms.scan.index') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('rooms.scan.*') ? 'text-blue-600 font-bold' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span>Ruangan</span>
                </a>
                <a href="{{ route('leave.index') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('leave.*') ? 'text-blue-600 font-bold' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                    <span>Lapor</span>
                </a>
                @if($authUser->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="flex flex-col items-center py-2.5 {{ request()->routeIs('admin.*', 'map.*', 'reports.*', 'assignments.*') ? 'text-blue-600 font-bold' : 'text-slate-500' }}">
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
    Alpine.data('pwaInstallBanner', () => ({
        visible: false,
        isIos: false,
        deferredPrompt: null,
        init() {
            if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) {
                return;
            }
            if (localStorage.getItem('pwa_banner_dismissed') === '1') {
                return;
            }
            const ua = window.navigator.userAgent.toLowerCase();
            this.isIos = /iphone|ipad|ipod/.test(ua);
            if (this.isIos) {
                this.visible = true;
            }
            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                this.deferredPrompt = e;
                this.isIos = false;
                this.visible = true;
            });
        },
        async install() {
            if (!this.deferredPrompt) return;
            this.deferredPrompt.prompt();
            await this.deferredPrompt.userChoice;
            this.deferredPrompt = null;
            this.visible = false;
        },
        dismiss() {
            this.visible = false;
            localStorage.setItem('pwa_banner_dismissed', '1');
        },
    }));

    Alpine.data('globalRoomTracker', ({ initialActivity, heartbeatUrl, csrfToken }) => ({
        activity: initialActivity,
        gpsStatus: initialActivity?.gps_status || 'unknown',
        gpsLabel: initialActivity?.gps_label || 'Menunggu GPS',
        distanceMeters: initialActivity?.distance_meters ?? null,
        elapsedFormatted: '00:00:00',
        timerHandle: null,
        heartbeatHandle: null,
        watchId: null,
        lastSentAt: 0,

        init() {
            this.startTrackingIfActive();
            window.addEventListener('room-activity-updated', (e) => {
                this.activity = e.detail;
                if (this.activity) {
                    this.gpsStatus = this.activity.gps_status || 'unknown';
                    this.gpsLabel = this.activity.gps_label || 'Menunggu GPS';
                    this.distanceMeters = this.activity.distance_meters ?? null;
                }
                this.stopTracking();
                this.startTrackingIfActive();
            });
        },

        startTrackingIfActive() {
            if (!this.activity) return;
            this.updateClock();
            this.timerHandle = setInterval(() => this.updateClock(), 1000);

            if ('geolocation' in navigator) {
                this.watchId = navigator.geolocation.watchPosition(
                    (pos) => {
                        const now = Date.now();
                        if (now - this.lastSentAt >= 10000) {
                            this.lastSentAt = now;
                            this.sendHeartbeat(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy);
                        }
                    },
                    () => {},
                    { enableHighAccuracy: true, maximumAge: 5000, timeout: 10000 }
                );

                this.heartbeatHandle = setInterval(async () => {
                    const gps = await window.getCurrentGps(6000);
                    if (gps.latitude !== null && gps.longitude !== null) {
                        this.sendHeartbeat(gps.latitude, gps.longitude, gps.accuracy);
                    }
                }, 15000);
            }
        },

        stopTracking() {
            if (this.timerHandle) clearInterval(this.timerHandle);
            if (this.heartbeatHandle) clearInterval(this.heartbeatHandle);
            if (this.watchId !== null && 'geolocation' in navigator) {
                navigator.geolocation.clearWatch(this.watchId);
            }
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

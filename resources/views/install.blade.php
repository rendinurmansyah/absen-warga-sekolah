<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1d4ed8">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ \App\Models\Setting::appShortName() }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="{{ $globalAppIconUrl }}">
    <link rel="icon" type="image/png" href="{{ $globalAppIconUrl }}">
    <title>Install Aplikasi &mdash; {{ $globalAppName }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex flex-col items-center justify-center p-4 safe-top safe-bottom">
<div class="w-full max-w-md space-y-5" x-data="pwaDedicatedInstaller()">
    <div class="text-center space-y-2.5">
        <img src="{{ $globalAppIconUrl }}" alt="Ikon {{ $globalAppName }}" class="w-20 h-20 rounded-3xl object-cover bg-white/10 mx-auto shadow-2xl ring-4 ring-blue-500/30">
        <span class="inline-block px-3 py-0.5 rounded-full text-[11px] font-bold bg-blue-500/15 text-blue-300 border border-blue-500/30">
            Mobile App Shortcut (PWA)
        </span>
        <h1 class="text-2xl font-extrabold tracking-tight text-white">{{ $globalAppName }}</h1>
        @if($globalAppName !== $schoolName)
            <p class="text-xs font-semibold text-blue-300">{{ $schoolName }}</p>
        @endif
        <p class="text-xs text-slate-400">
            Pasang pintasan aplikasi ke layar utama HP Android atau iPhone agar tampil penuh seperti aplikasi native.
        </p>
    </div>

    <div class="rounded-3xl bg-slate-900 border border-slate-800 shadow-2xl p-5 space-y-4">
        {{-- Status Sudah Terpasang --}}
        <template x-if="isStandalone">
            <div class="rounded-2xl bg-emerald-500/15 border border-emerald-500/30 p-4 text-center space-y-2">
                <p class="text-sm font-extrabold text-emerald-300">Aplikasi Sudah Terpasang!</p>
                <p class="text-xs text-slate-300">Anda saat ini membuka aplikasi langsung dari mode layar penuh / Home Screen.</p>
                <a href="{{ auth()->check() ? route('home') : route('login') }}" class="inline-block mt-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-xs font-bold text-white">
                    Buka Aplikasi Sekarang
                </a>
            </div>
        </template>

        {{-- Belum Terpasang --}}
        <template x-if="!isStandalone">
            <div class="space-y-4">
                {{-- Tombol Install Otomatis (Android Chrome / Edge / Desktop Chrome) --}}
                <div x-show="!isIos" class="space-y-3">
                    <button type="button"
                            @click="triggerInstall()"
                            x-show="canPrompt"
                            class="w-full py-3.5 px-4 rounded-2xl bg-blue-600 hover:bg-blue-500 text-sm font-extrabold text-white shadow-lg transition">
                        Install &amp; Tambahkan ke Layar Utama
                    </button>

                    <div x-show="!canPrompt" class="rounded-2xl bg-slate-950 border border-slate-800 p-4 space-y-2">
                        <p class="text-xs font-bold text-blue-300">Cara Install di Google Chrome (Android):</p>
                        <ol class="text-xs text-slate-300 list-decimal list-inside space-y-1.5 leading-relaxed">
                            <li>Buka halaman ini menggunakan <strong>Google Chrome</strong> (pastikan koneksi HTTPS).</li>
                            <li>Ketuk ikon menu <strong>titik tiga (⋮)</strong> di pojok kanan atas browser.</li>
                            <li>Pilih <strong>Tambahkan ke layar utama</strong> / <strong>Install App</strong>.</li>
                            <li>Konfirmasi dengan menekan <strong>Install</strong>, lalu buka dari ikon di layar utama HP.</li>
                        </ol>
                    </div>
                </div>

                {{-- Panduan Khusus iPhone / iPad (iOS) --}}
                <div x-show="isIos" class="rounded-2xl bg-slate-950 border border-slate-800 p-4 space-y-2">
                    <p class="text-xs font-bold text-indigo-300">Cara Pasang Shortcut di iPhone / iPad (iOS):</p>
                    <ol class="text-xs text-slate-300 list-decimal list-inside space-y-1.5 leading-relaxed">
                        <li>Buka halaman ini melalui browser <strong>Safari</strong> atau <strong>Google Chrome</strong> di iPhone.</li>
                        <li>Ketuk tombol <strong>Share</strong> (ikon kotak dengan panah ke atas).</li>
                        <li>Gulir ke bawah lalu pilih <strong>Add to Home Screen</strong> (Tambah ke Layar Utama).</li>
                        <li>Ketuk <strong>Add</strong> di pojok kanan atas untuk menyimpan pintasan aplikasi.</li>
                    </ol>
                </div>

                <template x-if="statusText">
                    <p class="text-xs text-center text-emerald-300 font-semibold" x-text="statusText"></p>
                </template>
            </div>
        </template>

        <div class="pt-3 border-t border-slate-800 flex items-center justify-between text-xs">
            <a href="{{ auth()->check() ? route('home') : route('login') }}" class="text-blue-400 hover:text-blue-300 font-semibold">
                &larr; {{ auth()->check() ? 'Kembali ke Aplikasi' : 'Masuk ke Login QR' }}
            </a>
            <span class="text-slate-500 font-mono">/install</span>
        </div>
    </div>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('pwaDedicatedInstaller', () => ({
        isStandalone: false,
        isIos: false,
        canPrompt: false,
        deferredPrompt: null,
        statusText: '',

        init() {
            this.isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
            const ua = window.navigator.userAgent.toLowerCase();
            this.isIos = /iphone|ipad|ipod/.test(ua);

            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                this.deferredPrompt = e;
                this.canPrompt = true;
            });

            window.addEventListener('appinstalled', () => {
                this.isStandalone = true;
                this.canPrompt = false;
                this.statusText = 'Aplikasi berhasil dipasang ke layar utama!';
            });
        },

        async triggerInstall() {
            if (!this.deferredPrompt) return;
            this.deferredPrompt.prompt();
            const choice = await this.deferredPrompt.userChoice;
            if (choice.outcome === 'accepted') {
                this.statusText = 'Proses instalasi dimulai...';
            }
            this.deferredPrompt = null;
            this.canPrompt = false;
        },
    }));
});
</script>
</body>
</html>

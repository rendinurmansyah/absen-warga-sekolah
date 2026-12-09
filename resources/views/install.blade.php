<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f6f3ed">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ \App\Models\Setting::appShortName() }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="{{ $globalAppIconUrl }}">
    <link rel="icon" type="image/png" href="{{ $globalAppIconUrl }}">
    <title>Install Aplikasi &mdash; {{ $globalAppName }}</title>
    <style>[x-cloak] { display: none !important; }</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-[#f6f3ed] via-[#f0ece3] to-[#eae5db] text-[#333942] flex flex-col items-center justify-center p-4 safe-top safe-bottom">
<div class="w-full max-w-md space-y-5" x-data="pwaDedicatedInstaller()">
    <div class="text-center space-y-2.5">
        <img src="{{ $globalAppIconUrl }}" alt="Ikon {{ $globalAppName }}" class="w-20 h-20 rounded-3xl object-cover bg-white mx-auto shadow-md ring-4 ring-[#dce4ee] border border-[#e4ddd1] p-1">
        <span class="inline-block px-3 py-0.5 rounded-full text-[11px] font-bold bg-[#eaf0f7] text-[#3c5e88] border border-[#d4e0ed]">
            Mobile App Shortcut (PWA)
        </span>
        <h1 class="text-2xl font-extrabold tracking-tight text-[#2b313a]">{{ $globalAppName }}</h1>
        @if($globalAppName !== $schoolName)
            <p class="text-xs font-semibold text-[#52739a]">{{ $schoolName }}</p>
        @endif
        <p class="text-xs text-[#6f6b64]">
            Pasang pintasan aplikasi ke layar utama HP Android atau iPhone agar tampil penuh seperti aplikasi native.
        </p>
    </div>

    <div class="rounded-3xl bg-white/95 border border-[#e4ddd1] shadow-[0_14px_40px_-14px_rgba(48,42,34,0.12)] p-5 space-y-4">
        {{-- Status Sudah Terpasang --}}
        <template x-if="isStandalone">
            <div class="rounded-2xl bg-[#eef6f1] border border-[#cce2d4] p-4 text-center space-y-2">
                <p class="text-sm font-extrabold text-[#396b56]">Aplikasi Sudah Terpasang!</p>
                <p class="text-xs text-[#547566]">Anda saat ini membuka aplikasi langsung dari mode layar penuh / Home Screen.</p>
                <a href="{{ auth()->check() ? route('home') : route('login') }}" class="inline-block mt-2 px-5 py-2.5 rounded-xl bg-[#558470] hover:bg-[#47715f] text-xs font-bold text-white transition">
                    Buka Aplikasi Sekarang
                </a>
            </div>
        </template>

        {{-- Belum Terpasang --}}
        <template x-if="!isStandalone">
            <div class="space-y-4">
                {{-- Tombol Install Otomatis (Android Chrome / Edge / Desktop Chrome) --}}
                <div x-show="!isIos" x-cloak class="space-y-3">
                    <button type="button"
                            @click="triggerInstall()"
                            x-show="canPrompt"
                            x-cloak
                            class="w-full py-3.5 px-4 rounded-2xl bg-[#52739a] hover:bg-[#446285] text-sm font-extrabold text-white shadow-md transition">
                        Install &amp; Tambahkan ke Layar Utama
                    </button>

                    <div x-show="!canPrompt" x-cloak class="rounded-2xl bg-[#faf7f2] border border-[#e6dfd2] p-4 space-y-2">
                        <p class="text-xs font-bold text-[#35537a]">Cara Install di Google Chrome (Android):</p>
                        <ol class="text-xs text-[#5a5f68] list-decimal list-inside space-y-1.5 leading-relaxed">
                            <li>Buka halaman ini menggunakan <strong>Google Chrome</strong> (pastikan koneksi HTTPS).</li>
                            <li>Ketuk ikon menu <strong>titik tiga (⋮)</strong> di pojok kanan atas browser.</li>
                            <li>Pilih <strong>Tambahkan ke layar utama</strong> / <strong>Install App</strong>.</li>
                            <li>Konfirmasi dengan menekan <strong>Install</strong>, lalu buka dari ikon di layar utama HP.</li>
                        </ol>
                    </div>
                </div>

                {{-- Panduan Khusus iPhone / iPad (iOS) --}}
                <div x-show="isIos" x-cloak class="rounded-2xl bg-[#faf7f2] border border-[#e6dfd2] p-4 space-y-2">
                    <p class="text-xs font-bold text-[#4e6785]">Cara Pasang Shortcut di iPhone / iPad (iOS):</p>
                    <ol class="text-xs text-[#5a5f68] list-decimal list-inside space-y-1.5 leading-relaxed">
                        <li>Buka halaman ini melalui browser <strong>Safari</strong> atau <strong>Google Chrome</strong> di iPhone.</li>
                        <li>Ketuk tombol <strong>Share</strong> (ikon kotak dengan panah ke atas).</li>
                        <li>Gulir ke bawah lalu pilih <strong>Add to Home Screen</strong> (Tambah ke Layar Utama).</li>
                        <li>Ketuk <strong>Add</strong> di pojok kanan atas untuk menyimpan pintasan aplikasi.</li>
                    </ol>
                </div>

                <template x-if="statusText">
                    <p class="text-xs text-center text-[#396b56] font-semibold" x-text="statusText"></p>
                </template>
            </div>
        </template>

        <div class="pt-3 border-t border-[#efe9de] flex items-center justify-between text-xs">
            <a href="{{ auth()->check() ? route('home') : route('login') }}" class="text-[#52739a] hover:text-[#415f82] font-semibold">
                &larr; {{ auth()->check() ? 'Kembali ke Aplikasi' : 'Masuk ke Login QR' }}
            </a>
            <span class="text-[#969086] font-mono">/install</span>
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

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1d4ed8">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ \App\Models\Setting::appShortName() }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="{{ $globalAppIconUrl }}">
    <link rel="icon" type="image/png" href="{{ $globalAppIconUrl }}">
    <title>Login QR Barcode &mdash; {{ $globalAppName }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex flex-col items-center justify-center p-4 safe-top safe-bottom">
<div class="w-full max-w-md space-y-4" x-data="qrLoginPage()">
    {{-- Header Branding --}}
    <div class="text-center space-y-2">
        <img src="{{ $globalAppIconUrl }}" alt="Logo {{ $globalAppName }}" class="w-16 h-16 rounded-2xl object-cover bg-white/10 mx-auto shadow-lg ring-2 ring-blue-500/40">
        <h1 class="text-xl font-extrabold tracking-tight text-white">{{ $globalAppName }}</h1>
        @if($globalAppName !== $schoolName)
            <p class="text-xs font-semibold text-blue-300">{{ $schoolName }}</p>
        @endif
        <p class="text-xs text-slate-400">Login khusus menggunakan <strong>QR Code Terenkripsi</strong> (Guru, Staff, Petugas &amp; Admin)</p>
    </div>

    {{-- Main Scanner Card --}}
    <div class="rounded-3xl bg-slate-900 border border-slate-800 shadow-2xl p-5 space-y-4">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-blue-400">Scanner Kartu Login</span>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">AES-256 Terenkripsi</span>
        </div>

        <div id="login-qr-reader" class="w-full min-h-[260px] rounded-2xl overflow-hidden bg-slate-950 border border-slate-800 flex items-center justify-center"></div>

        <div class="grid grid-cols-2 gap-2.5">
            <button type="button" @click="startScanner()" class="py-2.5 px-3 rounded-xl bg-blue-600 hover:bg-blue-500 text-xs font-bold text-white transition">
                Aktifkan Kamera
            </button>
            <label class="py-2.5 px-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-slate-200 text-center cursor-pointer transition">
                Upload Gambar QR
                <input type="file" accept="image/*" class="hidden" @change="handleFileUpload($event)">
            </label>
        </div>

        {{-- Status Feedback --}}
        <template x-if="statusMessage">
            <div class="rounded-xl px-3.5 py-2.5 text-xs font-medium"
                 :class="isError ? 'bg-rose-500/15 text-rose-300 border border-rose-500/30' : 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30'"
                 x-text="statusMessage"></div>
        </template>

        @if($errors->any())
            <div class="rounded-xl bg-rose-500/15 text-rose-300 border border-rose-500/30 px-3.5 py-2.5 text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Input Scanner Eksternal / Tempel Payload Terenkripsi --}}
        <form @submit.prevent="submitPayload(manualPayload)" class="pt-2 border-t border-slate-800 space-y-2">
            <label class="block text-[11px] text-slate-400">Atau gunakan scanner USB / tempel kode QR terenkripsi:</label>
            <div class="flex gap-2">
                <input type="text" x-model="manualPayload" placeholder="AWS1:..." class="flex-1 rounded-xl bg-slate-950 border border-slate-700 px-3 py-2 text-xs text-white focus:outline-none focus:border-blue-500">
                <button type="submit" :disabled="submitting" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-xs font-bold text-white disabled:opacity-50">
                    Masuk
                </button>
            </div>
        </form>
    </div>

    {{-- Local Development Demo QR Cards --}}
    @if($demoUsers->isNotEmpty())
        <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-4 space-y-3" x-data="{ openDemo: false }">
            <button type="button" @click="openDemo = !openDemo" class="w-full flex items-center justify-between text-xs font-semibold text-amber-300">
                <span>Mode Demo Lokal: Lihat &amp; Uji Kartu QR Terenkripsi</span>
                <span x-text="openDemo ? 'Tutup' : 'Buka'"></span>
            </button>

            <div x-show="openDemo" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                @foreach($demoUsers as $demo)
                    <div class="rounded-2xl bg-slate-950 border border-slate-800 p-3 flex flex-col items-center text-center gap-2">
                        <div class="bg-white p-2 rounded-xl">
                            {!! $demo['svg'] !!}
                        </div>
                        <div class="min-w-0 w-full">
                            <p class="text-xs font-bold text-white truncate">{{ $demo['name'] }}</p>
                            <p class="text-[11px] text-blue-400">{{ $demo['role'] }}</p>
                        </div>
                        <button type="button" @click="submitPayload(@js($demo['payload']))" class="w-full py-1.5 px-2.5 rounded-lg bg-blue-600/90 hover:bg-blue-500 text-[11px] font-semibold text-white">
                            Simulasi Scan Kartu
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('qrLoginPage', () => ({
        scanner: null,
        manualPayload: '',
        statusMessage: '',
        isError: false,
        submitting: false,

        init() {
            this.scanner = window.createQrScanner(
                'login-qr-reader',
                (decoded) => this.submitPayload(decoded),
                (err) => {
                    this.isError = true;
                    this.statusMessage = err;
                }
            );
            this.startScanner();
        },

        async startScanner() {
            this.statusMessage = '';
            await this.scanner.startCamera();
        },

        async handleFileUpload(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            this.statusMessage = 'Membaca QR dari gambar...';
            this.isError = false;
            await this.scanner.scanFile(file);
        },

        async submitPayload(payload) {
            if (!payload || this.submitting) return;
            this.submitting = true;
            this.isError = false;
            this.statusMessage = 'Memverifikasi QR terenkripsi...';

            try {
                const res = await fetch('{{ route('login.qr', [], false) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ qr_payload: payload }),
                });

                const data = await res.json();
                if (!res.ok || !data.success) {
                    window.playScanErrorSound?.();
                    this.isError = true;
                    this.statusMessage = data.message || 'Login QR gagal.';
                    this.submitting = false;
                    return;
                }

                this.statusMessage = data.message;
                window.playScanSuccessSound?.('login');
                await this.scanner.stopCamera();
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 260);
            } catch (_) {
                window.playScanErrorSound?.();
                this.isError = true;
                this.statusMessage = 'Terjadi kesalahan jaringan saat memverifikasi QR.';
                this.submitting = false;
            }
        },
    }));
});
</script>
</body>
</html>

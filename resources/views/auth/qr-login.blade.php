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
    <title>Login QR Barcode &mdash; {{ $globalAppName }}</title>
    <style>[x-cloak] { display: none !important; }</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-[#f6f3ed] via-[#f0ece3] to-[#eae5db] text-[#333942] flex flex-col items-center justify-center p-4 safe-top safe-bottom">
<div class="w-full max-w-md space-y-4" x-data="qrLoginPage()">
    {{-- Header Branding --}}
    <div class="text-center space-y-2">
        <img src="{{ $globalAppIconUrl }}" alt="Logo {{ $globalAppName }}" class="w-16 h-16 rounded-2xl object-cover bg-white mx-auto shadow-md ring-2 ring-[#dce4ee] border border-[#e4ddd1] p-0.5">
        <h1 class="text-xl font-extrabold tracking-tight text-[#2b313a]">{{ $globalAppName }}</h1>
        @if($globalAppName !== $schoolName)
            <p class="text-xs font-semibold text-[#52739a]">{{ $schoolName }}</p>
        @endif
        <p class="text-xs text-[#6f6b64]">Login khusus menggunakan <strong>QR Code Terenkripsi</strong> (Guru, Staff, Kurikulum, Staf Kepegawaian, Kepala Sekolah &amp; Admin)</p>
    </div>

    {{-- Main Scanner Card --}}
    <div class="rounded-3xl bg-white/95 border border-[#e4ddd1] shadow-[0_14px_40px_-14px_rgba(48,42,34,0.12)] p-5 space-y-4">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-[#4d6e96]">Scanner Kartu Login</span>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#e6efe9] text-[#3c6e59] border border-[#cde1d4]">AES-256 Terenkripsi</span>
        </div>

        <div id="login-qr-reader" class="w-full min-h-[260px] rounded-2xl overflow-hidden bg-[#efeae0] border border-[#ddd5c7] flex items-center justify-center"></div>

        <button type="button" @click="startScanner()" class="w-full py-2.5 px-3 rounded-xl bg-[#52739a] hover:bg-[#446285] text-xs font-bold text-white transition shadow-xs">
            Aktifkan Kamera
        </button>

        {{-- Status Feedback --}}
        <template x-if="statusMessage">
            <div class="rounded-xl px-3.5 py-2.5 text-xs font-medium"
                 :class="isError ? 'bg-[#fdf1f2] text-[#a0434e] border border-[#eed1d4]' : 'bg-[#eef6f1] text-[#396b56] border border-[#cce2d4]'"
                 x-text="statusMessage"></div>
        </template>

        @if($errors->any())
            <div class="rounded-xl bg-[#fdf1f2] text-[#a0434e] border border-[#eed1d4] px-3.5 py-2.5 text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Input Scanner Eksternal / Tempel Payload Terenkripsi --}}
        <form @submit.prevent="submitPayload(manualPayload)" class="pt-2 border-t border-[#efe9de] space-y-2">
            <label class="block text-[11px] text-[#7a746b]">Atau gunakan scanner USB / tempel kode QR terenkripsi:</label>
            <div class="flex gap-2">
                <input type="text" x-model="manualPayload" placeholder="AWS1:..." class="flex-1 rounded-xl bg-[#faf7f1] border border-[#dfd7c9] px-3 py-2 text-xs text-[#2f353e] focus:outline-none focus:border-[#52739a]">
                <button type="submit" :disabled="submitting" class="px-3.5 py-2 rounded-xl bg-[#5c7d9e] hover:bg-[#4b6a89] text-xs font-bold text-white disabled:opacity-50 transition">
                    Masuk
                </button>
            </div>
        </form>
    </div>

    {{-- Local Development Demo QR Cards --}}
    @if($demoUsers->isNotEmpty())
        <div class="rounded-3xl bg-white/90 border border-[#e4ddd1] p-4 space-y-3 shadow-sm" x-data="{ openDemo: false }">
            <button type="button" @click="openDemo = !openDemo" class="w-full flex items-center justify-between text-xs font-semibold text-[#9a6a38]">
                <span>Mode Demo Lokal: Lihat &amp; Uji Kartu QR Terenkripsi</span>
                <span x-text="openDemo ? 'Tutup' : 'Buka'"></span>
            </button>

            <div x-show="openDemo" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                @foreach($demoUsers as $demo)
                    <div class="rounded-2xl bg-[#faf7f2] border border-[#e6dfd2] p-3 flex flex-col items-center text-center gap-2">
                        <div class="bg-white p-2 rounded-xl border border-[#ece5d9]">
                            {!! $demo['svg'] !!}
                        </div>
                        <div class="min-w-0 w-full">
                            <p class="text-xs font-bold text-[#2f353e] truncate">{{ $demo['name'] }}</p>
                            <p class="text-[11px] text-[#52739a]">{{ $demo['role'] }}</p>
                        </div>
                        <button type="button" @click="submitPayload(@js($demo['payload']))" class="w-full py-1.5 px-2.5 rounded-lg bg-[#52739a] hover:bg-[#446285] text-[11px] font-semibold text-white transition">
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

@extends('layouts.app')

@section('title', 'Scan Masuk & Keluar Ruangan')

@section('content')
<div class="space-y-4" x-data="roomScanner({
    scanUrl: '{{ route('rooms.scan.submit') }}',
    csrfToken: '{{ csrf_token() }}',
    initialActive: @js($activeActivity ? [
        'id' => $activeActivity->id,
        'room_name' => $activeActivity->room?->name,
        'room_code' => $activeActivity->room?->code,
        'building_name' => $activeActivity->room?->building?->name,
        'floor' => $activeActivity->room?->floor,
        'entered_at_iso' => $activeActivity->entered_at?->toIso8601String(),
        'entered_at_human' => $activeActivity->entered_at?->format('H:i:s'),
        'gps_status' => $activeActivity->last_gps_status?->value ?? 'unknown',
        'gps_label' => $activeActivity->last_gps_status?->label() ?? 'Menunggu GPS',
        'distance_meters' => $activeActivity->last_distance_meters,
    ] : null)
})">
    {{-- Status Sesi Ruangan Saat Ini --}}
    <section class="rounded-3xl p-5 shadow-sm border"
             :class="active ? 'bg-emerald-950 text-white border-emerald-800' : 'bg-white text-slate-900 border-slate-200'">
        <template x-if="active">
            <div class="space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                            Sedang Berada di Ruangan
                        </span>
                        <h1 class="text-xl font-extrabold mt-2" x-text="active.room_name + ' (' + active.room_code + ')'"></h1>
                        <p class="text-xs text-emerald-200" x-text="active.building_name + ' • Lantai ' + active.floor"></p>
                    </div>
                    <div class="text-right">
                        <p class="text-[11px] text-emerald-300">Masuk Pukul</p>
                        <p class="font-mono text-sm font-bold" x-text="active.entered_at_human"></p>
                    </div>
                </div>
                <div class="rounded-2xl bg-black/25 px-3.5 py-2.5 text-xs flex items-center justify-between">
                    <span>GPS memantau lokasi secara berkala</span>
                    <span class="font-semibold text-emerald-300" x-text="active.gps_label"></span>
                </div>
                <p class="text-xs text-emerald-100/90">
                    Scan <strong>QR Ruangan yang sama</strong> untuk mengakhiri sesi (menghentikan timer &amp; GPS) sebelum pindah ke ruangan lain.
                </p>
            </div>
        </template>

        <template x-if="!active">
            <div>
                <h1 class="text-lg font-extrabold text-slate-900">Masuk / Keluar Ruangan</h1>
                <p class="text-xs text-slate-500 mt-1">
                    Scan QR Code ruangan saat Anda mulai mengajar atau bertugas di ruangan tersebut. Avatar Anda akan langsung tampil pada Virtual Map Sekolah.
                </p>
            </div>
        </template>
    </section>

    {{-- Status Aturan Absensi untuk Scan Ruangan --}}
    @if($user->isAdmin())
        <div class="rounded-2xl bg-blue-50 border border-blue-200 px-4 py-3 text-xs text-blue-900">
            <strong>Mode Admin:</strong> Pengecualian aktif — Anda bebas melakukan scan masuk/keluar ruangan kapan saja untuk testing &amp; development.
        </div>
    @elseif(! $todayAttendance || ! $todayAttendance->check_in_at)
        <div class="rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900 flex flex-wrap items-center justify-between gap-2">
            <span><strong>Belum Absen Masuk:</strong> Anda harus melakukan scan absen masuk terlebih dahulu sebelum bisa scan masuk ruangan.</span>
            <a href="{{ route('attendance.index') }}" class="px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-bold shrink-0">
                Scan Absen Masuk
            </a>
        </div>
    @elseif($todayAttendance->check_out_at !== null || (int) $todayAttendance->scan_count >= 2)
        <div class="rounded-2xl bg-slate-100 border border-slate-300 px-4 py-3 text-xs text-slate-700">
            <strong>Sudah Absen Pulang ({{ $todayAttendance->check_out_at?->format('H:i') }}):</strong> Sesi absensi hari ini telah selesai, Anda tidak dapat melakukan scan masuk ruangan lagi.
        </div>
    @endif

    {{-- Staff Workroom Hint --}}
    @if($user->workRoom)
        <div class="rounded-2xl bg-indigo-50 border border-indigo-200 px-4 py-3 text-xs text-indigo-900">
            Ruangan kerja Anda: <strong>{{ $user->workRoom->name }} ({{ $user->workRoom->code }})</strong> &mdash; {{ $user->workRoom->building?->name }} Lt. {{ $user->workRoom->floor }}.
        </div>
    @endif

    {{-- Scanner QR Ruangan --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-extrabold text-slate-900" x-text="active ? 'Scan QR untuk Keluar Ruangan' : 'Scan QR Ruangan untuk Masuk'"></h2>
            <span class="text-[11px] text-emerald-600 font-semibold">Auto GPS Tracking</span>
        </div>

        <div id="room-qr-reader" class="w-full min-h-[240px] rounded-2xl overflow-hidden bg-slate-950 border border-slate-200"></div>

        <div class="grid grid-cols-2 gap-2.5">
            <button type="button" @click="startScanner()" class="py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-xs font-bold text-white">
                Buka Kamera
            </button>
            <label class="py-2.5 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 text-center cursor-pointer">
                Upload Gambar QR
                <input type="file" accept="image/*" class="hidden" @change="handleFile($event)">
            </label>
        </div>

        <template x-if="feedback">
            <div class="rounded-2xl px-4 py-3 text-xs font-semibold"
                 :class="isError ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'"
                 x-text="feedback"></div>
        </template>

        <form @submit.prevent="submitScan(manualQr)" class="pt-2 border-t border-slate-100 flex gap-2">
            <input type="text" x-model="manualQr" placeholder="Tempel payload QR ruangan (AWS1:...)" class="flex-1 rounded-xl border border-slate-200 px-3 py-2 text-xs focus:outline-none focus:border-emerald-500">
            <button type="submit" :disabled="submitting" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold disabled:opacity-50">
                Scan
            </button>
        </form>
    </section>

    {{-- Log Ruangan Hari Ini --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5">
        <h2 class="text-sm font-extrabold text-slate-900 mb-3">Aktivitas Ruangan Hari Ini</h2>
        <div class="space-y-2">
            @forelse($todayActivities as $act)
                <div class="rounded-2xl border border-slate-100 bg-slate-50/70 px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
                    <div>
                        <p class="font-bold text-slate-900">{{ $act->room?->name }} ({{ $act->room?->code }})</p>
                        <p class="text-slate-500">
                            {{ $act->entered_at?->format('H:i:s') }} &ndash; {{ $act->exited_at?->format('H:i:s') ?? 'Aktif' }}
                            &bull; {{ $act->last_gps_status?->label() }}
                        </p>
                    </div>
                    <span class="font-mono font-bold px-2.5 py-1 rounded-lg {{ $act->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                        {{ $act->status === 'active' ? 'AKTIF' : gmdate('H:i:s', $act->duration_seconds) }}
                    </span>
                </div>
            @empty
                <p class="text-xs text-slate-500">Belum ada aktivitas ruangan hari ini.</p>
            @endforelse
        </div>
    </section>
</div>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('roomScanner', ({ scanUrl, csrfToken, initialActive }) => ({
        scanner: null,
        active: initialActive,
        manualQr: '',
        feedback: '',
        isError: false,
        submitting: false,

        init() {
            this.scanner = window.createQrScanner(
                'room-qr-reader',
                (decoded) => this.submitScan(decoded),
                (err) => {
                    this.isError = true;
                    this.feedback = err;
                }
            );
        },

        async startScanner() {
            this.feedback = '';
            await this.scanner.startCamera();
        },

        async handleFile(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            this.feedback = 'Membaca QR ruangan...';
            this.isError = false;
            await this.scanner.scanFile(file);
        },

        async submitScan(payload) {
            if (!payload || this.submitting) return;
            this.submitting = true;
            this.isError = false;
            this.feedback = 'Mengunci koordinat GPS & memproses QR ruangan...';

            const gps = await window.getCurrentGps();

            try {
                const res = await fetch(scanUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        qr_payload: payload,
                        latitude: gps.latitude,
                        longitude: gps.longitude,
                        accuracy: gps.accuracy,
                    }),
                });
                const data = await res.json();
                this.isError = !res.ok || !data.success;
                this.feedback = data.message || 'Gagal memproses QR ruangan.';

                if (res.ok && data.success) {
                    window.playScanSuccessSound?.('room');
                    this.manualQr = '';
                    await this.scanner.stopCamera();

                    if (data.action === 'entered') {
                        this.active = data.activity;
                        window.dispatchEvent(new CustomEvent('room-activity-updated', { detail: data.activity }));
                    } else if (data.action === 'exited') {
                        this.active = null;
                        window.dispatchEvent(new CustomEvent('room-activity-updated', { detail: null }));
                    }
                } else {
                    window.playScanErrorSound?.();
                }
            } catch (_) {
                window.playScanErrorSound?.();
                this.isError = true;
                this.feedback = 'Terjadi gangguan koneksi.';
            } finally {
                this.submitting = false;
            }
        },
    }));
});
</script>
@endpush
@endsection

@extends('layouts.app')

@section('title', 'Scan Absen Masuk & Pulang')

@section('content')
<div class="space-y-4" x-data="attendanceScanner({
    scanUrl: '{{ route('attendance.scan') }}',
    csrfToken: '{{ csrf_token() }}',
    isAdmin: @js($user->isAdmin()),
    initialAttendance: @js($todayAttendance ? [
        'check_in_at' => $todayAttendance->check_in_at?->format('H:i:s'),
        'check_out_at' => $todayAttendance->check_out_at?->format('H:i:s'),
        'scan_count' => $todayAttendance->scan_count,
        'status' => $todayAttendance->status->label(),
        'is_valid' => $todayAttendance->is_valid,
    ] : null),
    initialOutPermit: @js($activeOutPermit ? [
        'id' => $activeOutPermit->id,
        'type_label' => $activeOutPermit->typeLabel(),
        'permit_type' => $activeOutPermit->permit_type,
        'destination_or_note' => $activeOutPermit->destination_or_note,
        'departed_at' => $activeOutPermit->departed_at?->format('H:i:s'),
        'status' => $activeOutPermit->status,
    ] : null)
})">
    {{-- Status Absensi Hari Ini --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-3">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-extrabold text-slate-900">Absensi Harian</h1>
                <p class="text-xs text-slate-500">{{ now()->translatedFormat('l, d F Y') }}</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold"
                  :class="attendance?.is_valid ? 'bg-emerald-100 text-emerald-700' : (attendance ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600')"
                  x-text="attendance ? attendance.status : 'Belum Absen'"></span>
        </div>

        <div class="grid grid-cols-3 gap-2.5 text-center">
            <div class="rounded-2xl bg-slate-50 border border-slate-100 p-3">
                <p class="text-[11px] text-slate-400">Scan Masuk</p>
                <p class="font-mono text-sm font-bold text-slate-900 mt-0.5" x-text="attendance?.check_in_at || '--:--'"></p>
            </div>
            <div class="rounded-2xl bg-slate-50 border border-slate-100 p-3">
                <p class="text-[11px] text-slate-400">Scan Pulang</p>
                <p class="font-mono text-sm font-bold text-slate-900 mt-0.5" x-text="attendance?.check_out_at || '--:--'"></p>
            </div>
            <div class="rounded-2xl bg-slate-50 border border-slate-100 p-3">
                <p class="text-[11px] text-slate-400">Jumlah Scan</p>
                <p class="font-mono text-sm font-bold text-blue-700 mt-0.5"><span x-text="attendance?.scan_count ?? 0"></span> / 2</p>
            </div>
        </div>

        @if($user->isGuruTidakTetap())
            @if($attendanceWindow['mode'] === 'gtt_schedule')
                <div class="rounded-2xl bg-amber-50/80 border border-amber-200 p-3.5 text-xs text-amber-950 space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-extrabold">Mode Guru Tidak Tetap (GTT) &bull; Sesuai Jadwal Mengajar</span>
                        <span class="px-2 py-0.5 rounded-full bg-amber-200/70 font-mono font-bold text-[11px]">
                            Jadwal: {{ $attendanceWindow['schedule_start'] }} - {{ $attendanceWindow['schedule_end'] }} ({{ $attendanceWindow['schedule_count'] }} sesi)
                        </span>
                    </div>
                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-amber-900">
                        <span>Scan Masuk: <strong>{{ $windows['check_in_start'] }} - {{ $windows['check_in_end'] }}</strong> (Terlambat &gt; {{ $windows['late_after'] }})</span>
                        <span>Scan Pulang: <strong>{{ $windows['check_out_start'] }} - {{ $windows['check_out_end'] }}</strong></span>
                    </div>
                </div>
            @elseif($attendanceWindow['mode'] === 'gtt_special')
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-3.5 text-xs text-emerald-950 space-y-1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-extrabold">Mode GTT &bull; Absen Khusus Hari Ini Aktif</span>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-200/70 font-bold text-[11px]">Non-Jadwal Disetujui</span>
                    </div>
                    <p>Catatan: <strong>{{ $attendanceWindow['special_grant']?->reason ?? 'Penugasan Khusus' }}</strong></p>
                    <p>Berlaku scan masuk sekali &amp; pulang sekali pada pukul <strong>{{ $windows['check_in_start'] }} - {{ $windows['check_out_end'] }}</strong>.</p>
                </div>
            @else
                <div class="rounded-2xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-900 space-y-1">
                    <p class="font-extrabold">Mode Guru Tidak Tetap (GTT) &bull; Tidak Ada Jadwal Mengajar Hari Ini</p>
                    <p>Absensi gerbang hari ini tidak aktif karena Anda tidak memiliki jadwal mengajar. Jika ada penugasan khusus (rapat/piket/pengganti), hubungi Admin, Kurikulum, atau Staf Kepegawaian untuk menekan tombol <strong>Absen Khusus</strong>.</p>
                </div>
            @endif
        @else
            <div class="rounded-2xl bg-blue-50/70 border border-blue-100 p-3 text-xs text-blue-900 flex flex-wrap gap-x-4 gap-y-1">
                <span>Jam Masuk: <strong>{{ $windows['check_in_start'] }} - {{ $windows['check_in_end'] }}</strong> (Terlambat &gt; {{ $windows['late_after'] }})</span>
                <span>Jam Pulang: <strong>{{ $windows['check_out_start'] }} - {{ $windows['check_out_end'] }}</strong></span>
            </div>
        @endif

        {{-- Status & Opsi Scan QR Izin Keluar / Pembelajaran di Luar Sekolah --}}
        <template x-if="activePermit">
            <div class="rounded-2xl bg-amber-50 border border-amber-300 p-3.5 text-xs text-amber-950 space-y-1">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-extrabold" x-text="'Sedang di Luar Sekolah: ' + activePermit.type_label"></span>
                    <span class="font-mono font-bold px-2 py-0.5 rounded bg-amber-200/70" x-text="'Keluar ' + activePermit.departed_at"></span>
                </div>
                <p x-show="activePermit.destination_or_note" class="text-amber-800" x-text="'Keterangan: ' + activePermit.destination_or_note"></p>
                <p class="text-[11px] text-amber-700">Absensi pulang belum tercatat. Scan ulang QR Izin Keluar saat kembali ke sekolah.</p>
            </div>
        </template>

        <template x-if="!activePermit">
            <div class="rounded-2xl bg-slate-50 border border-slate-200 p-3.5 space-y-2 text-xs">
                <p class="font-bold text-slate-800">Opsi bila ingin scan QR Izin Keluar Sekolah / Pembelajaran Luar (Bukan Scan Pulang)</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <select x-model="permitType" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
                        <option value="pembelajaran_luar">Pembelajaran di Luar Sekolah</option>
                        <option value="izin_keluar">Izin Keluar Sekolah Sementara</option>
                    </select>
                    <input type="text" x-model="permitNote" maxlength="200" placeholder="Keterangan / tujuan (mis: Kunjungan Industri, Urusan Bank)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                </div>
            </div>
        </template>
    </section>

    {{-- Pengajuan & Status Izin Pulang Lebih Awal (Sakit / Urusan Mendesak) --}}
    @if($todayAttendance && $todayAttendance->check_in_at && $todayAttendance->check_out_at === null && (int) $todayAttendance->scan_count < 2)
        <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-3" x-data="{ openForm: @js($errors->has('reason') || $errors->has('reason_type') || $errors->has('attachment')) }">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Izin Pulang Lebih Awal</h2>
                    <p class="text-[11px] text-slate-500">Jika sakit atau ada urusan sebelum jam pulang, ajukan persetujuan ke Kurikulum / Staf Kepegawaian terlebih dahulu sebelum melakukan scan pulang.</p>
                </div>
                @if(! $todayEarlyCheckout || $todayEarlyCheckout->status === \App\Enums\EarlyCheckoutStatus::Rejected)
                    <button type="button" @click="openForm = !openForm" class="px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 text-xs font-bold shrink-0">
                        <span x-text="openForm ? 'Tutup Form' : 'Ajukan Pulang Lebih Awal'"></span>
                    </button>
                @endif
            </div>

            @if($todayEarlyCheckout && $todayEarlyCheckout->status === \App\Enums\EarlyCheckoutStatus::Approved)
                <div class="rounded-2xl bg-emerald-50 border border-emerald-300 p-4 text-xs text-emerald-950 space-y-1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-extrabold">Izin Pulang Lebih Awal DISETUJUI</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-200/70 font-bold text-[11px]">{{ $todayEarlyCheckout->reason_type->label() }}</span>
                    </div>
                    <p>Disetujui oleh <strong>{{ $todayEarlyCheckout->reviewer?->name ?? 'Kurikulum / Kepegawaian' }}</strong>{{ $todayEarlyCheckout->review_note ? ' (' . $todayEarlyCheckout->review_note . ')' : '' }}.</p>
                    <p class="font-bold text-emerald-800">Silakan lakukan Scan QR Gerbang Pulang di bawah dengan GPS aktif untuk mengesahkan absensi Anda hari ini.</p>
                </div>
            @elseif($todayEarlyCheckout && $todayEarlyCheckout->status === \App\Enums\EarlyCheckoutStatus::Pending)
                @php
                    $earlyWaText = "Assalamu'alaikum, saya {$user->name} mengajukan izin pulang lebih awal ({$todayEarlyCheckout->reason_type->label()}): {$todayEarlyCheckout->reason}. Mohon persetujuannya di sistem absensi {$schoolName}.";
                @endphp
                <div class="rounded-2xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-950 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-extrabold">Menunggu Persetujuan Kurikulum / Staf Kepegawaian</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-200/70 font-bold text-[11px]">{{ $todayEarlyCheckout->reason_type->label() }}</span>
                    </div>
                    <p class="text-amber-900">Alasan: {{ $todayEarlyCheckout->reason }}</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode($earlyWaText) }}" target="_blank" rel="noopener"
                           class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold">
                            Kabari via WhatsApp
                        </a>
                        <form method="POST" action="{{ route('early-checkout.cancel', $todayEarlyCheckout) }}" onsubmit="return confirm('Batalkan pengajuan izin pulang lebih awal ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 font-bold">
                                Batalkan Pengajuan
                            </button>
                        </form>
                    </div>
                </div>
            @elseif($todayEarlyCheckout && $todayEarlyCheckout->status === \App\Enums\EarlyCheckoutStatus::Rejected)
                <div class="rounded-2xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-900 space-y-1">
                    <p class="font-extrabold">Pengajuan Sebelumnya Ditolak ({{ $todayEarlyCheckout->reviewer?->name ?? 'Peninjau' }})</p>
                    <p>Catatan: {{ $todayEarlyCheckout->review_note ?? '-' }}. Anda dapat mengajukan ulang bila diperlukan.</p>
                </div>
            @endif

            @if(! $todayEarlyCheckout || $todayEarlyCheckout->status === \App\Enums\EarlyCheckoutStatus::Rejected)
                <form x-show="openForm" x-cloak method="POST" action="{{ route('early-checkout.store') }}" enctype="multipart/form-data" class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-3 text-xs">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Kategori Izin</label>
                            <select name="reason_type" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2">
                                @foreach($earlyCheckoutReasonTypes as $rt)
                                    <option value="{{ $rt->value }}" @selected(old('reason_type') === $rt->value)>{{ $rt->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Lampiran Bukti (Opsional)</label>
                            <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-white file:font-semibold">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Alasan Pulang Lebih Awal *</label>
                        <textarea name="reason" rows="2" required placeholder="Contoh: Sakit demam mendadak, perlu istirahat di rumah..." class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2">{{ old('reason') }}</textarea>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-bold shadow-sm">
                            Kirim Pengajuan Persetujuan
                        </button>
                    </div>
                </form>
            @endif
        </section>
    @endif

    {{-- Kamera Scanner QR Statis Gerbang / Izin Keluar --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-extrabold text-slate-900">Scan QR Absensi / Izin Keluar Sekolah</h2>
            <span class="text-[11px] font-semibold" :class="gpsWarning ? 'text-rose-600' : 'text-emerald-600'" x-text="gpsWarning ? 'GPS Tidak Aktif' : 'Wajib GPS Aktif'"></span>
        </div>

        <template x-if="gpsWarning">
            <div class="rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-800 flex flex-wrap items-center justify-between gap-2">
                <span x-text="gpsWarning"></span>
                <button type="button" @click="verifyGps()" class="px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold shrink-0">
                    Cek / Aktifkan GPS
                </button>
            </div>
        </template>

        <div id="attendance-qr-reader" class="w-full min-h-[240px] rounded-2xl overflow-hidden bg-[#efeae0] border border-[#ddd5c7]"></div>

        <button type="button" @click="startScanner()" class="w-full py-2.5 px-3 rounded-xl bg-blue-600 hover:bg-blue-500 text-xs font-bold text-white">
            Buka Kamera
        </button>

        <template x-if="feedback">
            <div class="rounded-2xl px-4 py-3 text-xs font-semibold"
                 :class="isError ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'"
                 x-text="feedback"></div>
        </template>

        <form @submit.prevent="submitScan(manualQr)" class="pt-2 border-t border-slate-100 flex gap-2">
            <input type="text" x-model="manualQr" placeholder="Tempel payload QR absensi (AWS1:...)" class="flex-1 rounded-xl border border-slate-200 px-3 py-2 text-xs focus:outline-none focus:border-blue-500">
            <button type="submit" :disabled="submitting" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold disabled:opacity-50">
                Proses
            </button>
        </form>
    </section>

    {{-- Log Izin Keluar / Pembelajaran Luar Hari Ini --}}
    @if($todayOutPermits->isNotEmpty())
        <section class="rounded-3xl bg-white shadow-sm border border-amber-200 p-5 space-y-2.5">
            <h2 class="text-sm font-extrabold text-slate-900">Aktivitas Izin Keluar &amp; Pembelajaran Luar Hari Ini</h2>
            @foreach($todayOutPermits as $permit)
                <div class="rounded-2xl border border-amber-100 bg-amber-50/50 px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
                    <div>
                        <p class="font-bold text-slate-900">{{ $permit->typeLabel() }}</p>
                        <p class="text-slate-600">
                            Keluar {{ $permit->departed_at?->format('H:i:s') }} &ndash; {{ $permit->returned_at?->format('H:i:s') ?? 'Masih di luar' }}
                            @if($permit->destination_or_note)
                                &bull; {{ $permit->destination_or_note }}
                            @endif
                        </p>
                    </div>
                    <span class="font-mono font-bold px-2.5 py-1 rounded-lg {{ $permit->status === 'active' ? 'bg-amber-200 text-amber-900' : 'bg-emerald-100 text-emerald-700' }}">
                        {{ $permit->status === 'active' ? 'DI LUAR' : gmdate('H:i:s', $permit->duration_seconds) }}
                    </span>
                </div>
            @endforeach
        </section>
    @endif

    {{-- Riwayat 14 Hari Terakhir --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5">
        <h2 class="text-sm font-extrabold text-slate-900 mb-3">Riwayat Absensi Terakhir</h2>
        <div class="space-y-2">
            @forelse($recentAttendances as $item)
                <div class="rounded-2xl border border-slate-100 bg-slate-50/70 px-3.5 py-2.5 flex items-center justify-between text-xs">
                    <div>
                        <p class="font-bold text-slate-900">{{ $item->date?->translatedFormat('D, d M Y') }}</p>
                        <p class="text-slate-500">Masuk {{ $item->check_in_at?->format('H:i') ?? '-' }} &bull; Pulang {{ $item->check_out_at?->format('H:i') ?? '-' }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full font-bold {{ $item->is_valid ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                        {{ $item->status->label() }}
                    </span>
                </div>
            @empty
                <p class="text-xs text-slate-500">Belum ada riwayat absensi.</p>
            @endforelse
        </div>
    </section>
</div>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('attendanceScanner', ({ scanUrl, csrfToken, isAdmin, initialAttendance, initialOutPermit }) => ({
        scanner: null,
        isAdmin,
        attendance: initialAttendance,
        activePermit: initialOutPermit,
        permitType: 'pembelajaran_luar',
        permitNote: '',
        manualQr: '',
        feedback: '',
        gpsWarning: '',
        isError: false,
        submitting: false,

        init() {
            window.watchGpsAvailability?.(this.isAdmin, ({ warning }) => {
                this.gpsWarning = warning || '';
            });
            this.scanner = window.createQrScanner(
                'attendance-qr-reader',
                (decoded) => this.submitScan(decoded),
                (err) => {
                    this.isError = true;
                    this.feedback = err;
                }
            );
        },

        async verifyGps() {
            const gps = await window.getCurrentGps();
            if (!this.isAdmin && (gps.latitude === null || gps.longitude === null)) {
                this.gpsWarning = gps.error || 'GPS tidak aktif atau izin ditolak.';
                window.playScanErrorSound?.();
                return false;
            }
            this.gpsWarning = '';
            return true;
        },

        async startScanner() {
            this.feedback = '';
            if (!(await this.verifyGps())) {
                this.isError = true;
                this.feedback = this.gpsWarning;
                return;
            }
            await this.scanner.startCamera();
        },

        async submitScan(payload) {
            if (!payload || this.submitting) return;
            this.submitting = true;
            this.isError = false;
            this.feedback = 'Mengambil lokasi GPS & memvalidasi jam absen...';

            const gps = await window.getCurrentGps();
            if (!this.isAdmin && (gps.latitude === null || gps.longitude === null)) {
                window.playScanErrorSound?.();
                this.isError = true;
                this.gpsWarning = gps.error || 'GPS tidak aktif atau izin lokasi ditolak.';
                this.feedback = this.gpsWarning;
                this.submitting = false;
                return;
            }
            this.gpsWarning = '';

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
                        permit_type: this.permitType,
                        permit_note: this.permitNote,
                    }),
                });
                const data = await res.json();
                this.isError = !res.ok || !data.success;
                this.feedback = data.message || 'Gagal memproses scan.';
                if (data.attendance) {
                    this.attendance = data.attendance;
                }
                if (data.out_permit) {
                    this.activePermit = data.out_permit.status === 'active' ? data.out_permit : null;
                    if (data.out_permit.status === 'active') {
                        this.permitNote = '';
                    }
                }
                if (res.ok && data.success) {
                    window.playScanSuccessSound?.('attendance');
                    this.manualQr = '';
                    await this.scanner.stopCamera();
                } else {
                    window.playScanErrorSound?.();
                }
            } catch (_) {
                window.playScanErrorSound?.();
                this.isError = true;
                this.feedback = 'Gagal terhubung ke server.';
            } finally {
                this.submitting = false;
            }
        },
    }));
});
</script>
@endpush
@endsection

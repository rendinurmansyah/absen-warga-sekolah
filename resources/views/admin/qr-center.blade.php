@extends('layouts.app')

@section('title', 'Pusat Cetak Barcode QR')

@section('content')
<style>
@media print {
    @page {
        size: A4 portrait;
        margin: 10mm;
    }

    body[data-print-target="gate"] .print-section:not(.print-gate),
    body[data-print-target="out-permit"] .print-section:not(.print-out-permit),
    body[data-print-target="rooms"] .print-section:not(.print-rooms),
    body[data-print-target="single-room"] .print-section:not(.print-rooms),
    body[data-print-target="users"] .print-section:not(.print-users),
    body[data-print-target="single-user"] .print-section:not(.print-users) {
        display: none !important;
    }

    /* Poster A4 Penuh untuk QR Utama & QR Ruangan */
    .a4-poster-page {
        width: 190mm !important;
        min-height: 270mm !important;
        margin: 0 auto !important;
        padding: 18mm 14mm !important;
        border: 2px solid #0f172a !important;
        border-radius: 16px !important;
        box-shadow: none !important;
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: center !important;
        text-align: center !important;
        page-break-after: always !important;
        break-after: page !important;
        break-inside: avoid !important;
    }

    .a4-poster-page:last-child {
        page-break-after: auto !important;
        break-after: auto !important;
    }

    .a4-qr-box {
        width: 132mm !important;
        height: 132mm !important;
        padding: 6mm !important;
        border: 3px solid #0f172a !important;
        border-radius: 14px !important;
        margin: 8mm auto !important;
    }

    .a4-poster-title {
        font-size: 24pt !important;
        line-height: 1.2 !important;
    }

    .a4-poster-subtitle {
        font-size: 14pt !important;
    }

    .a4-poster-note {
        font-size: 11pt !important;
        max-width: 145mm !important;
    }

    /* Grid & Ukuran Standar ID Card (CR80: 85.6mm x 54mm) */
    .idcard-grid {
        display: grid !important;
        grid-template-columns: repeat(2, 85.6mm) !important;
        gap: 6mm !important;
        justify-content: center !important;
    }

    .idcard-item {
        width: 85.6mm !important;
        height: 54mm !important;
        padding: 3.5mm !important;
        border: 1px dashed #64748b !important;
        border-radius: 4mm !important;
        box-shadow: none !important;
        break-inside: avoid !important;
        page-break-inside: avoid !important;
        overflow: hidden !important;
    }

    .idcard-qr-box {
        width: 28mm !important;
        height: 28mm !important;
        padding: 1.5mm !important;
    }
}
</style>

<div class="space-y-8" x-data="qrPrintManager()">
    {{-- Header Informasi & Tab Navigasi Layar --}}
    <section class="no-print rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-3">
        <div>
            <h1 class="text-lg font-extrabold text-slate-900">Pusat Generate &amp; Cetak QR Code</h1>
            <p class="text-xs text-slate-500">
                Cetak dipisah per bagian: <strong>QR Utama &amp; QR Ruangan</strong> dicetak besar ukuran <strong>A4 (1 QR per halaman)</strong>, sedangkan <strong>QR Login User</strong> dicetak seukuran <strong>ID Card (85.6 &times; 54 mm)</strong>.
            </p>
        </div>

        <div class="flex flex-wrap gap-2 text-xs font-bold">
            <a href="#section-gate" class="px-3.5 py-2 rounded-xl bg-blue-50 text-blue-700 hover:bg-blue-100">1. QR Utama (A4)</a>
            <a href="#section-out-permit" class="px-3.5 py-2 rounded-xl bg-amber-50 text-amber-800 hover:bg-amber-100">2. QR Izin Keluar / Belajar Luar (A4)</a>
            <a href="#section-rooms" class="px-3.5 py-2 rounded-xl bg-emerald-50 text-emerald-700 hover:bg-emerald-100">3. QR Ruangan (A4)</a>
            <a href="#section-users" class="px-3.5 py-2 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-100">4. QR Login ID Card</a>
        </div>
    </section>

    {{-- 1. QR STATIS ABSENSI UTAMA (UKURAN A4) --}}
    <section id="section-gate" class="print-section print-gate space-y-3">
        <div class="no-print flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">1. QR Statis Utama (Absensi Masuk &amp; Pulang)</h2>
                <p class="text-xs text-slate-500">Format cetak: 1 halaman penuh ukuran <strong>A4</strong> untuk ditempel di gerbang atau pos piket.</p>
            </div>
            <button type="button" @click="printSection('gate')" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow-sm">
                Cetak QR Utama (Ukuran A4)
            </button>
        </div>

        <div class="a4-poster-page rounded-3xl bg-white shadow-sm border border-slate-200 p-6 flex flex-col sm:flex-row items-center gap-6">
            <div class="hidden print:block text-xs font-bold uppercase tracking-widest text-blue-700 mb-2">
                {{ $schoolName }}
            </div>

            <div class="a4-qr-box w-52 h-52 p-3 bg-white border-2 border-slate-900 rounded-2xl shrink-0">
                {!! $gateQrSvg !!}
            </div>

            <div class="space-y-2 text-center sm:text-left print:text-center min-w-0 flex-1">
                <span class="px-3 py-1 rounded-full bg-blue-100 text-blue-700 text-xs font-bold inline-block">QR Statis Utama &bull; Ukuran A4</span>
                <h3 class="a4-poster-title text-xl font-extrabold text-slate-900">ABSENSI MASUK &amp; PULANG</h3>
                <p class="a4-poster-subtitle text-sm font-bold text-slate-700">{{ $schoolName }}</p>
                <p class="a4-poster-note text-xs text-slate-500">
                    Scan QR ini melalui aplikasi Absensi Warga Sekolah saat datang (Masuk) dan sebelum pulang (Maksimal 2x scan per hari).
                </p>
                <div class="no-print pt-1">
                    <input type="text" readonly value="{{ $gatePayload }}" onclick="this.select()" class="w-full rounded-xl bg-slate-100 border border-slate-200 px-3 py-1.5 text-[11px] font-mono text-slate-600">
                </div>
            </div>
        </div>
    </section>

    {{-- 2. QR IZIN KELUAR SEKOLAH / PEMBELAJARAN DI LUAR SEKOLAH (UKURAN A4) --}}
    <section id="section-out-permit" class="print-section print-out-permit space-y-3">
        <div class="no-print flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">2. QR Izin Keluar Sekolah / Pembelajaran di Luar Sekolah</h2>
                <p class="text-xs text-slate-500">Khusus guru/staff keluar sementara atau mengajar di luar sekolah (<strong>BUKAN scan pulang</strong>). Format cetak: 1 halaman penuh ukuran <strong>A4</strong>.</p>
            </div>
            <button type="button" @click="printSection('out-permit')" class="px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold shadow-sm">
                Cetak QR Izin Keluar (Ukuran A4)
            </button>
        </div>

        <div class="a4-poster-page rounded-3xl bg-white shadow-sm border border-amber-200 p-6 flex flex-col sm:flex-row items-center gap-6">
            <div class="hidden print:block text-xs font-bold uppercase tracking-widest text-amber-700 mb-2">
                {{ $schoolName }}
            </div>

            <div class="a4-qr-box w-52 h-52 p-3 bg-white border-2 border-amber-700 rounded-2xl shrink-0">
                {!! $outPermitQrSvg !!}
            </div>

            <div class="space-y-2 text-center sm:text-left print:text-center min-w-0 flex-1">
                <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold inline-block">Bukan Scan Pulang &bull; Ukuran A4</span>
                <h3 class="a4-poster-title text-xl font-extrabold text-slate-900">IZIN KELUAR &amp; PEMBELAJARAN LUAR SEKOLAH</h3>
                <p class="a4-poster-subtitle text-sm font-bold text-slate-700">{{ $schoolName }}</p>
                <p class="a4-poster-note text-xs text-slate-500">
                    Scan QR ini saat izin meninggalkan area sekolah sementara atau melakukan pembelajaran di luar sekolah (tidak terhitung absen pulang). Scan kembali saat tiba kembali di sekolah.
                </p>
                <div class="no-print pt-1">
                    <input type="text" readonly value="{{ $outPermitPayload }}" onclick="this.select()" class="w-full rounded-xl bg-amber-50 border border-amber-200 px-3 py-1.5 text-[11px] font-mono text-amber-900">
                </div>
            </div>
        </div>
    </section>

    {{-- 3. QR STATIS TIAP RUANGAN (UKURAN A4 PER RUANGAN) --}}
    <section id="section-rooms" class="print-section print-rooms space-y-4">
        <div class="no-print flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">3. QR Code Statis Ruangan ({{ $roomQrs->count() }})</h2>
                <p class="text-xs text-slate-500">Format cetak: <strong>1 Ruangan = 1 Halaman A4</strong> besar agar mudah di-scan dari dalam kelas/lab.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select x-model="buildingFilter" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
                    <option value="">Semua Gedung</option>
                    @foreach($buildings as $building)
                        <option value="{{ $building->id }}">{{ $building->name }}</option>
                    @endforeach
                </select>
                <button type="button" @click="printRooms()" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-sm">
                    Cetak QR Ruangan (Ukuran A4)
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 print:block">
            @foreach($roomQrs as $item)
                @php $roomId = $item['room']->id; $bId = $item['room']->building_id; @endphp
                <div x-show="shouldShowRoom({{ $roomId }}, {{ $bId }})"
                     class="a4-poster-page rounded-3xl bg-white border border-slate-200 p-4 flex flex-col items-center text-center gap-2.5">
                    <span class="a4-poster-subtitle text-xs font-bold text-blue-700 uppercase tracking-wide">
                        {{ $schoolName }} &bull; {{ $item['room']->building?->name }} &bull; Lantai {{ $item['room']->floor }}
                    </span>

                    <div class="a4-qr-box w-44 h-44 p-2.5 bg-white border-2 border-slate-900 rounded-2xl">
                        {!! $item['svg'] !!}
                    </div>

                    <p class="a4-poster-title text-base font-extrabold text-slate-900">{{ $item['room']->name }}</p>
                    <p class="a4-poster-subtitle text-xs font-mono font-bold text-slate-600">Kode Ruangan: {{ $item['room']->code }}</p>
                    <p class="hidden print:block a4-poster-note text-slate-500 mt-2">
                        Scan QR ini saat <strong>Masuk Ruangan</strong> (mengaktifkan timer &amp; GPS) dan scan kembali saat <strong>Keluar Ruangan</strong>.
                    </p>

                    <div class="no-print w-full space-y-2 pt-1">
                        <input type="text" readonly value="{{ $item['payload'] }}" onclick="this.select()" class="w-full rounded-lg bg-slate-50 border border-slate-200 px-2 py-1 text-[10px] font-mono text-slate-500">
                        <button type="button" @click="printSingleRoom({{ $roomId }})" class="w-full py-1.5 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold">
                            Cetak Ruangan Ini (A4)
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 4. KARTU QR LOGIN TERENKRIPSI PER PENGGUNA (UKURAN ID CARD CR80) --}}
    <section id="section-users" class="print-section print-users space-y-4">
        <div class="no-print flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">4. Kartu Login QR Warga Sekolah ({{ $userQrs->count() }})</h2>
                <p class="text-xs text-slate-500">Format cetak: ukuran standar <strong>ID Card (85.6 &times; 54 mm)</strong> siap potong &amp; laminating.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select x-model="roleFilter" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
                    <option value="">Semua Role</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->value }}">{{ $role->label() }}</option>
                    @endforeach
                </select>
                <select x-model="unitFilter" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
                    <option value="">Semua Unit</option>
                    @foreach($units as $unit)
                        <option value="{{ $unit->value }}">{{ $unit->label() }}</option>
                    @endforeach
                </select>
                <button type="button" @click="printUsers()" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold shadow-sm">
                    Cetak Kartu Login (Ukuran ID Card)
                </button>
            </div>
        </div>

        <div class="idcard-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($userQrs as $item)
                @php
                    $uId = $item['user']->id;
                    $uRole = $item['user']->role->value;
                    $uUnit = $item['user']->unit?->value ?? '';
                @endphp
                <div x-show="shouldShowUser({{ $uId }}, @js($uRole), @js($uUnit))"
                     class="idcard-item rounded-2xl bg-white border border-slate-200 p-3.5 flex flex-col justify-between gap-2 shadow-xs">
                    {{-- Header Strip Kartu ID --}}
                    <div class="flex items-center justify-between border-b border-slate-200 pb-1.5">
                        <span class="text-[9px] font-extrabold uppercase tracking-wide text-blue-800 truncate">{{ $item['user']->unit?->label() ?? $schoolName }}</span>
                        <span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800 text-[8.5px] font-extrabold uppercase shrink-0">{{ $item['user']->role->label() }}</span>
                    </div>

                    {{-- Isi Kartu: Foto/Info + QR Login --}}
                    <div class="flex items-center gap-2.5 flex-1 min-h-0">
                        <div class="idcard-qr-box w-24 h-24 p-1 bg-white border border-slate-300 rounded-lg shrink-0">
                            {!! $item['svg'] !!}
                        </div>

                        <div class="min-w-0 flex-1 space-y-0.5">
                            <div class="flex items-center gap-1.5">
                                <img src="{{ $item['user']->avatar_url }}" alt="{{ $item['user']->name }}" class="w-7 h-7 rounded-full object-cover border border-slate-200 shrink-0">
                                <p class="text-[11px] font-extrabold text-slate-900 leading-tight line-clamp-2">{{ $item['user']->name }}</p>
                            </div>
                            <p class="text-[9.5px] font-semibold text-indigo-700 truncate">{{ $item['user']->position ?? 'Warga Sekolah' }}</p>
                            <p class="text-[9px] font-mono text-slate-500 truncate">NUPTK: {{ $item['user']->nip ?? '-' }}</p>
                            <p class="text-[8px] text-slate-400">QR Login Terenkripsi &bull; v{{ $item['user']->token_version }}</p>
                        </div>
                    </div>

                    <div class="no-print space-y-1.5 pt-1 border-t border-slate-100">
                        <input type="text" readonly value="{{ $item['payload'] }}" onclick="this.select()" class="w-full rounded-lg bg-slate-50 border border-slate-200 px-2 py-1 text-[10px] font-mono text-slate-500">
                        <button type="button" @click="printSingleUser({{ $uId }})" class="w-full py-1.5 px-3 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-800 text-xs font-bold">
                            Cetak ID Card Ini
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</div>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('qrPrintManager', () => ({
        buildingFilter: '',
        roleFilter: '',
        unitFilter: '',
        activeSingleRoomId: null,
        activeSingleUserId: null,

        init() {
            window.addEventListener('afterprint', () => {
                delete document.body.dataset.printTarget;
                this.activeSingleRoomId = null;
                this.activeSingleUserId = null;
            });
        },

        shouldShowRoom(roomId, buildingId) {
            if (this.activeSingleRoomId !== null) {
                return Number(this.activeSingleRoomId) === Number(roomId);
            }
            if (this.buildingFilter !== '') {
                return Number(this.buildingFilter) === Number(buildingId);
            }
            return true;
        },

        shouldShowUser(userId, role, unit = '') {
            if (this.activeSingleUserId !== null) {
                return Number(this.activeSingleUserId) === Number(userId);
            }
            if (this.roleFilter !== '' && this.roleFilter !== role) {
                return false;
            }
            if (this.unitFilter !== '' && this.unitFilter !== unit) {
                return false;
            }
            return true;
        },

        printSection(target) {
            this.activeSingleRoomId = null;
            this.activeSingleUserId = null;
            document.body.dataset.printTarget = target;
            this.$nextTick(() => window.print());
        },

        printRooms() {
            this.activeSingleRoomId = null;
            document.body.dataset.printTarget = 'rooms';
            this.$nextTick(() => window.print());
        },

        printSingleRoom(roomId) {
            this.activeSingleRoomId = roomId;
            document.body.dataset.printTarget = 'single-room';
            this.$nextTick(() => window.print());
        },

        printUsers() {
            this.activeSingleUserId = null;
            document.body.dataset.printTarget = 'users';
            this.$nextTick(() => window.print());
        },

        printSingleUser(userId) {
            this.activeSingleUserId = userId;
            document.body.dataset.printTarget = 'single-user';
            this.$nextTick(() => window.print());
        },
    }));
});
</script>
@endpush
@endsection

@extends('layouts.app')

@section('title', 'Pusat Cetak Barcode QR')

@section('content')
<div class="space-y-6">
    <section class="no-print rounded-3xl bg-white shadow-sm border border-slate-200 p-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-slate-900">Pusat Generate &amp; Cetak QR Code</h1>
            <p class="text-xs text-slate-500">Semua QR dienkripsi menggunakan kunci server. Cetak untuk ditempel di gerbang, ruangan, atau kartu ID warga sekolah.</p>
        </div>
        <button type="button" onclick="window.print()" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow-sm">
            Cetak Semua QR
        </button>
    </section>

    {{-- 1. QR STATIS ABSENSI GERBANG / PIKET --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-6 flex flex-col sm:flex-row items-center gap-6">
        <div class="p-3 bg-white border-2 border-slate-900 rounded-2xl shrink-0">
            {!! $gateQrSvg !!}
        </div>
        <div class="space-y-2 text-center sm:text-left min-w-0 flex-1">
            <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-700 text-xs font-bold">QR Statis Utama</span>
            <h2 class="text-xl font-extrabold text-slate-900">QR Absensi Masuk &amp; Pulang &mdash; {{ $schoolName }}</h2>
            <p class="text-xs text-slate-500">Cetak dan tempel di gerbang atau pos piket. Guru &amp; Staff meng-scan QR ini maksimal 2x sehari (Masuk &amp; Pulang).</p>
            <div class="no-print pt-1">
                <input type="text" readonly value="{{ $gatePayload }}" onclick="this.select()" class="w-full rounded-xl bg-slate-100 border border-slate-200 px-3 py-1.5 text-[11px] font-mono text-slate-600">
            </div>
        </div>
    </section>

    {{-- 2. QR STATIS TIAP RUANGAN --}}
    <section class="space-y-3">
        <h2 class="text-base font-extrabold text-slate-900">QR Code Statis Ruangan ({{ $roomQrs->count() }})</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($roomQrs as $item)
                <div class="rounded-3xl bg-white border border-slate-200 p-4 flex flex-col items-center text-center gap-2 break-inside-avoid">
                    <span class="text-[11px] font-bold text-blue-700">{{ $item['room']->building?->name }} &bull; Lt. {{ $item['room']->floor }}</span>
                    <div class="p-2 bg-white border border-slate-200 rounded-xl">
                        {!! $item['svg'] !!}
                    </div>
                    <p class="text-sm font-extrabold text-slate-900">{{ $item['room']->name }}</p>
                    <p class="text-xs font-mono text-slate-500">Kode: {{ $item['room']->code }}</p>
                    <input type="text" readonly value="{{ $item['payload'] }}" onclick="this.select()" class="no-print w-full rounded-lg bg-slate-50 border border-slate-200 px-2 py-1 text-[10px] font-mono text-slate-500">
                </div>
            @endforeach
        </div>
    </section>

    {{-- 3. KARTU QR LOGIN TERENKRIPSI PER PENGGUNA --}}
    <section class="space-y-3">
        <h2 class="text-base font-extrabold text-slate-900">Kartu Login QR Terenkripsi Warga Sekolah ({{ $userQrs->count() }})</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($userQrs as $item)
                <div class="rounded-3xl bg-white border border-slate-200 p-4 flex items-center gap-3.5 break-inside-avoid">
                    <div class="p-1.5 bg-white border border-slate-200 rounded-xl shrink-0">
                        {!! $item['svg'] !!}
                    </div>
                    <div class="min-w-0 flex-1 space-y-1">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700">{{ $item['user']->role->label() }}</span>
                        <p class="text-sm font-extrabold text-slate-900 truncate">{{ $item['user']->name }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ $item['user']->position ?? '-' }}</p>
                        <p class="text-[10px] font-mono text-slate-400">NUPTK: {{ $item['user']->nip ?? '-' }} &bull; v{{ $item['user']->token_version }}</p>
                        <input type="text" readonly value="{{ $item['payload'] }}" onclick="this.select()" class="no-print w-full rounded-lg bg-slate-50 border border-slate-200 px-2 py-1 text-[10px] font-mono text-slate-500">
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection

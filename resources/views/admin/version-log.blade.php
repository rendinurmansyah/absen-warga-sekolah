@extends('layouts.app')

@section('title', 'Log Versi Aplikasi')

@section('content')
<div class="space-y-4">
    <section class="rounded-3xl bg-gradient-to-r from-[#4f6885] to-[#637c96] text-white p-5 shadow-md flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-[11px] uppercase tracking-wider text-[#d9e5f2] font-bold">Catatan Rilis Sistem</p>
            <h1 class="text-xl font-extrabold mt-0.5">Log Versi Aplikasi</h1>
            <p class="text-xs text-[#e5ebf2] mt-0.5">Riwayat pembaruan fitur, perbaikan, dan sinkronisasi sistem.</p>
        </div>
        <span class="px-4 py-2 rounded-2xl bg-white/15 border border-white/25 text-[#eef7f2] font-mono text-sm font-extrabold">
            Versi Aktif: {{ $currentVersion }}
        </span>
    </section>

    <section class="space-y-3">
        @foreach($history as $release)
            <div class="rounded-3xl border {{ $loop->first ? 'border-blue-300 bg-blue-50/50' : 'border-slate-200 bg-white' }} p-5 shadow-sm space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="font-mono text-xs font-extrabold px-2.5 py-1 rounded-xl {{ $loop->first ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-800' }}">
                            {{ $release['version'] }}
                        </span>
                        <h2 class="text-sm font-extrabold text-slate-900">{{ $release['title'] }}</h2>
                    </div>
                    <span class="text-xs text-slate-400 font-medium">{{ $release['date'] }}</span>
                </div>
                <ul class="list-disc list-inside text-xs text-slate-600 space-y-1 pl-1">
                    @foreach($release['items'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </section>
</div>
@endsection

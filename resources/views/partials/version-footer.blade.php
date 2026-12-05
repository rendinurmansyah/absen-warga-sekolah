@php
    $isDark = $dark ?? false;
    $currentVersion = config('version.current', 'v1.4.0');
    $history = config('version.history', []);
@endphp

<footer x-data="{ openVersionLog: false }" class="no-print mt-8 pt-4 border-t {{ $isDark ? 'border-slate-800 text-slate-400' : 'border-slate-200 text-slate-500' }} text-xs">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <span>&copy; {{ date('Y') }} {{ $globalSchoolName ?? ($schoolName ?? config('app.name')) }}</span>
        <button type="button"
                @click="openVersionLog = true"
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-semibold transition {{ $isDark ? 'bg-slate-800/90 hover:bg-slate-700 text-slate-200 border border-slate-700' : 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 shadow-xs' }}">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
            <span class="font-mono font-bold">{{ $currentVersion }}</span>
            <span>&bull; Log Versi</span>
        </button>
    </div>

    {{-- Modal Riwayat Log Versi --}}
    <div x-show="openVersionLog"
         x-cloak
         @keydown.escape.window="openVersionLog = false"
         @click.self="openVersionLog = false"
         class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4 text-left">
        <div class="bg-white text-slate-800 rounded-3xl max-w-lg w-full shadow-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-blue-300 font-bold">Catatan Rilis Aplikasi</p>
                    <h3 class="text-base font-extrabold">Log Versi &mdash; {{ $currentVersion }}</h3>
                </div>
                <button type="button" @click="openVersionLog = false" class="px-3 py-1 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold">
                    Tutup
                </button>
            </div>

            <div class="p-5 max-h-[70vh] overflow-y-auto space-y-4">
                @foreach($history as $release)
                    <div class="rounded-2xl border {{ $loop->first ? 'border-blue-200 bg-blue-50/50' : 'border-slate-100 bg-slate-50/70' }} p-3.5 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-extrabold px-2 py-0.5 rounded-lg {{ $loop->first ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-700' }}">
                                {{ $release['version'] }}
                            </span>
                            <span class="text-[11px] text-slate-400 font-medium">{{ $release['date'] }}</span>
                        </div>
                        <p class="text-xs font-extrabold text-slate-900">{{ $release['title'] }}</p>
                        <ul class="list-disc list-inside text-xs text-slate-600 space-y-1">
                            @foreach($release['items'] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</footer>

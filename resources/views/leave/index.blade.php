@extends('layouts.app')

@section('title', 'Lapor Tidak Masuk & Chat WhatsApp')

@section('content')
@php
    $directWaText = "Assalamu'alaikum, saya {$user->name} ({$user->role->label()}) izin tidak masuk pada " . today()->format('d/m/Y') . ". Mohon konfirmasinya. - {$schoolName}";
@endphp
<div class="space-y-4" x-data="{
    contacts: @js($waContacts),
    selectedIdx: 0,
    get activeContact() {
        return this.contacts[this.selectedIdx] || this.contacts[0] || { label: 'Admin / Piket Sekolah', wa_number: '{{ $waNumber }}', number: '{{ $waNumber }}', note: '' };
    },
    buildWaUrl(text) {
        return 'https://wa.me/' + this.activeContact.wa_number + '?text=' + encodeURIComponent(text || '');
    }
}">
    {{-- Form Lapor Ketidakhadiran --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
        <div>
            <h1 class="text-lg font-extrabold text-slate-900">Lapor Tidak Masuk / Izin</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Simpan laporan ke sistem sekolah lalu pilih nomor kontak piket / kurikulum / TU tujuan untuk chat via WhatsApp.
            </p>
        </div>

        {{-- Pilihan Nomor Kontak WhatsApp Tujuan --}}
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-3.5 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs font-extrabold text-emerald-950">Pilih Kontak Chat WhatsApp Tujuan</p>
                <span class="text-[11px] font-semibold text-emerald-700" x-text="'Tujuan aktif: ' + activeContact.label + ' (' + activeContact.number + ')'"></span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                <template x-for="(contact, idx) in contacts" :key="'wa-' + idx">
                    <button type="button"
                            @click="selectedIdx = idx"
                            class="text-left rounded-xl border px-3 py-2 transition flex items-start justify-between gap-2"
                            :class="selectedIdx === idx ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:border-emerald-400'">
                        <div class="min-w-0">
                            <p class="text-xs font-bold truncate" x-text="contact.label"></p>
                            <p class="text-[11px] truncate" :class="selectedIdx === idx ? 'text-emerald-100' : 'text-slate-500'" x-text="contact.number + (contact.note ? ' • ' + contact.note : '')"></p>
                        </div>
                        <span x-show="idx === 0" class="px-1.5 py-0.5 rounded text-[9px] font-bold shrink-0"
                              :class="selectedIdx === idx ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-700'">Utama</span>
                    </button>
                </template>
            </div>
        </div>

        <form method="POST" action="{{ route('leave.store') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal</label>
                    <input type="date" name="date" value="{{ old('date', today()->toDateString()) }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Keterangan</label>
                    <select name="type" required class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                        @foreach($leaveTypes as $type)
                            <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Alasan / Keterangan Lengkap</label>
                <textarea name="reason" rows="3" required placeholder="Contoh: Sedang sakit demam, tugas kelas dititipkan..." class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">{{ old('reason') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Lampiran Surat / Bukti (Opsional)</label>
                <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-slate-100 file:font-semibold">
            </div>

            <div class="flex flex-col sm:flex-row gap-2.5 pt-1">
                <button type="submit" class="flex-1 py-3 px-4 rounded-2xl bg-blue-600 hover:bg-blue-500 text-white text-sm font-bold shadow-sm">
                    Simpan Laporan Izin
                </button>
                <a href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode($directWaText) }}"
                   data-wa-text="{{ $directWaText }}"
                   :href="buildWaUrl($el.dataset.waText)"
                   target="_blank" rel="noopener"
                   class="py-3 px-4 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-bold text-center shadow-sm">
                    Chat WhatsApp (<span x-text="activeContact.label">Admin</span>)
                </a>
            </div>
        </form>
    </section>

    {{-- Riwayat Laporan & Tombol WA Per Laporan --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5">
        <h2 class="text-sm font-extrabold text-slate-900 mb-3">Riwayat Laporan Saya</h2>
        <div class="space-y-2.5">
            @forelse($reports as $report)
                @php
                    $waText = "Halo Admin/Piket {$schoolName},\n"
                        . "Saya *{$user->name}* (NUPTK: " . ($user->nip ?? '-') . ") mengajukan laporan tidak masuk:\n"
                        . "- Tanggal: " . $report->date?->format('d/m/Y') . "\n"
                        . "- Jenis: " . $report->type->label() . "\n"
                        . "- Alasan: {$report->reason}";
                    $waUrl = 'https://wa.me/' . $waNumber . '?text=' . rawurlencode($waText);
                @endphp
                <div class="rounded-2xl border {{ session('last_leave_id') === $report->id ? 'border-emerald-400 bg-emerald-50/60' : 'border-slate-100 bg-slate-50/70' }} p-3.5 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">{{ $report->type->label() }}</span>
                            <span class="text-xs font-bold text-slate-700 ml-1.5">{{ $report->date?->translatedFormat('d M Y') }}</span>
                            <p class="text-xs text-slate-700 mt-1.5">{{ $report->reason }}</p>
                        </div>
                        <a href="{{ $waUrl }}"
                           data-wa-text="{{ $waText }}"
                           :href="buildWaUrl($el.dataset.waText)"
                           target="_blank" rel="noopener"
                           onclick="fetch('{{ route('leave.wa-sent', $report) }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } })"
                           class="px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shrink-0">
                            Kirim WA
                        </a>
                    </div>
                    <p class="text-[11px] text-slate-400">
                        Status WA: {{ $report->wa_sent_at ? 'Dikirim ' . $report->wa_sent_at->format('d/m H:i') : 'Belum dikirim via tombol WA' }}
                    </p>
                </div>
            @empty
                <p class="text-xs text-slate-500">Belum ada laporan ketidakhadiran.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection

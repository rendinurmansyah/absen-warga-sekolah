@extends('layouts.app')

@section('title', 'Lapor Izin & Pulang Lebih Awal')

@section('content')
@php
    $directWaText = "Assalamu'alaikum, saya {$user->name} ({$user->role->label()}) izin tidak masuk pada " . today()->format('d/m/Y') . ". Mohon konfirmasinya. - {$schoolName}";
    $canSubmitEarlyCheckout = $todayAttendance
        && $todayAttendance->check_in_at
        && $todayAttendance->check_out_at === null
        && (int) $todayAttendance->scan_count < 2;
    $defaultTab = (request()->query('tab') === 'pulang-awal'
        || old('form_tab') === 'pulang-awal'
        || $errors->has('early_checkout')
        || $errors->has('reason_type'))
        ? 'pulang-awal'
        : 'tidak-masuk';
    $oldLeaveReason = old('form_tab') !== 'pulang-awal' ? old('reason') : '';
    $oldEarlyReason = old('form_tab') === 'pulang-awal' ? old('reason') : '';
@endphp
<div class="space-y-4" x-data="{
    tab: @js($defaultTab),
    contacts: @js($waContacts),
    selectedIdx: 0,
    get activeContact() {
        return this.contacts[this.selectedIdx] || this.contacts[0] || { label: 'Admin / Piket Sekolah', wa_number: '{{ $waNumber }}', number: '{{ $waNumber }}', note: '' };
    },
    buildWaUrl(text) {
        return 'https://wa.me/' + this.activeContact.wa_number + '?text=' + encodeURIComponent(text || '');
    }
}">
    {{-- Header Menu Lapor + Switcher Tab --}}
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-lg font-extrabold text-slate-900">Menu Lapor &amp; Pengajuan Izin</h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Pilih jenis laporan: <strong>Tidak Masuk</strong> (izin/sakit/dinas seharian) atau <strong>Izin Pulang Lebih Awal</strong> (setelah absen masuk dengan persetujuan Kurikulum / Staf Kepegawaian).
                </p>
            </div>
        </div>

        {{-- Tab Switcher --}}
        <div class="grid grid-cols-2 gap-2 p-1 rounded-2xl bg-slate-100 border border-slate-200/80 text-xs font-bold">
            <button type="button"
                    @click="tab = 'tidak-masuk'"
                    class="py-2.5 px-3 rounded-xl transition flex items-center justify-center gap-1.5"
                    :class="tab === 'tidak-masuk' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800'">
                <span>Lapor Tidak Masuk</span>
            </button>
            <button type="button"
                    @click="tab = 'pulang-awal'"
                    class="py-2.5 px-3 rounded-xl transition flex items-center justify-center gap-1.5"
                    :class="tab === 'pulang-awal' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800'">
                <span>Izin Pulang Lebih Awal</span>
                @if($todayEarlyCheckout)
                    <span class="px-2 py-0.5 rounded-full text-[10px] {{ $todayEarlyCheckout->status->badgeClass() }}">
                        {{ $todayEarlyCheckout->status === \App\Enums\EarlyCheckoutStatus::Pending ? 'Pending' : ($todayEarlyCheckout->status === \App\Enums\EarlyCheckoutStatus::Approved ? 'Disetujui' : 'Ditolak') }}
                    </span>
                @elseif($canSubmitEarlyCheckout)
                    <span class="w-2 h-2 rounded-full bg-amber-500" title="Sudah absen masuk - siap diajukan"></span>
                @endif
            </button>
        </div>

        {{-- Pilihan Nomor Kontak WhatsApp Tujuan (Berlaku untuk Lapor Tidak Masuk & Izin Pulang Awal) --}}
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
    </section>

    {{-- TAB 1: FORM LAPOR TIDAK MASUK + RIWAYAT --}}
    <div x-show="tab === 'tidak-masuk'" class="space-y-4">
        <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Form Lapor Tidak Masuk / Izin Seharian</h2>
                <p class="text-xs text-slate-500 mt-0.5">Simpan laporan ketidakhadiran ke sistem lalu konfirmasi lewat WhatsApp ke kontak tujuan terpilih.</p>
            </div>

            <form method="POST" action="{{ route('leave.store') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <input type="hidden" name="form_tab" value="tidak-masuk">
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
                    <textarea name="reason" rows="3" required placeholder="Contoh: Sedang sakit demam, tugas kelas dititipkan..." class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">{{ $oldLeaveReason }}</textarea>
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

        {{-- Riwayat Laporan Tidak Masuk --}}
        <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5">
            <h2 class="text-sm font-extrabold text-slate-900 mb-3">Riwayat Laporan Tidak Masuk</h2>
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

    {{-- TAB 2: FORM & STATUS IZIN PULANG LEBIH AWAL --}}
    <div x-show="tab === 'pulang-awal'" x-cloak class="space-y-4">
        <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Pengajuan Izin Pulang Lebih Awal</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Berlaku untuk Guru (GTY/GTT) &amp; Staff yang sudah absen masuk. Setelah disetujui Kurikulum / Staf Kepegawaian, Anda tetap wajib scan QR Gerbang Pulang di menu Absen.
                    </p>
                </div>
                <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-700 text-[11px] font-bold">
                    {{ today()->translatedFormat('l, d M Y') }}
                </span>
            </div>

            @if($todayEarlyCheckout && $todayEarlyCheckout->status === \App\Enums\EarlyCheckoutStatus::Approved)
                <div class="rounded-2xl bg-emerald-50 border border-emerald-300 p-4 text-xs text-emerald-950 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-extrabold">Izin Pulang Lebih Awal DISETUJUI</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-200/70 font-bold text-[11px]">{{ $todayEarlyCheckout->reason_type->label() }}</span>
                    </div>
                    <p>Disetujui oleh <strong>{{ $todayEarlyCheckout->reviewer?->name ?? 'Kurikulum / Kepegawaian' }}</strong>{{ $todayEarlyCheckout->review_note ? ' (' . $todayEarlyCheckout->review_note . ')' : '' }}.</p>
                    @if($todayEarlyCheckout->checked_out_at)
                        <p class="font-bold text-emerald-800">Anda sudah menyelesaikan scan QR pulang pada pukul {{ $todayEarlyCheckout->checked_out_at->format('H:i') }}.</p>
                    @else
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <p class="font-bold text-emerald-800">Langkah terakhir: Scan QR Gerbang Pulang dengan GPS aktif.</p>
                            <a href="{{ route('attendance.index') }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold">
                                Buka Scan Absen Pulang &rarr;
                            </a>
                        </div>
                    @endif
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
                        <a href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode($earlyWaText) }}"
                           data-wa-text="{{ $earlyWaText }}"
                           :href="buildWaUrl($el.dataset.waText)"
                           target="_blank" rel="noopener"
                           class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold">
                            Kabari via WhatsApp (<span x-text="activeContact.label">Admin</span>)
                        </a>
                        <form method="POST" action="{{ route('early-checkout.cancel', $todayEarlyCheckout) }}" onsubmit="return confirm('Batalkan pengajuan izin pulang lebih awal ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 font-bold">
                                Batalkan Pengajuan
                            </button>
                        </form>
                    </div>
                </div>
            @elseif($todayEarlyCheckout && $todayEarlyCheckout->status === \App\Enums\EarlyCheckoutStatus::Rejected)
                <div class="rounded-2xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-900 space-y-1">
                    <p class="font-extrabold">Pengajuan Sebelumnya Ditolak ({{ $todayEarlyCheckout->reviewer?->name ?? 'Peninjau' }})</p>
                    <p>Catatan: {{ $todayEarlyCheckout->review_note ?? '-' }}. Anda dapat mengajukan ulang di formulir di bawah ini bila diperlukan.</p>
                </div>
            @endif

            @if($canSubmitEarlyCheckout && (! $todayEarlyCheckout || $todayEarlyCheckout->status === \App\Enums\EarlyCheckoutStatus::Rejected))
                <form method="POST" action="{{ route('early-checkout.store') }}" enctype="multipart/form-data" class="space-y-3 text-xs pt-1">
                    @csrf
                    <input type="hidden" name="form_tab" value="pulang-awal">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Kategori Izin</label>
                            <select name="reason_type" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm">
                                @foreach($earlyCheckoutReasonTypes as $rt)
                                    <option value="{{ $rt->value }}" @selected(old('reason_type') === $rt->value)>{{ $rt->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Lampiran Bukti (Opsional)</label>
                            <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-slate-100 file:font-semibold">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Alasan Pulang Lebih Awal *</label>
                        <textarea name="reason" rows="3" required placeholder="Contoh: Sakit demam mendadak, perlu istirahat di rumah atau urusan keluarga mendesak..." class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm">{{ $oldEarlyReason }}</textarea>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="w-full sm:w-auto px-5 py-3 rounded-2xl bg-amber-600 hover:bg-amber-500 text-white text-sm font-bold shadow-sm">
                            Kirim Pengajuan Persetujuan
                        </button>
                    </div>
                </form>
            @elseif(! $todayAttendance || ! $todayAttendance->check_in_at)
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 text-xs text-slate-700 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="font-bold text-slate-900">Belum Scan Absen Masuk Hari Ini</p>
                        <p class="text-slate-500">Form izin pulang lebih awal otomatis aktif setelah Anda melakukan scan absen masuk.</p>
                    </div>
                    <a href="{{ route('attendance.index') }}" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold shrink-0">
                        Ke Halaman Scan Absen
                    </a>
                </div>
            @elseif($todayAttendance->check_out_at !== null || (int) $todayAttendance->scan_count >= 2)
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 text-xs text-slate-600">
                    Absensi hari ini sudah selesai (scan masuk &amp; scan pulang telah tercatat).
                </div>
            @endif
        </section>

        {{-- Riwayat Izin Pulang Lebih Awal Saya --}}
        <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5">
            <h2 class="text-sm font-extrabold text-slate-900 mb-3">Riwayat Izin Pulang Lebih Awal Saya</h2>
            <div class="space-y-2.5">
                @forelse($earlyCheckoutHistory as $item)
                    <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-3.5 space-y-1 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $item->status->badgeClass() }}">{{ $item->status->label() }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-slate-200/70 text-slate-700 text-[11px] font-semibold">{{ $item->reason_type->label() }}</span>
                                <span class="font-bold text-slate-800">{{ $item->date?->translatedFormat('d M Y') }}</span>
                            </div>
                            @if($item->checked_out_at)
                                <span class="font-mono text-[11px] font-bold text-emerald-700">Scan Pulang {{ $item->checked_out_at->format('H:i') }}</span>
                            @endif
                        </div>
                        <p class="text-slate-700 pt-0.5">{{ $item->reason }}</p>
                        @if($item->reviewer)
                            <p class="text-[11px] text-slate-500">
                                Peninjau: {{ $item->reviewer->name }}{{ $item->review_note ? ' • "' . $item->review_note . '"' : '' }}
                            </p>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-slate-500">Belum ada riwayat pengajuan izin pulang lebih awal.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection

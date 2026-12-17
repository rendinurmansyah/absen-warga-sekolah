@php
    $canApprove = auth()->user()?->isAdmin() || auth()->user()?->isKurikulum() || auth()->user()?->isStafKepegawaian();
    $pendingCount = $requests->where('status', \App\Enums\EarlyCheckoutStatus::Pending)->count();
@endphp

<section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">Persetujuan Izin Pulang Lebih Awal</h2>
            <p class="text-[11px] text-slate-500">
                Pengajuan pulang lebih awal (sakit / urusan) dari guru atau staff. Setelah disetujui oleh <strong>Kurikulum / Staf Kepegawaian / Admin</strong>, pemohon wajib melakukan <strong>Scan QR Pulang</strong>.
            </p>
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $pendingCount > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600' }}">
            {{ $pendingCount }} Menunggu Approval
        </span>
    </div>

    <div class="space-y-2.5">
        @forelse($requests as $req)
            <div class="rounded-2xl border {{ $req->status === \App\Enums\EarlyCheckoutStatus::Pending ? 'border-amber-200 bg-amber-50/40' : 'border-slate-100 bg-slate-50/70' }} p-3.5 space-y-2.5 text-xs">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-extrabold text-slate-900">{{ $req->user?->name }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700">{{ $req->user?->role?->label() }}</span>
                            @if($req->user?->isGuruTidakTetap())
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">GTT</span>
                            @elseif($req->user?->isGuru())
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600">GTY</span>
                            @endif
                            @if($req->user?->unit)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">{{ $req->user->unit->shortLabel() }}</span>
                            @endif
                        </div>
                        <p class="text-slate-600">
                            <span class="font-bold text-slate-800">{{ $req->reason_type->label() }}</span>
                            &bull; {{ $req->date?->format('d/m/Y') }} ({{ $req->created_at?->format('H:i') }})
                            &mdash; {{ $req->reason }}
                        </p>
                        @if($req->attachment_path)
                            <a href="{{ route('media.public', ['path' => $req->attachment_path]) }}" target="_blank" rel="noopener" class="inline-block text-[11px] font-bold text-blue-600 hover:underline">
                                Lihat Lampiran Bukti &rarr;
                            </a>
                        @endif
                    </div>

                    <div class="text-right shrink-0 space-y-1">
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $req->status === \App\Enums\EarlyCheckoutStatus::Approved ? 'bg-emerald-100 text-emerald-800' : ($req->status === \App\Enums\EarlyCheckoutStatus::Rejected ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                            {{ $req->status->label() }}
                        </span>
                        @if($req->status === \App\Enums\EarlyCheckoutStatus::Approved)
                            <p class="text-[11px] font-semibold {{ $req->checked_out_at ? 'text-emerald-700' : 'text-blue-700' }}">
                                {{ $req->checked_out_at ? 'Sudah Scan Pulang ' . $req->checked_out_at->format('H:i') : 'Menunggu Scan QR Pulang' }}
                            </p>
                        @endif
                        @if($req->reviewer)
                            <p class="text-[10px] text-slate-500">Oleh {{ $req->reviewer->name }}{{ $req->review_note ? ' • ' . $req->review_note : '' }}</p>
                        @endif
                    </div>
                </div>

                @if($canApprove && $req->status === \App\Enums\EarlyCheckoutStatus::Pending)
                    <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-amber-200/70">
                        <form method="POST" action="{{ route('early-checkout.approve', $req) }}" class="inline-flex flex-wrap items-center gap-1.5">
                            @csrf
                            <input type="text" name="review_note" placeholder="Catatan approval (opsional)" maxlength="255" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] w-48">
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold">
                                Setujui (Approve)
                            </button>
                        </form>
                        <form method="POST" action="{{ route('early-checkout.reject', $req) }}" class="inline-flex items-center gap-1.5">
                            @csrf
                            <input type="hidden" name="review_note" value="Belum dapat disetujui">
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold">
                                Tolak
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <p class="text-xs text-slate-400">Belum ada pengajuan izin pulang lebih awal hari ini.</p>
        @endforelse
    </div>
</section>

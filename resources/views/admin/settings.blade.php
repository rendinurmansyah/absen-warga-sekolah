@extends('layouts.app')

@section('title', 'Pengaturan Sistem')

@section('content')
<div class="space-y-4">
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
        <div>
            <h1 class="text-lg font-extrabold text-slate-900">Pengaturan Sistem &amp; Jam Absensi</h1>
            <p class="text-xs text-slate-500">Atur rentang waktu scan masuk &amp; pulang, nomor WhatsApp tujuan laporan izin, dan koordinat sekolah.</p>
        </div>

        <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Sekolah</label>
                    <input type="text" name="school_name" value="{{ $settings['school_name'] ?? '' }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nomor WhatsApp Tujuan Laporan Izin</label>
                    <input type="text" name="wa_target_number" value="{{ $settings['wa_target_number'] ?? '' }}" required placeholder="6281234567890" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Sekolah</label>
                <input type="text" name="school_address" value="{{ $settings['school_address'] ?? '' }}" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 bg-slate-50 border border-slate-100 rounded-2xl p-4">
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Buka Scan Masuk</label>
                    <input type="time" name="check_in_start" value="{{ $settings['check_in_start'] ?? '06:00' }}" required class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Tutup Scan Masuk</label>
                    <input type="time" name="check_in_end" value="{{ $settings['check_in_end'] ?? '08:30' }}" required class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Batas Terlambat</label>
                    <input type="time" name="late_after" value="{{ $settings['late_after'] ?? '07:15' }}" required class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Buka Scan Pulang</label>
                    <input type="time" name="check_out_start" value="{{ $settings['check_out_start'] ?? '13:30' }}" required class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Tutup Scan Pulang</label>
                    <input type="time" name="check_out_end" value="{{ $settings['check_out_end'] ?? '17:30' }}" required class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Latitude Pusat Sekolah</label>
                    <input type="text" name="school_lat" value="{{ $settings['school_lat'] ?? '' }}" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Longitude Pusat Sekolah</label>
                    <input type="text" name="school_lng" value="{{ $settings['school_lng'] ?? '' }}" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
            </div>

            <label class="flex items-center gap-2 text-xs font-semibold text-amber-700">
                <input type="checkbox" name="regenerate_gate_qr" value="1" class="rounded border-slate-300">
                Regenerate QR Code Statis Gerbang Sekolah (QR lama tidak akan berlaku lagi)
            </label>

            <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-sm font-bold shadow-sm">
                Simpan Pengaturan
            </button>
        </form>
    </section>
</div>
@endsection

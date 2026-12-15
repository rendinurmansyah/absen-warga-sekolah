@extends('layouts.app')

@section('title', 'Pengaturan Sistem')

@section('content')
<div class="space-y-4">
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
        <div>
            <h1 class="text-lg font-extrabold text-slate-900">Pengaturan Sistem &amp; Jam Absensi</h1>
            <p class="text-xs text-slate-500">Atur identitas &amp; ikon aplikasi, rentang waktu scan masuk &amp; pulang, daftar kontak chat WhatsApp tujuan, dan koordinat sekolah.</p>
        </div>

        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div class="rounded-2xl border border-blue-200 bg-blue-50/40 p-4 space-y-3" x-data="{ previewUrl: @js($globalAppIconUrl ?? '/icons/icon-192.png') }">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Identitas &amp; Ikon Aplikasi</h2>
                    <p class="text-[11px] text-slate-500">Nama dan ikon ini tampil di sidebar, halaman login, halaman install PWA, favicon browser, dan shortcut home screen.</p>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    <div class="flex items-center gap-3 shrink-0">
                        <img :src="previewUrl" alt="Preview Ikon Aplikasi" class="w-16 h-16 rounded-2xl object-cover border border-slate-200 bg-white shadow-sm">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-slate-700">Ikon Aplikasi (PNG/JPG/WEBP, maks 2 MB)</label>
                            <input
                                type="file"
                                name="app_icon"
                                accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                @change="if ($event.target.files?.[0]) { previewUrl = URL.createObjectURL($event.target.files[0]); }"
                                class="block text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-600 file:text-white hover:file:bg-blue-500 cursor-pointer"
                            >
                            @if(!empty($settings['app_icon_path']))
                                <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-rose-700">
                                    <input type="checkbox" name="reset_app_icon" value="1" class="rounded border-slate-300">
                                    Kembalikan ke ikon bawaan
                                </label>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 flex-1">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Aplikasi</label>
                            <input type="text" name="app_name" value="{{ old('app_name', $settings['app_name'] ?? $globalAppName ?? '') }}" placeholder="Absensi Warga Sekolah" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pendek PWA (Opsional)</label>
                            <input type="text" name="app_short_name" value="{{ old('app_short_name', $settings['app_short_name'] ?? '') }}" placeholder="AbsenSekolah" maxlength="20" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Sekolah</label>
                <input type="text" name="school_name" value="{{ $settings['school_name'] ?? '' }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>

            <div class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-4 space-y-3" x-data="waContactsManager(@js(old('wa_contacts', $waContacts ?? [])))">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">Daftar Kontak Chat WhatsApp Tujuan</h2>
                        <p class="text-[11px] text-slate-500">Tambahkan dan atur beberapa nomor WhatsApp (Piket, Kurikulum, TU, Admin, Kepala Sekolah) yang dapat dipilih guru/staff saat mengirim izin.</p>
                    </div>
                    <button type="button" @click="addContact()" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-sm">
                        + Tambah Kontak WA
                    </button>
                </div>

                <div class="space-y-2.5">
                    <template x-for="(contact, idx) in contacts" :key="idx">
                        <div class="rounded-xl border border-emerald-200/80 bg-white p-3 space-y-2 shadow-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                          :class="idx === 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600'"
                                          x-text="idx === 0 ? 'Kontak Utama' : 'Kontak #' + (idx + 1)"></span>
                                    <button type="button" x-show="idx > 0" @click="makePrimary(idx)" class="text-[11px] font-semibold text-blue-600 hover:underline">
                                        Jadikan Utama
                                    </button>
                                </div>
                                <button type="button" x-show="contacts.length > 1" @click="removeContact(idx)" class="text-[11px] font-bold text-rose-600 hover:underline">
                                    Hapus
                                </button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama / Jabatan Kontak</label>
                                    <input type="text" :name="`wa_contacts[${idx}][label]`" x-model="contact.label" required placeholder="Contoh: Piket Kurikulum" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Nomor WhatsApp</label>
                                    <input type="text" :name="`wa_contacts[${idx}][number]`" x-model="contact.number" required placeholder="6281234567890" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Keterangan (Opsional)</label>
                                    <input type="text" :name="`wa_contacts[${idx}][note]`" x-model="contact.note" placeholder="Contoh: Khusus izin mengajar" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <input type="hidden" name="wa_target_number" :value="contacts[0]?.number || ''">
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

            <div class="rounded-2xl border border-amber-200 bg-amber-50/40 p-4 space-y-3">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Toleransi Waktu Absensi Guru Tidak Tetap (GTT)</h2>
                    <p class="text-[11px] text-slate-600">
                        Pengaturan ini <strong>hanya berlaku untuk akun Guru Tidak Tetap (GTT)</strong> yang jam masuk &amp; pulangnya mengikuti jadwal mengajar pertama hingga terakhir. Guru Tetap (GTY), Staff, dan role lainnya tetap mengikuti Jam Masuk &amp; Pulang Reguler di atas.
                    </p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Masuk Sebelum Jadwal (mnt)</label>
                        <input type="number" name="gtt_check_in_early_minutes" value="{{ $settings['gtt_check_in_early_minutes'] ?? 30 }}" min="0" max="180" required class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Toleransi Telat (mnt)</label>
                        <input type="number" name="gtt_late_after_minutes" value="{{ $settings['gtt_late_after_minutes'] ?? 15 }}" min="0" max="120" required class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Batas Tutup Masuk (mnt)</label>
                        <input type="number" name="gtt_check_in_late_limit_minutes" value="{{ $settings['gtt_check_in_late_limit_minutes'] ?? 120 }}" min="15" max="480" required class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Pulang Lebih Awal (mnt)</label>
                        <input type="number" name="gtt_check_out_early_minutes" value="{{ $settings['gtt_check_out_early_minutes'] ?? 0 }}" min="0" max="60" required class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Batas Tutup Pulang (mnt)</label>
                        <input type="number" name="gtt_check_out_late_minutes" value="{{ $settings['gtt_check_out_late_minutes'] ?? 120 }}" min="15" max="360" required class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs">
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-indigo-200 bg-indigo-50/40 p-4 space-y-3" x-data="{
                lat: @js($settings['school_lat'] ?? ''),
                lng: @js($settings['school_lng'] ?? ''),
                gpsNote: '',
                async captureSchoolGps() {
                    this.gpsNote = 'Mengambil koordinat GPS presisi tinggi...';
                    const gps = await window.getCurrentGps(8000, 15);
                    if (gps.latitude !== null && gps.longitude !== null) {
                        this.lat = gps.latitude.toFixed(7);
                        this.lng = gps.longitude.toFixed(7);
                        this.gpsNote = 'Berhasil dikunci (±' + Math.round(gps.accuracy || 0) + 'm)';
                    } else {
                        this.gpsNote = gps.error || 'Gagal membaca GPS.';
                    }
                }
            }">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">Koordinat Sekolah &amp; Toleransi Ketat GPS</h2>
                        <p class="text-[11px] text-slate-500">Atur koordinat pusat sekolah dan batas akurasi/toleransi GPS agar absensi dan scan ruangan hanya valid di lokasi sebenarnya.</p>
                    </div>
                    <button type="button" @click="captureSchoolGps()" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold shadow-sm">
                        Ambil GPS Sekolah Sekarang
                    </button>
                </div>

                <p x-show="gpsNote" x-text="gpsNote" class="text-[11px] font-semibold text-indigo-700"></p>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Latitude Pusat Sekolah</label>
                        <input type="text" name="school_lat" x-model="lat" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Longitude Pusat Sekolah</label>
                        <input type="text" name="school_lng" x-model="lng" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Radius Area Sekolah (m)</label>
                        <input type="number" name="school_radius_meters" value="{{ $settings['school_radius_meters'] ?? 50 }}" min="10" max="500" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Maks. Akurasi GPS (m)</label>
                        <input type="number" name="gps_max_accuracy_meters" value="{{ $settings['gps_max_accuracy_meters'] ?? 35 }}" min="5" max="150" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Toleransi Ruangan (m)</label>
                        <input type="number" name="gps_strict_margin_meters" value="{{ $settings['gps_strict_margin_meters'] ?? 2 }}" min="0" max="15" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-indigo-200/70">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">IP / Prefix Wi-Fi Sekolah (Opsional, pisahkan koma)</label>
                        <input type="text" name="school_wifi_ips" value="{{ $settings['school_wifi_ips'] ?? '' }}" placeholder="Contoh: 203.0.113.10, 192.168.10." class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-mono">
                        <p class="text-[11px] text-slate-500 mt-1">Digunakan sebagai verifikasi pendukung saat sinyal GPS di dalam gedung beton melemah.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Pengingat Push Lokasi Ruangan (menit)</label>
                        <input type="number" name="room_reminder_minutes" value="{{ $settings['room_reminder_minutes'] ?? 30 }}" min="5" max="180" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                        <p class="text-[11px] text-slate-500 mt-1">Jeda sebelum pengingat Web Push dikirim jika GPS belum diperbarui di ruangan.</p>
                    </div>
                </div>
            </div>

            <div class="space-y-2">
                <label class="flex items-center gap-2 text-xs font-semibold text-amber-700">
                    <input type="checkbox" name="regenerate_gate_qr" value="1" class="rounded border-slate-300">
                    Regenerate QR Code Statis Gerbang Sekolah (QR lama tidak akan berlaku lagi)
                </label>
                <label class="flex items-center gap-2 text-xs font-semibold text-orange-700">
                    <input type="checkbox" name="regenerate_out_permit_qr" value="1" class="rounded border-slate-300">
                    Regenerate QR Code Izin Keluar / Pembelajaran di Luar Sekolah
                </label>
            </div>

            <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-sm font-bold shadow-sm">
                Simpan Pengaturan
            </button>
        </form>
    </section>
</div>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('waContactsManager', (initialContacts = []) => ({
        contacts: Array.isArray(initialContacts) && initialContacts.length > 0
            ? initialContacts.map(c => ({
                label: c.label || '',
                number: c.number || '',
                note: c.note || '',
            }))
            : [{ label: 'Admin / Piket Sekolah', number: '6281234567890', note: 'Tujuan utama laporan izin' }],

        addContact() {
            this.contacts.push({ label: '', number: '', note: '' });
        },

        removeContact(index) {
            if (this.contacts.length <= 1) return;
            this.contacts.splice(index, 1);
        },

        makePrimary(index) {
            if (index <= 0 || index >= this.contacts.length) return;
            const [item] = this.contacts.splice(index, 1);
            this.contacts.unshift(item);
        },
    }));
});
</script>
@endpush
@endsection

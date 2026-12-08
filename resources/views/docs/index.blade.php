@extends('layouts.app')

@section('title', 'Dokumentasi & Panduan Aplikasi')

@section('content')
@php
    $sections = [
        [
            'id' => 'login',
            'category' => 'pengguna',
            'badge' => 'Autentikasi & PWA',
            'title' => '1. Login Kartu QR Terenkripsi & Install PWA',
            'roles' => 'Semua Pengguna',
            'route_label' => '/login & /install',
            'image' => asset('docs/screenshots/01-login-qr.png'),
            'caption' => 'Tampilan layar login khusus scan kartu QR AES-256 tanpa password dengan dukungan mode kamera langsung.',
            'summary' => 'Sistem menggunakan kartu identitas QR terenkripsi AES-256 sebagai pengganti password. Pemindaian hanya diizinkan melalui kamera perangkat secara langsung (unggah gambar QR dinonaktifkan untuk mencegah penyalahgunaan foto kartu).',
            'steps' => [
                'Buka URL aplikasi melalui browser HP/desktop (wajib HTTPS pada produksi), lalu tekan "Aktifkan Kamera" dan arahkan ke kartu QR pengguna.',
                'Jika menggunakan barcode scanner USB eksternal, tempelkan payload terenkripsi (awalan AWS1:...) pada kolom input manual lalu tekan Masuk.',
                'Saat berhasil login terdengar efek suara konfirmasi; jika kartu tidak valid/nonaktif akan terdengar nada gagal.',
                'Untuk memasang aplikasi ke layar utama HP seperti aplikasi native, buka /install lalu tekan Install (Android) atau Share → Add to Home Screen (iOS Safari).',
            ],
        ],
        [
            'id' => 'home',
            'category' => 'pengguna',
            'badge' => 'Beranda Pengguna',
            'title' => '2. Halaman Saya (Profil, Jadwal & Akses Cepat)',
            'roles' => 'Semua Pengguna',
            'route_label' => '/home',
            'image' => asset('docs/screenshots/02-home-dashboard.png'),
            'caption' => 'Beranda personal menampilkan status kehadiran hari ini, info posisi ruangan aktif, aksi cepat, dan jadwal/ruang kerja.',
            'summary' => 'Setiap pengguna memiliki ringkasan personal sesuai jabatannya. Pengguna dapat memperbarui foto profil, nomor HP, bio, serta mata pelajaran (khusus Guru).',
            'steps' => [
                'Panel atas menampilkan status kehadiran hari ini (Belum Absen / Masuk / Pulang) serta posisi ruangan aktif saat ini.',
                'Admin, Kepala Sekolah, Kurikulum, dan Staf Kepegawaian melihat bar Akses Cepat Manajemen sesuai wewenang masing-masing.',
                'Guru melihat daftar Jadwal Mengajar Mingguan dengan penanda "Hari Ini"; Staff melihat Ruangan Kerja & Shift resmi.',
                'Ketuk tombol "Edit Profil" untuk mengganti foto avatar yang otomatis tampil di Virtual Map Sekolah.',
            ],
        ],
        [
            'id' => 'absen',
            'category' => 'absensi',
            'badge' => 'Absensi Harian & Izin Keluar',
            'title' => '3. Scan Absen Masuk/Pulang & Izin Keluar Sekolah',
            'roles' => 'Guru, Staff, Manajer',
            'route_label' => '/absen',
            'image' => asset('docs/screenshots/03-scan-absen.png'),
            'caption' => 'Halaman scan absensi harian beserta opsi Izin Keluar Sekolah / Pembelajaran di Luar Sekolah dan indikator status GPS.',
            'summary' => 'Validasi absensi memadukan QR Gerbang Statis, jam operasional sekolah, batas akurasi GPS, dan jarak dari titik pusat sekolah. Tersedia juga QR khusus Izin Keluar agar guru/staff bisa keluar sementara atau mengajar di luar tanpa tercatat sebagai absen pulang.',
            'steps' => [
                'Pastikan GPS HP aktif dan izin lokasi browser diizinkan ("Wajib GPS Aktif"). Tanpa GPS valid, pemindaian akan diblokir (kecuali mode Admin untuk testing).',
                'Scan QR Gerbang saat datang (Scan 1 = Masuk) dan saat selesai bertugas (Scan 2 = Pulang). Suara notifikasi berbunyi otomatis saat scan berhasil atau gagal.',
                'Jika hendak keluar sekolah sementara atau pembelajaran di luar sekolah, pilih jenis pada panel Opsi Izin Keluar, isi keterangan/tujuan, lalu scan QR Izin Keluar Sekolah (Bukan Scan Pulang).',
                'Saat kembali ke sekolah, scan ulang QR Izin Keluar yang sama untuk menutup durasi izin keluar.',
            ],
        ],
        [
            'id' => 'ruangan',
            'category' => 'absensi',
            'badge' => 'Pelacakan Ruangan & GPS Ketat',
            'title' => '4. Scan Masuk/Keluar Ruangan & Heartbeat GPS',
            'roles' => 'Guru, Staff, Admin',
            'route_label' => '/ruangan',
            'image' => asset('docs/screenshots/04-scan-ruangan.png'),
            'caption' => 'Pemindaian QR ruangan dengan penguncian GPS ketat dan kartu status sesi aktif berwarna sage lembut.',
            'summary' => 'Setelah absen masuk, guru atau staff melakukan scan QR yang tertempel di kelas/ruang kerja. Sistem memverifikasi koordinat GPS pengguna terhadap titik koordinat ruangan plus radius ketatnya.',
            'steps' => [
                'Pengguna wajib sudah melakukan Absen Masuk dan belum Absen Pulang (kecuali Admin).',
                'Saat kamera memindai QR Ruangan, sistem mengambil GPS presisi tinggi (maximumAge: 0) dan mencocokkan jarak terhadap radius ruangan + margin toleransi.',
                'Selama berada di ruangan, panel mengambang di bawah layar menghitung durasi dan mengirim heartbeat GPS berkala; avatar langsung muncul di Virtual Map.',
                'Untuk keluar ruangan atau pindah kelas, scan ulang QR Ruangan yang sedang aktif untuk mengakhiri sesi dengan durasi tercatat akurat.',
            ],
        ],
        [
            'id' => 'izin-wa',
            'category' => 'absensi',
            'badge' => 'Izin & Komunikasi',
            'title' => '5. Lapor Tidak Masuk & Multi Kontak WhatsApp',
            'roles' => 'Semua Pengguna',
            'route_label' => '/izin',
            'image' => asset('docs/screenshots/05-izin-whatsapp.png'),
            'caption' => 'Form pengajuan izin/sakit/dinas dengan pilihan beberapa kontak WhatsApp tujuan (Piket, Kepegawaian, Kurikulum, TU).',
            'summary' => 'Pengguna yang berhalangan hadir dapat mengunggah surat keterangan/bukti dan memilih kontak WhatsApp tujuan yang paling sesuai sebelum mengirim pesan konfirmasi otomatis.',
            'steps' => [
                'Pilih kontak WhatsApp tujuan di kotak hijau (misalnya Admin / Piket Sekolah, Staf Kepegawaian, atau Wakakurikulum).',
                'Isi tanggal, jenis keterangan (Izin, Sakit, atau Dinas Luar), alasan, dan lampiran gambar/PDF bila ada.',
                'Klik "Simpan Laporan & Lanjut WhatsApp" untuk mencatat ke sistem sekaligus membuka pesan WhatsApp ke nomor tujuan terpilih.',
            ],
        ],
        [
            'id' => 'virtual-map',
            'category' => 'monitoring',
            'badge' => 'Pemantauan Real-Time',
            'title' => '6. Virtual Map Sekolah (Denah Isometrik Live)',
            'roles' => 'Admin, Kepsek, Kurikulum, Staf Kepegawaian',
            'route_label' => '/map',
            'image' => asset('docs/screenshots/06-virtual-map.png'),
            'caption' => 'Peta virtual interaktif 3D isometrik menampilkan seluruh gedung, pilihan lantai, dan avatar guru/staff secara real-time.',
            'summary' => 'Menampilkan visualisasi keberadaan guru dan pegawai di seluruh gedung dan lantai secara langsung (polling berkala). Berguna bagi pimpinan dan kepegawaian untuk memantau kegiatan belajar mengajar dan layanan.',
            'steps' => [
                'Gunakan tombol "Overview Sekolah" untuk melihat seluruh kompleks gedung, atau klik nama gedung tertentu untuk fokus ke ruangan di dalamnya.',
                'Pilih lantai (Lantai 1, 2, dst.) untuk memeriksa ruangan per tingkat dan lihat indikator status GPS di setiap avatar.',
                'Jika tersedia denah gambar referensi asli per gedung/lantai, tekan tombol "Lihat Referensi Denah Asli".',
            ],
        ],
        [
            'id' => 'laporan',
            'category' => 'monitoring',
            'badge' => 'Analitik & Ekspor',
            'title' => '7. Laporan Kehadiran, Filter Per User & Export Excel',
            'roles' => 'Admin, Kepsek, Kurikulum, Staf Kepegawaian',
            'route_label' => '/laporan',
            'image' => asset('docs/screenshots/07-laporan-chart.png'),
            'caption' => 'Dashboard analitik dengan filter tanggal, filter per pegawai/user, grafik Chart.js, tabel izin keluar, dan unduhan .xlsx.',
            'summary' => 'Menyajikan rekap harian, distribusi penggunaan ruangan, daftar ketidakhadiran, serta catatan izin keluar/pembelajaran luar sekolah lengkap dengan fitur filter per individu dan ekspor Excel.',
            'steps' => [
                'Atur Rentang Tanggal dan pilih nama spesifik pada dropdown "Filter User / Pegawai" (atau klik nama pegawai langsung di tabel) untuk melihat laporan khusus per user.',
                'Grafik batang menampilkan Total Hadir, Absen Sah (2x scan), dan Terlambat; grafik donat menampilkan 8 ruangan teraktif.',
                'Klik tombol "Export Excel (.xlsx)" untuk mengunduh rekap sesuai filter tanggal dan user yang sedang dipilih.',
            ],
        ],
        [
            'id' => 'admin-dash',
            'category' => 'kelola',
            'badge' => 'Kontrol Administrator',
            'title' => '8. Dashboard Administrator & Navigasi Master',
            'roles' => 'Khusus Admin',
            'route_label' => '/admin',
            'image' => asset('docs/screenshots/08-admin-dashboard.png'),
            'caption' => 'Pusat kendali Admin dengan ringkasan warga aktif, jumlah gedung/ruangan, tingkat kehadiran, dan pintasan fitur master.',
            'summary' => 'Memberikan ringkasan eksekutif sekaligus pintasan cepat ke modul Virtual Map, Cetak QR Code, Import CSV, Laporan Excel, Dokumentasi Aplikasi, dan Pengaturan Sistem.',
            'steps' => [
                'Pantau kartu statistik di bagian atas untuk mengetahui total warga aktif, hadir vs sah hari ini, dan jumlah orang aktif di ruangan.',
                'Gunakan panel Aktivitas Ruangan Live & Absensi Terbaru Hari Ini untuk verifikasi cepat di jam sibuk.',
            ],
        ],
        [
            'id' => 'pegawai',
            'category' => 'kelola',
            'badge' => 'Manajemen SDM',
            'title' => '9. Data Guru & Pegawai (Admin & Staf Kepegawaian)',
            'roles' => 'Admin, Staf Kepegawaian',
            'route_label' => '/admin/users',
            'image' => asset('docs/screenshots/09-data-pegawai.png'),
            'caption' => 'Halaman manajemen akun pegawai, filter role, edit profil/NIP/jabatan, dan pembuatan ulang Kartu QR Login.',
            'summary' => 'Admin mengelola seluruh role termasuk Admin lain; Staf Kepegawaian dapat menambah, mengubah, mengaktifkan/nonaktifkan, serta me-reset QR untuk Kepala Sekolah, Kurikulum, Staf Kepegawaian, Guru, dan Staff.',
            'steps' => [
                'Isi formulir atas untuk menambah akun baru dan langsung men-generate token QR login terenkripsi.',
                'Gunakan tombol filter role di bawah formulir untuk menyaring daftar berdasarkan Admin, Kepala Sekolah, Kurikulum, Staf Kepegawaian, Guru, atau Staff.',
                'Jika kartu QR pegawai hilang atau bocor, tekan "Reset QR" agar kartu lama otomatis tidak berlaku lagi.',
            ],
        ],
        [
            'id' => 'penugasan',
            'category' => 'kelola',
            'badge' => 'Akademik & Kepegawaian',
            'title' => '10. Jadwal Mengajar Guru & Ruang Kerja Staff',
            'roles' => 'Admin, Kurikulum (Jadwal), Staf Kepegawaian (Ruang Staff), Kepsek (Pantau)',
            'route_label' => '/penugasan',
            'image' => asset('docs/screenshots/11-jadwal-ruang-kerja.png'),
            'caption' => 'Pembagian tugas berbasis kewenangan: Kurikulum mengatur jadwal mengajar guru, Staf Kepegawaian mengatur ruang kerja staff.',
            'summary' => 'Setiap peran fokus pada kewenangannya tanpa tumpang tindih. Kepala Sekolah tetap bisa memantau seluruh penugasan secara read-only.',
            'steps' => [
                'Role Kurikulum & Admin dapat menambah dan menghapus Jadwal Pelajaran Guru (hari, jam mulai–selesai, kelas/ruangan, dan mata pelajaran).',
                'Role Staf Kepegawaian & Admin dapat menetapkan Ruangan Kerja resmi serta Jam/Shift Kerja bagi setiap Staff.',
                'Data ini otomatis tampil di Halaman Saya (/home) masing-masing Guru dan Staff.',
            ],
        ],
        [
            'id' => 'rooms-gps',
            'category' => 'gps',
            'badge' => 'Kalibrasi Lapangan',
            'title' => '11. Gedung, Ruangan & Tutorial Kalibrasi GPS Ketat',
            'roles' => 'Khusus Admin',
            'route_label' => '/admin/rooms',
            'image' => asset('docs/screenshots/10-gedung-ruangan-gps.png'),
            'caption' => 'Daftar gedung dan ruangan dengan koordinat GPS presisi tinggi, radius ketat per ruangan, dan tombol Kalibrasi GPS.',
            'summary' => 'Agar validasi scan ruangan akurat hingga hitungan meter, Admin disarankan melakukan kalibrasi langsung menggunakan ponsel (HTTPS) sambil berdiri di dalam ruangan asli.',
            'steps' => [
                'Buka aplikasi di browser HP Admin dan aktifkan GPS dengan akurasi tinggi, lalu berjalan masuk ke titik tengah ruangan fisik.',
                'Buka menu Gedung & Ruangan → tekan tombol "Kalibrasi GPS" pada ruangan terkait (atau isi form ruangan baru).',
                'Tekan "Ambil GPS Sekarang" (atau "Ambil GPS Ruangan Ini") dan tunggu hingga muncul pesan "Koordinat terkunci (±...m)".',
                'Sesuaikan "Radius Ketat (m)" (2–300m; standar ruang kelas 8–12m) lalu tekan "Simpan Kalibrasi".',
            ],
        ],
        [
            'id' => 'qr-studio',
            'category' => 'kelola',
            'badge' => 'Produksi & Denah',
            'title' => '12. Cetak Barcode QR, Studio Denah & Import CSV',
            'roles' => 'Khusus Admin',
            'route_label' => '/admin/qr-center, /admin/map-studio & /admin/imports',
            'image' => asset('docs/screenshots/12-cetak-qr.png'),
            'caption' => 'Pusat cetak barcode QR siap tempel untuk kartu login pegawai, QR gerbang absen, QR izin keluar sekolah, dan QR setiap ruangan.',
            'summary' => 'Menyediakan tata letak cetak rapi untuk seluruh kebutuhan barcode serta studio visual untuk menggambar/mengonversi denah gedung menjadi ruangan interaktif dan fitur import data massal CSV.',
            'steps' => [
                'Di Cetak Barcode QR (/admin/qr-center), cetak QR Gerbang Absen (tempel di pos satpam/gerbang), QR Izin Keluar Sekolah, QR tiap Ruangan (tempel dekat pintu kelas), serta Kartu ID Pegawai.',
                'Di Studio Denah (/admin/map-studio), upload foto/gambar denah bangunan lalu gambar kotak ruangan di atas gambar dan konversi menjadi data ruangan isometrik.',
                'Di Import CSV (/admin/imports), unduh template CSV untuk mengimpor puluhan akun guru/pegawai atau daftar ruangan sekaligus.',
            ],
        ],
        [
            'id' => 'studio-denah',
            'category' => 'gps',
            'badge' => 'Denah Interaktif',
            'title' => '13. Studio & Konversi Denah Bangunan',
            'roles' => 'Khusus Admin',
            'route_label' => '/admin/map-studio',
            'image' => asset('docs/screenshots/13-studio-denah.png'),
            'caption' => 'Kanvas Studio Denah untuk memetakan area ruangan langsung di atas gambar rancangan denah bangunan.',
            'summary' => 'Mempercepat pembuatan ruangan baru dengan cara menggambar kotak area langsung di atas gambar denah per lantai sebelum dikirim ke Virtual Map Sekolah.',
            'steps' => [
                'Pilih gedung dan lantai tujuan, lalu unggah gambar denah lantai jika belum tersedia.',
                'Aktifkan mode "Gambar Kotak Ruangan", tarik kotak di atas area ruangan pada gambar, isi kode/nama/tipe/radius GPS ruangan.',
                'Simpan hasil konversi untuk langsung memunculkan ruangan di Virtual Map dan menyiapkan QR Code-nya.',
            ],
        ],
        [
            'id' => 'settings',
            'category' => 'gps',
            'badge' => 'Konfigurasi Inti',
            'title' => '14. Pengaturan Sistem, Toleransi GPS & Kontak WhatsApp',
            'roles' => 'Khusus Admin',
            'route_label' => '/admin/settings',
            'image' => asset('docs/screenshots/14-pengaturan-sistem.png'),
            'caption' => 'Pengaturan nama/ikon aplikasi, daftar kontak WhatsApp multi-tujuan, jadwal jam absensi, koordinat pusat sekolah, dan toleransi ketat GPS.',
            'summary' => 'Pusat konfigurasi global aplikasi termasuk daftar kontak WhatsApp yang muncul saat izin tidak masuk serta batas toleransi akurasi dan jarak GPS.',
            'steps' => [
                'Atur Nama Sekolah, Nama Aplikasi, dan upload Ikon/Logo kustom untuk header, login, dan ikon instalasi PWA.',
                'Tambah/ubah/hapus nomor Kontak Chat WhatsApp di blok Daftar Nomor Kontak Chat WhatsApp (Piket, Kurikulum, Staf Kepegawaian, TU).',
                'Atur jam buka/tutup scan masuk, batas terlambat, jam scan pulang, serta kalibrasi Koordinat Pusat Sekolah + toleransi ketat GPS.',
            ],
        ],
    ];
@endphp

<div class="space-y-5" x-data="{
    filter: 'all',
    search: '',
    previewImg: null,
    previewTitle: '',
    previewCaption: '',
    openPreview(img, title, caption) {
        this.previewImg = img;
        this.previewTitle = title;
        this.previewCaption = caption;
    },
    matches(cat, text) {
        const catOk = this.filter === 'all' || this.filter === cat;
        const q = this.search.trim().toLowerCase();
        const searchOk = !q || text.toLowerCase().includes(q);
        return catOk && searchOk;
    }
}">
    {{-- Header Dokumentasi --}}
    <section class="rounded-3xl bg-gradient-to-br from-[#4f6885] via-[#5e7894] to-[#6e7e99] text-white p-5 sm:p-6 shadow-md space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="space-y-1">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 border border-white/25 text-[11px] font-bold">
                    <span>Panduan Resmi Admin &amp; Staf Kepegawaian</span>
                    <span>&bull;</span>
                    <span class="font-mono">{{ $currentVersion }}</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">Dokumentasi Lengkap Aplikasi {{ $schoolName }}</h1>
                <p class="text-xs text-[#e5ecf4] max-w-2xl">
                    Referensi operasional seluruh modul, pembagian hak akses per role, kalibrasi GPS ketat di lapangan, hingga panduan penggunaan dilengkapi screenshot asli antarmuka aplikasi.
                </p>
            </div>
            <button type="button" onclick="window.print()" class="no-print px-4 py-2 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-xs font-bold transition">
                Cetak / Simpan PDF
            </button>
        </div>

        {{-- Filter & Pencarian --}}
        <div class="no-print flex flex-col sm:flex-row gap-2.5 pt-1">
            <input type="text"
                   x-model="search"
                   placeholder="Cari panduan (mis: kalibrasi gps, izin keluar, whatsapp, kepsek, qr)..."
                   class="flex-1 rounded-xl bg-white/95 border border-white/40 px-3.5 py-2 text-xs text-slate-800 placeholder:text-slate-400">
            <div class="flex flex-wrap gap-1.5 text-xs font-bold">
                <button type="button" @click="filter = 'all'" class="px-3 py-2 rounded-xl transition" :class="filter === 'all' ? 'bg-white text-[#35537a]' : 'bg-white/15 text-white hover:bg-white/25'">Semua</button>
                <button type="button" @click="filter = 'pengguna'" class="px-3 py-2 rounded-xl transition" :class="filter === 'pengguna' ? 'bg-white text-[#35537a]' : 'bg-white/15 text-white hover:bg-white/25'">Login &amp; Profil</button>
                <button type="button" @click="filter = 'absensi'" class="px-3 py-2 rounded-xl transition" :class="filter === 'absensi' ? 'bg-white text-[#35537a]' : 'bg-white/15 text-white hover:bg-white/25'">Scan &amp; Izin</button>
                <button type="button" @click="filter = 'monitoring'" class="px-3 py-2 rounded-xl transition" :class="filter === 'monitoring' ? 'bg-white text-[#35537a]' : 'bg-white/15 text-white hover:bg-white/25'">Map &amp; Laporan</button>
                <button type="button" @click="filter = 'kelola'" class="px-3 py-2 rounded-xl transition" :class="filter === 'kelola' ? 'bg-white text-[#35537a]' : 'bg-white/15 text-white hover:bg-white/25'">Pegawai &amp; QR</button>
                <button type="button" @click="filter = 'gps'" class="px-3 py-2 rounded-xl transition" :class="filter === 'gps' ? 'bg-white text-[#35537a]' : 'bg-white/15 text-white hover:bg-white/25'">GPS &amp; Pengaturan</button>
            </div>
        </div>
    </section>

    {{-- Matriks Role & Hak Akses --}}
    <section class="rounded-3xl bg-white border border-slate-200 p-5 shadow-sm space-y-3" x-show="filter === 'all' && !search.trim()">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Matriks Peran (Role) &amp; Hak Akses</h2>
                <p class="text-xs text-slate-500">Halaman dokumentasi ini secara khusus hanya tersedia untuk <strong>Admin</strong> dan <strong>Staf Kepegawaian</strong>.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead>
                <tr class="border-b border-slate-200 text-slate-400 uppercase">
                    <th class="py-2 pr-3">Role</th>
                    <th class="py-2 pr-3">Kode</th>
                    <th class="py-2 pr-3">Fokus Kepentingan &amp; Hak Akses Utama</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                <tr>
                    <td class="py-2.5 pr-3 font-bold text-slate-900">Admin</td>
                    <td class="py-2.5 pr-3 font-mono text-blue-700">admin</td>
                    <td class="py-2.5">Akses penuh seluruh sistem: master gedung/ruangan, kalibrasi GPS ketat, studio denah, cetak QR, import CSV, pengaturan sistem, kelola semua user, laporan, map, serta pengecualian GPS testing.</td>
                </tr>
                <tr>
                    <td class="py-2.5 pr-3 font-bold text-slate-900">Staf Kepegawaian</td>
                    <td class="py-2.5 pr-3 font-mono text-blue-700">petugas</td>
                    <td class="py-2.5">Mengelola data guru &amp; pegawai (kecuali Admin), mengatur ruang kerja &amp; shift Staff, memantau Virtual Map &amp; Laporan/Export Excel, serta mengakses halaman Dokumentasi ini.</td>
                </tr>
                <tr>
                    <td class="py-2.5 pr-3 font-bold text-slate-900">Kepala Sekolah</td>
                    <td class="py-2.5 pr-3 font-mono text-blue-700">kepsek</td>
                    <td class="py-2.5">Supervisi eksekutif (read-only): memantau Virtual Map Sekolah, Laporan &amp; Export Excel (termasuk filter per user), serta memantau Jadwal Guru &amp; Ruang Kerja Staff.</td>
                </tr>
                <tr>
                    <td class="py-2.5 pr-3 font-bold text-slate-900">Kurikulum</td>
                    <td class="py-2.5 pr-3 font-mono text-blue-700">kurikulum</td>
                    <td class="py-2.5">Mengelola Jadwal Pelajaran Guru (tambah/hapus jadwal mengajar), memantau Virtual Map Sekolah, serta melihat Laporan &amp; Chart kehadiran.</td>
                </tr>
                <tr>
                    <td class="py-2.5 pr-3 font-bold text-slate-900">Guru &amp; Staff</td>
                    <td class="py-2.5 pr-3 font-mono text-blue-700">guru / staff</td>
                    <td class="py-2.5">Scan absen harian &amp; izin keluar sekolah (wajib GPS), scan masuk/keluar ruangan, lapor izin tidak masuk via multi kontak WhatsApp, serta melihat jadwal/ruang kerja pribadi.</td>
                </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- Daftar Modul & Screenshot --}}
    <div class="space-y-5">
        @foreach($sections as $section)
            @php
                $searchable = implode(' ', [
                    $section['title'],
                    $section['badge'],
                    $section['roles'],
                    $section['route_label'],
                    $section['summary'],
                    implode(' ', $section['steps']),
                ]);
            @endphp
            <article id="doc-{{ $section['id'] }}"
                     x-show="matches(@js($section['category']), @js($searchable))"
                     class="rounded-3xl bg-white border border-slate-200 p-5 shadow-sm space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">{{ $section['badge'] }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Akses: {{ $section['roles'] }}</span>
                        </div>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900">{{ $section['title'] }}</h2>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-slate-100 text-slate-600 font-mono text-[11px] font-semibold">{{ $section['route_label'] }}</span>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    {{-- Kolom Teks Panduan --}}
                    <div class="lg:col-span-6 space-y-3">
                        <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">{{ $section['summary'] }}</p>
                        <div class="rounded-2xl bg-slate-50 border border-slate-200/80 p-3.5 space-y-2">
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Langkah Penggunaan &amp; Catatan Teknis</p>
                            <ol class="list-decimal list-inside space-y-1.5 text-xs text-slate-700 leading-relaxed">
                                @foreach($section['steps'] as $step)
                                    <li>{{ $step }}</li>
                                @endforeach
                            </ol>
                        </div>
                    </div>

                    {{-- Kolom Screenshot --}}
                    <div class="lg:col-span-6 space-y-2">
                        <button type="button"
                                @click="openPreview(@js($section['image']), @js($section['title']), @js($section['caption']))"
                                class="group block w-full text-left rounded-2xl overflow-hidden border border-slate-200 bg-slate-50 shadow-sm hover:shadow-md transition focus:outline-none">
                            <div class="relative overflow-hidden">
                                <img src="{{ $section['image'] }}"
                                     alt="Screenshot {{ $section['title'] }}"
                                     loading="lazy"
                                     class="w-full h-auto object-cover group-hover:scale-[1.01] transition duration-200">
                                <span class="no-print absolute bottom-2.5 right-2.5 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold opacity-90 group-hover:opacity-100">
                                    Klik untuk perbesar
                                </span>
                            </div>
                        </button>
                        <p class="text-[11px] text-slate-500 italic px-1">{{ $section['caption'] }}</p>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    {{-- Modal Lightbox Screenshot --}}
    <div x-show="previewImg !== null"
         x-cloak
         @keydown.escape.window="previewImg = null"
         @click.self="previewImg = null"
         class="no-print fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-5xl w-full shadow-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <h3 class="text-sm font-extrabold truncate" x-text="previewTitle"></h3>
                    <p class="text-[11px] text-slate-300 truncate" x-text="previewCaption"></p>
                </div>
                <button type="button" @click="previewImg = null" class="px-3 py-1 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-bold shrink-0">
                    Tutup
                </button>
            </div>
            <div class="p-3 bg-slate-100 max-h-[82vh] overflow-auto">
                <img :src="previewImg" :alt="previewTitle" class="w-full h-auto rounded-2xl border border-slate-200 shadow-sm">
            </div>
        </div>
    </div>
</div>
@endsection

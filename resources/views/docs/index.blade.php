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
            'caption' => 'Tampilan layar login produksi yang bersih khusus scan kartu QR AES-256 tanpa password maupun mode demo.',
            'summary' => 'Sistem menggunakan kartu identitas QR terenkripsi AES-256 (awalan AWS1:...) sebagai pengganti username/password. Mode Demo Lokal telah dihapus untuk kesiapan produksi, dan unggah gambar QR dinonaktifkan agar login hanya bisa melalui kamera perangkat atau scanner USB secara langsung.',
            'steps' => [
                'Buka URL aplikasi melalui browser HP/desktop (wajib HTTPS pada produksi), lalu tekan "Aktifkan Kamera" dan arahkan ke kartu QR pengguna.',
                'Jika menggunakan barcode scanner USB eksternal, tempelkan payload terenkripsi (awalan AWS1:...) pada kolom input lalu tekan Masuk.',
                'Saat berhasil login terdengar efek suara konfirmasi; jika kartu tidak valid/nonaktif akan terdengar nada gagal.',
                'Untuk memasang aplikasi ke layar utama HP seperti aplikasi native, buka /install lalu tekan Install (Android) atau Share → Add to Home Screen (iOS Safari).',
            ],
        ],
        [
            'id' => 'home',
            'category' => 'pengguna',
            'badge' => 'Beranda Pengguna',
            'title' => '2. Halaman Saya (Profil, Unit, Jadwal & Akses Cepat)',
            'roles' => 'Semua Pengguna',
            'route_label' => '/home',
            'image' => asset('docs/screenshots/02-home-dashboard.png'),
            'caption' => 'Beranda personal menampilkan badge Unit sekolah, status kepegawaian (GTY/GTT), status absensi, info ruangan aktif, dan jadwal/ruang kerja.',
            'summary' => 'Setiap pengguna memiliki ringkasan personal lengkap dengan badge Unit (SMK Amaliah 1, SMK Amaliah 2, atau SMK Amaliah 1 & 2) serta status kepegawaian. Pengguna dapat memperbarui foto profil (yang tampil di Virtual Map), nomor HP, bio, dan mata pelajaran.',
            'steps' => [
                'Panel atas menampilkan badge role, status kepegawaian (GTY/GTT/Staff), Unit sekolah, serta status kehadiran dan ruangan aktif hari ini.',
                'Admin, Kepala Sekolah, Kurikulum, dan Staf Kepegawaian melihat bar Akses Cepat Manajemen sesuai wewenang (termasuk tombol Dokumentasi untuk Admin & Staf Kepegawaian).',
                'Guru melihat daftar Jadwal Mengajar Mingguan dengan penanda "Hari Ini"; Staff melihat Ruangan Kerja & Shift resmi.',
                'Ketuk tombol "Edit Profil & Foto" untuk mengganti foto avatar yang otomatis tampil di Virtual Map Sekolah.',
            ],
        ],
        [
            'id' => 'absen',
            'category' => 'absensi',
            'badge' => 'Absensi, GTT & Izin Pulang Awal',
            'title' => '3. Scan Absen Harian, Jadwal GTT, Izin Keluar & Pulang Lebih Awal',
            'roles' => 'Guru (GTY/GTT), Staff, Manajer',
            'route_label' => '/absen',
            'image' => asset('docs/screenshots/03-scan-absen.png'),
            'caption' => 'Halaman scan absensi harian dengan opsi Izin Keluar Sekolah, status persetujuan pulang awal, dan panel tracker GPS/Wake Lock.',
            'summary' => 'Validasi absensi memadukan QR Gerbang Statis, jam operasional sekolah (atau jadwal mengajar pertama s.d. terakhir khusus GTT), batas akurasi GPS, dan radius sekolah. Tersedia juga fitur Izin Keluar Sementara serta indikator status Izin Pulang Lebih Awal yang diajukan melalui Menu Lapor.',
            'steps' => [
                'Pastikan GPS HP aktif dan izin lokasi browser diizinkan ("Wajib GPS Aktif"). Untuk GTT, jam masuk & pulang mengikuti jadwal mengajar pertama hingga terakhir hari itu (atau Izin Absen Khusus bila diaktifkan).',
                'Scan QR Gerbang saat datang (Scan 1 = Masuk) dan saat selesai bertugas (Scan 2 = Pulang) agar kehadiran dinyatakan Sah.',
                'Jika sakit atau ada urusan mendesak sebelum jam pulang, ajukan di Menu Lapor (/izin → tab Izin Pulang Lebih Awal). Setelah disetujui Kurikulum / Staf Kepegawaian / Admin, Anda TETAP WAJIB melakukan Scan QR Gerbang Pulang ke-2 di halaman /absen dengan GPS aktif agar tercatat sebagai Pulang Cepat (Sah).',
                'Untuk keluar sementara / pembelajaran di luar sekolah (kunjungan industri, tugas luar), pilih pada panel Opsi Izin Keluar lalu scan QR Izin Keluar Sekolah, dan scan ulang saat kembali.',
            ],
        ],
        [
            'id' => 'ruangan',
            'category' => 'absensi',
            'badge' => 'Pelacakan Ruangan & PWA GPS',
            'title' => '4. Scan Ruangan, Jaga Layar (Wake Lock) & Audit GPS Keluar',
            'roles' => 'Guru, Staff, Admin',
            'route_label' => '/ruangan',
            'image' => asset('docs/screenshots/04-scan-ruangan.png'),
            'caption' => 'Pemindaian QR ruangan dengan penguncian GPS ketat, tracker timer mengambang, Segarkan GPS, dan Jaga Layar (Wake Lock) aktif default.',
            'summary' => 'Setelah absen masuk, guru atau staff melakukan scan QR ruangan. Sistem memverifikasi koordinat GPS terhadap radius ketat ruangan, menjaga sinkronisasi GPS selama sesi berlangsung, serta merekam koordinat GPS baik saat masuk maupun saat keluar/pulang.',
            'steps' => [
                'Pengguna wajib sudah melakukan Absen Masuk dan belum Absen Pulang (kecuali Admin). Kamera memverifikasi jarak GPS presisi tinggi terhadap radius ruangan + margin toleransi.',
                'Selama berada di ruangan, bar mengambang di bawah layar menjaga fitur "Jaga Layar" (Screen Wake Lock) aktif secara default agar pelacakan PWA tidak terputus, lengkap dengan tombol "Segarkan GPS" 1-ketuk.',
                'Ketika berpindah tab/membuka kembali PWA atau mengunci layar, sistem mengirim heartbeat/beacon GPS serta pengingat Web Push Notification berkala.',
                'Untuk mengakhiri sesi kelas, scan ulang QR Ruangan aktif (koordinat GPS keluar ikut tersimpan) atau lakukan Scan Pulang agar sesi ruangan tertutup otomatis.',
            ],
        ],
        [
            'id' => 'izin-wa',
            'category' => 'absensi',
            'badge' => 'Izin, Pulang Awal & WhatsApp',
            'title' => '5. Menu Lapor (Tidak Masuk & Izin Pulang Lebih Awal)',
            'roles' => 'Semua Pengguna',
            'route_label' => '/izin',
            'image' => asset('docs/screenshots/05-izin-whatsapp.png'),
            'caption' => 'Menu Lapor terpadu dengan tab Lapor Tidak Masuk & Izin Pulang Lebih Awal serta pilihan beberapa kontak WhatsApp tujuan.',
            'summary' => 'Menyatukan seluruh pengajuan izin pegawai dalam satu menu Lapor yang rapi: tab Lapor Tidak Masuk untuk izin/sakit/dinas seharian, dan tab Izin Pulang Lebih Awal untuk pegawai yang sudah absen masuk.',
            'steps' => [
                'Pilih kontak WhatsApp tujuan di kotak hijau (misalnya Admin / Piket Sekolah, Staf Kepegawaian, atau Wakakurikulum) untuk konfirmasi izin.',
                'Pada tab "Lapor Tidak Masuk", isi tanggal, jenis keterangan (Izin, Sakit, Dinas Luar), alasan, dan lampiran lalu tekan "Simpan Laporan Izin" atau "Chat WhatsApp".',
                'Pada tab "Izin Pulang Lebih Awal", isi kategori izin, alasan pulang cepat, dan lampiran bukti opsional lalu kirim pengajuan persetujuan.',
                'Pantau status persetujuan serta riwayat izin pada masing-masing tab; setelah disetujui, lanjutkan Scan QR Pulang di halaman /absen.',
            ],
        ],
        [
            'id' => 'virtual-map',
            'category' => 'monitoring',
            'badge' => 'Pemantauan Real-Time',
            'title' => '6. Virtual Map Sekolah (Pencarian, Unit & Mode Fullscreen)',
            'roles' => 'Admin, Kepsek, Kurikulum, Staf Kepegawaian',
            'route_label' => '/map',
            'image' => asset('docs/screenshots/06-virtual-map.png'),
            'caption' => 'Peta virtual 3D isometrik dengan pencarian guru/staff, list nama per gedung di Overview, avatar di dalam ruangan, indikator sinyal GPS, dan mode Fullscreen.',
            'summary' => 'Menampilkan visualisasi keberadaan guru dan pegawai di seluruh gedung secara langsung. Mode Overview menampilkan daftar nama aktif per gedung secara rapi, sedangkan avatar karakter tampil di dalam interior ruangan sesuai lantai.',
            'steps' => [
                'Gunakan kolom "Cari nama guru / staff, NUPTK, mapel, atau kode ruangan" untuk melacak status kehadiran live dan melompat langsung dengan sorotan biru ke avatar/ruangan pegawai.',
                'Klik tombol "Layar Penuh / Fullscreen" untuk tampilan monitoring lebar (dilengkapi bar switcher Overview/Gedung/Lantai langsung di dalam fullscreen dan tombol Esc untuk keluar).',
                'Periksa indikator kesegaran sinyal GPS (Live, Standby, Perlu Update) serta gunakan tombol "Kirim Pengingat GPS" jika ada pegawai yang sinyalnya belum terbarui.',
                'Jika tersedia denah gambar referensi asli per gedung/lantai, tekan tombol "Denah Asli 2D".',
            ],
        ],
        [
            'id' => 'laporan',
            'category' => 'monitoring',
            'badge' => 'Analitik, Approval & Ekspor',
            'title' => '7. Laporan Kehadiran, Filter Unit/User, Badge GTY/GTT & Export Excel',
            'roles' => 'Admin, Kepsek, Kurikulum, Staf Kepegawaian',
            'route_label' => '/laporan',
            'image' => asset('docs/screenshots/07-laporan-chart.png'),
            'caption' => 'Dashboard analitik dengan filter tanggal, filter Unit sekolah, filter Per User, badge GTY/GTT, approval izin pulang awal, grafik Chart.js, dan ekspor 5 sheet .xlsx.',
            'summary' => 'Menyajikan rekap kehadiran harian lengkap dengan badge GTY/GTT dan Unit sekolah, status Pulang Cepat (Sah), persetujuan izin pulang lebih awal, daftar ketidakhadiran, distribusi ruangan, izin keluar sekolah, serta ekspor Excel multi-sheet.',
            'steps' => [
                'Filter rekap berdasarkan Rentang Tanggal, Unit Sekolah (SMK Amaliah 1 / 2 / 1 & 2), maupun individu pegawai pada dropdown "Filter User / Pegawai".',
                'Kurikulum, Staf Kepegawaian, dan Admin dapat langsung menyetujui atau menolak pengajuan Izin Pulang Lebih Awal dari panel approval di bagian atas laporan.',
                'Grafik batang memantau Total Hadir, Absen Sah (termasuk Pulang Cepat Sah), dan Terlambat; grafik donat menampilkan 8 ruangan teraktif.',
                'Klik "Export Excel (.xlsx)" untuk mengunduh 5 sheet laporan: Rekap Absensi (berikut Status Kepegawaian, Unit, Jadwal & Catatan), Aktivitas Ruangan, Tidak Masuk / Izin, Izin Keluar Sekolah, dan Izin Pulang Awal.',
            ],
        ],
        [
            'id' => 'admin-dash',
            'category' => 'kelola',
            'badge' => 'Kontrol Administrator',
            'title' => '8. Dashboard Administrator & Panel Persetujuan',
            'roles' => 'Khusus Admin',
            'route_label' => '/admin',
            'image' => asset('docs/screenshots/08-admin-dashboard.png'),
            'caption' => 'Pusat kendali Admin dengan ringkasan warga aktif, panel Persetujuan Izin Pulang Lebih Awal, pintasan master, dan Log Versi.',
            'summary' => 'Memberikan ringkasan eksekutif, persetujuan izin pulang lebih awal secara instan, pemantauan ruangan live, serta pintasan cepat ke Virtual Map, Cetak QR Code, Import CSV, Laporan Excel, Dokumentasi Aplikasi, dan Pengaturan Sistem.',
            'steps' => [
                'Pantau kartu statistik di bagian atas untuk mengetahui total warga aktif, hadir vs sah hari ini, dan jumlah orang aktif di ruangan.',
                'Proses pengajuan Izin Pulang Lebih Awal yang berstatus Menunggu Persetujuan langsung dari kartu approval.',
                'Gunakan menu Log Versi di sidebar untuk memeriksa riwayat pembaruan fitur dari rilis awal hingga versi terbaru.',
            ],
        ],
        [
            'id' => 'pegawai',
            'category' => 'kelola',
            'badge' => 'Manajemen SDM & Unit',
            'title' => '9. Data Guru & Pegawai (Unit Sekolah, GTY/GTT & Reset QR Admin)',
            'roles' => 'Admin, Staf Kepegawaian',
            'route_label' => '/admin/users',
            'image' => asset('docs/screenshots/09-data-pegawai.png'),
            'caption' => 'Manajemen akun pegawai lengkap dengan pilihan Jenis Pegawai (GTY/Tetap vs GTT), Unit SMK Amaliah 1 & 2, tombol Absen Khusus GTT, dan Reset QR.',
            'summary' => 'Admin mengelola seluruh role termasuk Admin lain; Staf Kepegawaian dapat menambah, mengubah, menentukan Unit Sekolah dan status GTY/GTT, memberi Absen Khusus harian untuk GTT, serta me-reset QR pengguna non-admin.',
            'steps' => [
                'Pilih Role, Jenis Pegawai (GTY / Karyawan Tetap atau Guru Tidak Tetap / GTT), serta Unit Kerja (SMK Amaliah 1, SMK Amaliah 2, atau SMK Amaliah 1 & 2).',
                'Gunakan tombol filter role di daftar pegawai untuk menyaring berdasarkan Admin, Kepala Sekolah, Kurikulum, Staf Kepegawaian, Guru, atau Staff.',
                'Untuk akun GTT yang bertugas di luar jadwal mengajar, gunakan tombol "Absen Khusus Hari Ini" langsung di baris pegawai.',
                'Jika kartu QR pegawai atau Admin hilang/rusak, tekan "Reset QR" untuk membuat ulang token terenkripsi baru dan menonaktifkan kartu lama.',
            ],
        ],
        [
            'id' => 'penugasan',
            'category' => 'kelola',
            'badge' => 'Akademik, Kepegawaian & Approval',
            'title' => '10. Jadwal Mengajar, Absen Khusus GTT & Approval Pulang Awal',
            'roles' => 'Admin, Kurikulum, Staf Kepegawaian, Kepsek (Pantau)',
            'route_label' => '/penugasan',
            'image' => asset('docs/screenshots/11-jadwal-ruang-kerja.png'),
            'caption' => 'Pusat kerja Kurikulum & Staf Kepegawaian: Persetujuan Izin Pulang Lebih Awal, Absen Khusus GTT, Jadwal Mengajar + Import CSV, dan Ruang Kerja Staff.',
            'summary' => 'Menggabungkan panel persetujuan Izin Pulang Lebih Awal, kontrol Absen Khusus GTT, penjadwalan mengajar guru (satuan maupun import CSV massal), serta penempatan ruang kerja dan shift staff dalam satu halaman sesuai hak akses.',
            'steps' => [
                'Panel paling atas menampilkan pengajuan "Persetujuan Izin Pulang Lebih Awal" yang bisa disetujui/ditolak oleh Kurikulum, Staf Kepegawaian, dan Admin.',
                'Panel "Absen Khusus Hari Ini (GTT)" memungkinkan Kurikulum, Staf Kepegawaian, dan Admin mengaktifkan izin absen sementara bagi GTT yang hadir rapat/piket di luar jadwal mengajar.',
                'Kurikulum & Admin dapat menambah jadwal mengajar satuan maupun mengimpor banyak jadwal sekaligus via "Import Massal Jadwal Mengajar (CSV)".',
                'Staf Kepegawaian & Admin menetapkan Ruangan Kerja resmi serta Shift Kerja bagi setiap Staff; Kepala Sekolah memantau seluruh penugasan.',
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
            'badge' => 'Produksi Kartu & QR',
            'title' => '12. Pusat Cetak Barcode QR (Pegawai, Admin, Gerbang & Ruangan)',
            'roles' => 'Khusus Admin',
            'route_label' => '/admin/qr-center',
            'image' => asset('docs/screenshots/12-cetak-qr.png'),
            'caption' => 'Pusat cetak barcode QR siap tempel untuk seluruh kartu login pegawai (termasuk QR Admin), QR gerbang absen, QR izin keluar sekolah, dan QR setiap ruangan.',
            'summary' => 'Menyediakan tata letak cetak rapi untuk seluruh kebutuhan barcode: QR Gerbang Absen, QR Izin Keluar Sekolah, QR tiap Ruangan, serta Kartu ID seluruh akun termasuk kartu QR Admin dan tampilan Unit/GTY/GTT.',
            'steps' => [
                'Cetak QR Gerbang Absen (tempel di pos satpam/gerbang utama) dan QR Izin Keluar Sekolah untuk pemindaian keluar sementara.',
                'Cetak QR tiap Ruangan dan tempel di dekat pintu masuk masing-masing kelas/kantor.',
                'Cetak Kartu ID Pegawai (termasuk Kartu QR Admin yang ditampilkan khusus di blok paling atas kartu pegawai) dengan info Unit sekolah masing-masing.',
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
            'title' => '14. Pengaturan Sistem, Toleransi GTT, GPS, Wi-Fi & WhatsApp',
            'roles' => 'Khusus Admin',
            'route_label' => '/admin/settings',
            'image' => asset('docs/screenshots/14-pengaturan-sistem.png'),
            'caption' => 'Pengaturan profil sekolah, 5 parameter toleransi jam mengajar GTT, koordinat & toleransi ketat GPS, IP Wi-Fi sekolah, dan multi kontak WhatsApp.',
            'summary' => 'Pusat konfigurasi global aplikasi mencakup jadwal absen reguler (GTY/Staff), toleransi absen berbasis jadwal khusus GTT, validasi GPS & IP Wi-Fi sekolah, serta daftar kontak WhatsApp multi-tujuan.',
            'steps' => [
                'Atur Nama Sekolah, Nama Aplikasi, dan upload Ikon/Logo kustom untuk header, login, dan ikon instalasi PWA.',
                'Sesuaikan jam absen reguler (GTY/Staff) serta 5 kolom toleransi waktu khusus GTT (menit sebelum jam pertama buka, batas terlambat setelah jadwal pertama, menit pulang lebih awal sebelum jadwal selesai, dll.).',
                'Kalibrasi Koordinat Pusat Sekolah + toleransi ketat GPS, serta isi opsional IP / Prefix Wi-Fi Sekolah (school_wifi_ips) untuk verifikasi tambahan.',
                'Kelola Daftar Nomor Kontak Chat WhatsApp (Piket, Kurikulum, Staf Kepegawaian, TU) untuk halaman Izin Tidak Masuk dan konfirmasi Izin Pulang Awal.',
            ],
        ],
        [
            'id' => 'import-csv',
            'category' => 'kelola',
            'badge' => 'Otomasi Massal CSV',
            'title' => '15. Import Massal CSV (Pegawai, Ruangan & Jadwal Mengajar)',
            'roles' => 'Admin, Kurikulum (Jadwal CSV)',
            'route_label' => '/admin/imports',
            'image' => asset('docs/screenshots/15-import-csv.png'),
            'caption' => 'Halaman Import CSV berisi 3 modul: Import CSV Guru & Staff (termasuk unit & GTY/GTT), Import CSV Ruangan, dan Import CSV Jadwal Mengajar Guru.',
            'summary' => 'Mempercepat input ratusan data pegawai, daftar ruangan, dan jadwal mengajar mingguan guru melalui template CSV resmi dengan dukungan update otomatis (upsert) dan generate QR terenkripsi.',
            'steps' => [
                'Unduh template CSV resmi pada kartu yang diinginkan (Guru/Staff, Ruangan, atau Jadwal Mengajar) agar header kolom sesuai standar.',
                'Pada CSV Guru & Staff, isi kolom employment_type (tetap / tidak_tetap) dan unit (SMK Amaliah 1 / SMK Amaliah 2 / SMK Amaliah 1 & 2); akun baru otomatis dibuatkan secret QR login.',
                'Pada CSV Jadwal Mengajar, sistem mencocokkan guru via NUPTK atau nama, ruangan via kode atau nama, format hari Senin–Minggu atau 1–7, serta tersedia opsi "Ganti jadwal lama milik guru di file".',
                'Unggah file CSV untuk melihat ringkasan jumlah data baru ditambahkan, diperbarui, atau dilewati beserta detail pesan kesalahan bila ada baris tidak valid.',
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
                   placeholder="Cari panduan (mis: pulang awal, gtt, unit, fullscreen, import jadwal, kalibrasi gps)..."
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
                    <td class="py-2.5">Mengelola data guru &amp; pegawai beserta Unit &amp; GTY/GTT (kecuali Admin), menyetujui/menolak Izin Pulang Lebih Awal, memberi Absen Khusus GTT, mengatur ruang kerja &amp; shift Staff, memantau Virtual Map &amp; Laporan/Export Excel, serta mengakses halaman Dokumentasi ini.</td>
                </tr>
                <tr>
                    <td class="py-2.5 pr-3 font-bold text-slate-900">Kepala Sekolah</td>
                    <td class="py-2.5 pr-3 font-mono text-blue-700">kepsek</td>
                    <td class="py-2.5">Supervisi eksekutif (read-only): memantau Virtual Map Sekolah (termasuk Fullscreen &amp; cari pegawai), Laporan &amp; Export Excel (filter Unit &amp; per user), serta memantau Jadwal Guru &amp; Ruang Kerja Staff.</td>
                </tr>
                <tr>
                    <td class="py-2.5 pr-3 font-bold text-slate-900">Kurikulum</td>
                    <td class="py-2.5 pr-3 font-mono text-blue-700">kurikulum</td>
                    <td class="py-2.5">Mengelola Jadwal Pelajaran Guru (satuan &amp; Import CSV massal), menyetujui/menolak pengajuan Izin Pulang Lebih Awal, mengaktifkan Absen Khusus GTT, serta memantau Virtual Map &amp; Laporan kehadiran.</td>
                </tr>
                <tr>
                    <td class="py-2.5 pr-3 font-bold text-slate-900">Guru (GTY / GTT) &amp; Staff</td>
                    <td class="py-2.5 pr-3 font-mono text-blue-700">guru / staff</td>
                    <td class="py-2.5">Scan absen harian (jadwal reguler atau otomatis jadwal mengajar khusus GTT) &amp; izin keluar sekolah (wajib GPS), mengajukan Izin Pulang Lebih Awal (wajib scan pulang ke-2 setelah disetujui), scan masuk/keluar ruangan dengan Wake Lock, serta lapor izin tidak masuk via multi kontak WhatsApp.</td>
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

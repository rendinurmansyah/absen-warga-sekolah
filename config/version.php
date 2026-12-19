<?php

return [
    'current' => 'v1.15.2',
    'history' => [
        [
            'version' => 'v1.15.2',
            'date' => '2026-12-19',
            'title' => 'Penyatuan Form Izin Pulang Lebih Awal ke Menu Lapor (/izin)',
            'items' => [
                'Memindahkan formulir pengajuan, pembatalan, dan riwayat Izin Pulang Lebih Awal ke Menu Lapor (/izin) dengan switcher tab Lapor Tidak Masuk & Izin Pulang Lebih Awal serta pemilihan kontak WhatsApp terpadu.',
                'Merapikan halaman Scan Absen (/absen) agar fokus pada pemindaian QR sambil tetap menampilkan ringkasan status persetujuan pulang awal dan tautan cepat ke Menu Lapor.',
            ],
        ],
        [
            'version' => 'v1.15.1',
            'date' => '2026-12-17',
            'title' => 'Panel Ringkas, Filter & Penerapan Massal Absen Khusus GTT',
            'items' => [
                'Menjadikan panel Absen Khusus Hari Ini (GTT) pada /penugasan lebih ringkas dengan ringkasan jumlah, area scroll max-h-72, dan header tabel sticky.',
                'Menambahkan filter instan berdasarkan nama/NUPTK, Unit sekolah, dan kondisi jadwal/status serta kontrol pilih cepat (Pilih Tanpa Jadwal, Pilih Aktif, centang semua yang tampil).',
                'Menambahkan aksi penerapan & pembatalan massal Absen Khusus GTT (POST /penugasan/absen-khusus-massal) beserta 1 kolom catatan bersama.',
            ],
        ],
        [
            'version' => 'v1.15.0',
            'date' => '2026-12-17',
            'title' => 'Izin Pulang Lebih Awal dengan Persetujuan Kurikulum & Staf Kepegawaian',
            'items' => [
                'Menambahkan pengajuan Izin Pulang Lebih Awal (Sakit, Urusan Keluarga, Keperluan Mendesak, Dinas, Lainnya) pada halaman /absen untuk seluruh Guru Tetap (GTY), Guru Tidak Tetap (GTT), dan Staff yang sudah absen masuk.',
                'Menambahkan panel approval khusus Kurikulum, Staf Kepegawaian, dan Admin pada /penugasan, /laporan, dan Dashboard Admin.',
                'Setelah pengajuan disetujui, pemohon tetap wajib melakukan scan QR Gerbang Pulang (scan ke-2) dengan GPS aktif agar absensi disahkan berstatus Pulang Cepat (Sah), menutup sesi ruangan aktif, dan terekam pada laporan & sheet Excel Izin Pulang Awal.',
                'Memperbarui halaman Dokumentasi & Panduan Lengkap Aplikasi (/dokumentasi) beserta 15 screenshot antarmuka terbaru (v1.10.1 s.d. v1.15.0).',
            ],
        ],
        [
            'version' => 'v1.14.0',
            'date' => '2026-12-16',
            'title' => 'Import Massal Jadwal Mengajar Guru via CSV',
            'items' => [
                'Menambahkan fitur import jadwal mengajar guru secara massal via file CSV pada halaman Kelola Jadwal (/penugasan) untuk Kurikulum & Admin serta menu Import CSV (/admin/imports).',
                'Mendukung pencocokan guru lewat NUPTK atau nama, ruangan lewat kode atau nama, format hari Senin-Minggu / 1-7, format jam fleksibel (07:30 / 7:30 / 07.30), template CSV siap unduh, mode upsert, serta opsi ganti jadwal lama guru.',
            ],
        ],
        [
            'version' => 'v1.13.0',
            'date' => '2026-12-16',
            'title' => 'Penambahan Data Unit Sekolah (SMK Amaliah 1 & SMK Amaliah 2)',
            'items' => [
                'Menambahkan enum SchoolUnit (SMK Amaliah 1, SMK Amaliah 2, dan SMK Amaliah 1 & 2) beserta kolom unit pada data guru & staff.',
                'Menambahkan input, tampilan badge, dan filter Unit di Data Pegawai (/admin/users), Import CSV & template CSV, Pusat Cetak Kartu QR (/admin/qr-center), Profil Saya (/home), Penugasan (/penugasan), Virtual Map (/map), Laporan (/laporan), serta kolom Unit pada Export Excel.',
            ],
        ],
        [
            'version' => 'v1.12.0',
            'date' => '2026-12-15',
            'title' => 'Optimasi Pelacakan GPS PWA, Rekaman GPS Keluar & Pengingat Web Push',
            'items' => [
                'Meningkatkan tracker PWA dengan sinkronisasi GPS seketika saat aplikasi dibuka kembali (visibilitychange/focus), pengiriman koordinat terakhir saat layar dikunci via sendBeacon, tombol Segarkan GPS 1-ketuk, dan toggle Jaga Layar (Wake Lock API).',
                'Mencatat event_type pada location_logs (entered, heartbeat, exited, auto_closed_checkout, auto_closed_permit) termasuk penyimpanan koordinat GPS keluar saat scan keluar ruangan, izin keluar, maupun absen pulang.',
                'Menambahkan indikator kesegaran sinyal GPS (Live, Standby, Perlu Update) serta verifikasi opsional IP/CIDR Wi-Fi Sekolah di Virtual Map dan Pengaturan Sistem.',
                'Menambahkan Web Push Notification native (VAPID ES256 + RFC 8291 aes128gcm tanpa dependensi tambahan) beserta tombol Kirim Pengingat GPS di Virtual Map dan scheduler rooms:remind-active.',
            ],
        ],
        [
            'version' => 'v1.11.2',
            'date' => '2026-12-15',
            'title' => 'Versi Fresh Siap Deploy & Hapus Demo Login',
            'items' => [
                'Menghapus panel Mode Demo Lokal & kartu QR demo dari halaman Login QR ([qr-login.blade.php](resources/views/auth/qr-login.blade.php) & [QrLoginController.php](app/Http/Controllers/Auth/QrLoginController.php)) agar halaman login bersih untuk produksi.',
                'Memisahkan data contoh/demo ke DemoSeeder sehingga DatabaseSeeder menghasilkan kondisi fresh siap deploy (pengaturan standar, token QR gerbang acak, dan 1 akun Admin awal tanpa data dummy absensi/pegawai).',
            ],
        ],
        [
            'version' => 'v1.11.1',
            'date' => '2026-12-15',
            'title' => 'Pencarian Guru & Staff pada Virtual Map Sekolah',
            'items' => [
                'Menambahkan kolom pencarian cepat guru dan staff (berdasarkan nama, NUPTK, role/jabatan, atau kode/nama ruangan) di halaman Virtual Map Sekolah maupun di dalam mode Fullscreen.',
                'Menampilkan status kehadiran live tiap pegawai pada hasil pencarian (sedang berada di ruangan, hadir belum masuk ruangan, izin keluar, izin/sakit, sudah pulang, atau belum absen) beserta lompat langsung & sorotan biru pada avatar/ruang kerja di denah.',
            ],
        ],
        [
            'version' => 'v1.11.0',
            'date' => '2026-12-09',
            'title' => 'Dukungan Absensi Jadwal Mengajar Khusus Guru Tidak Tetap (GTT)',
            'items' => [
                'Menambahkan klasifikasi Status Kepegawaian (GTY / Karyawan Tetap vs Guru Tidak Tetap / GTT) pada manajemen pegawai dan import CSV tanpa mengubah aturan reguler bagi GTY & karyawan tetap.',
                'Menambahkan kalkulasi window absen masuk sekali (sebelum jadwal mengajar pertama) dan absen pulang sekali (setelah jadwal mengajar terakhir) khusus akun GTT dengan snapshot jadwal di data kehadiran.',
                'Menambahkan pengaturan 5 parameter toleransi waktu GTT secara terpusat di Pengaturan Sistem (/admin/settings).',
                'Menambahkan tombol khusus Absen Khusus Hari Ini di menu Penugasan & Data Pegawai bagi Admin, Kurikulum, dan Staf Kepegawaian ketika GTT bertugas di hari tanpa jadwal mengajar.',
                'Memperbarui halaman scan absensi, rekap laporan kehadiran (badge GTY/GTT & pengecualian GTT tanpa jadwal dari hitungan alfa harian), dan export Excel.',
                'Memperbaiki glitch popup Alpine.js ([x-cloak]) yang sempat berkedip saat reload atau berpindah halaman.',
            ],
        ],
        [
            'version' => 'v1.10.3',
            'date' => '2026-12-08',
            'title' => 'Overview Virtual Map Menampilkan List Nama & Avatar Khusus Dalam Ruangan',
            'items' => [
                'Menampilkan avatar guru dan staff hanya saat melihat interior ruangan (pilihan Gedung & Lantai) agar tampilan Virtual Map tetap bersih dan proporsional.',
                'Mengubah indikator penghuni aktif pada mode Overview Sekolah menjadi daftar nama pegawai beserta kode ruangan langsung di dalam kartu label tiap gedung.',
            ],
        ],
        [
            'version' => 'v1.10.2',
            'date' => '2026-12-08',
            'title' => 'Perbaikan Posisi Avatar Aktif pada Overview Virtual Map',
            'items' => [
                'Memindahkan posisi render avatar guru/staff aktif di mode Overview Sekolah agar berdiri di pelataran / pintu masuk lantai dasar masing-masing gedung (z = 0.8), bukan di atas atap gedung.',
                'Menambahkan dukungan klik langsung pada avatar di Overview Sekolah untuk membuka gedung & lantai ruangan pegawai tersebut.',
            ],
        ],
        [
            'version' => 'v1.10.1',
            'date' => '2026-12-08',
            'title' => 'Mode Fullscreen (Layar Penuh) untuk Virtual Map Sekolah',
            'items' => [
                'Menambahkan tombol Layar Penuh / Fullscreen pada header dan toolbar Virtual Map Sekolah (/map) menggunakan Browser Fullscreen API dengan fallback CSS full-viewport untuk perangkat iOS/mobile.',
                'Menambahkan bar navigasi cepat Overview Sekolah, Gedung, dan Lantai di dalam mode fullscreen beserta kartu info avatar/ruangan mengambang agar pemantauan tetap leluasa tanpa keluar dari layar penuh.',
            ],
        ],
        [
            'version' => 'v1.10.0',
            'date' => '2026-12-08',
            'title' => 'Halaman Dokumentasi Lengkap & Screenshot Khusus Admin & Staf Kepegawaian',
            'items' => [
                'Menambahkan halaman Dokumentasi & Panduan Lengkap (/dokumentasi) yang secara khusus hanya dapat diakses oleh role Admin dan Staf Kepegawaian.',
                'Menyediakan panduan operasional seluruh 14 modul (Login QR, Home, Scan Absen & Izin Keluar, Scan Ruangan & GPS, Lapor Izin & Multi WhatsApp, Virtual Map, Laporan & Export Excel, Manajemen Pegawai, Penjadwalan, Kalibrasi GPS Ruangan, Studio Denah, Cetak QR, dan Pengaturan Sistem) lengkap dengan screenshot asli antarmuka, matriks hak akses, pencarian, filter kategori, lightbox zoom, dan cetak PDF.',
            ],
        ],
        [
            'version' => 'v1.9.3',
            'date' => '2026-12-08',
            'title' => 'Redesign Palet Warna UI Soft & Estetik',
            'items' => [
                'Menyelaraskan seluruh tema warna antarmuka dengan palet soft warm editorial (kanvas linen #f6f3ed, panel ivory hangat #fdfbf7, aksen dusty steel-blue, sage green, warm honey, dan dusty rose).',
                'Meredesign halaman Login QR, Install PWA, Sidebar Desktop, Header Frosted Mobile, Banner Profil & Admin Dashboard, kartu status ruangan aktif, serta palet grafik Chart.js Laporan agar lebih lembut, nyaman di mata, dan selaras dengan Virtual Map Sekolah.',
            ],
        ],
        [
            'version' => 'v1.9.2',
            'date' => '2026-12-08',
            'title' => 'Audit & Pengetatan Akurasi Sinkron Koordinat GPS',
            'items' => [
                'Menghapus bonus toleransi +60m sinyal lemah pada GpsService serta menolak scan masuk/keluar ruangan dan absensi sekolah apabila jarak di luar radius atau akurasi GPS lebih buruk dari batas maksimal (default 35m).',
                'Mengubah pengambilan GPS frontend menjadi watchPosition presisi tinggi tanpa cache (maximumAge: 0) yang memilih titik GPS paling akurat.',
                'Menambahkan validasi radius area sekolah di AttendanceService serta fitur Kalibrasi GPS & radius ketat per ruangan (mulai 2m, default 10m) di /admin/rooms dan /admin/settings.',
            ],
        ],
        [
            'version' => 'v1.9.1',
            'date' => '2026-12-08',
            'title' => 'Wajib Aktifkan & Izinkan GPS saat Absen dan Scan Ruangan',
            'items' => [
                'Mewajibkan GPS aktif serta izin lokasi diizinkan saat melakukan scan absen masuk/pulang, izin keluar sekolah, maupun scan masuk/keluar ruangan (dengan pengecualian khusus Admin untuk kebutuhan pengujian).',
                'Menampilkan peringatan status GPS tidak aktif/ditolak beserta tombol cek ulang GPS langsung di halaman /absen dan /ruangan.',
            ],
        ],
        [
            'version' => 'v1.9.0',
            'date' => '2026-12-08',
            'title' => 'Penambahan Role Kepala Sekolah, Kurikulum & Staf Kepegawaian',
            'items' => [
                'Menambahkan role Kepala Sekolah (supervisi eksekutif: Virtual Map, Laporan & Export Excel, pantau Jadwal & Ruang Kerja secara read-only).',
                'Menambahkan role Kurikulum (mengelola jadwal pelajaran guru, memantau Virtual Map & rekap mengajar).',
                'Mengubah label role Petugas Piket menjadi Staf Kepegawaian (mengelola penempatan ruang kerja staff, data pegawai non-admin, serta monitoring absensi).',
            ],
        ],
        [
            'version' => 'v1.8.3',
            'date' => '2026-12-08',
            'title' => 'Penghapusan Metode Upload Gambar Barcode saat Scan',
            'items' => [
                'Menghapus opsi Upload Gambar QR dan handler scan file gambar dari seluruh halaman pemindaian (Login QR, Absensi & Izin Keluar, serta Scan Ruangan) sehingga pemindaian QR wajib menggunakan kamera langsung.',
            ],
        ],
        [
            'version' => 'v1.8.2',
            'date' => '2026-12-08',
            'title' => 'Efek Suara Scan Gagal / Ditolak',
            'items' => [
                'Menambahkan efek suara khusus saat pemindaian QR gagal, tidak terbaca dari gambar, ditolak validasi server, atau gangguan koneksi pada halaman Login QR, Absensi & Izin Keluar, serta Scan Ruangan.',
            ],
        ],
        [
            'version' => 'v1.8.1',
            'date' => '2026-12-08',
            'title' => 'Efek Suara Saat Scan Barcode Berhasil',
            'items' => [
                'Menambahkan efek suara (chime konfirmasi via Web Audio API) pada setiap pemindaian QR berhasil untuk Login QR, Absen Masuk/Pulang, Izin Keluar Sekolah, dan Masuk/Keluar Ruangan.',
            ],
        ],
        [
            'version' => 'v1.8.0',
            'date' => '2026-12-08',
            'title' => 'Barcode Izin Keluar Sekolah & Pembelajaran di Luar Sekolah',
            'items' => [
                'Menambahkan QR Code khusus Izin Keluar Sekolah / Pembelajaran di Luar Sekolah pada /admin/qr-center (cetak A4) dan opsi regenerate token di /admin/settings.',
                'Memisahkan scan QR Izin Keluar dari scan absen pulang (status absensi harian tetap aktif, mencatat jam keluar, kategori, keterangan, jam kembali, serta durasi di luar sekolah).',
                'Menampilkan log dan sheet Excel khusus Izin Keluar / Pembelajaran Luar pada menu Laporan (/laporan) termasuk saat difilter per user.',
            ],
        ],
        [
            'version' => 'v1.7.3',
            'date' => '2026-12-08',
            'title' => 'Filter Laporan & Export Excel Per User',
            'items' => [
                'Menambahkan filter pilih warga sekolah (per user) pada halaman Laporan & Dashboard Chart (/reports) serta pada Export Excel (/reports/export).',
                'Menampilkan banner ringkasan khusus user terpilih (Hadir, Absen Sah, Terlambat, Sesi Ruangan, dan Izin) serta mendukung klik langsung nama user pada tabel laporan.',
            ],
        ],
        [
            'version' => 'v1.7.2',
            'date' => '2026-12-08',
            'title' => 'Pengaturan Multi-Kontak Chat WhatsApp',
            'items' => [
                'Menambahkan pengelolaan daftar kontak chat WhatsApp di /admin/settings sehingga admin dapat menambah, mengubah, menghapus, dan menentukan kontak utama tujuan chat/laporan izin.',
                'Menampilkan pilihan kontak WhatsApp tujuan (Piket, Kurikulum, Tata Usaha, dll.) di halaman /leave sebelum mengirim pesan atau chat langsung.',
            ],
        ],
        [
            'version' => 'v1.7.1',
            'date' => '2026-12-08',
            'title' => 'Penyesuaian Tata Letak Asli Denah & Gedung Virtual Map',
            'items' => [
                'Mengembalikan proyeksi, bentuk gedung, dan tata letak tiap ruangan di Virtual Map Sekolah agar tetap 100% mengikuti denah sekolah & data gedung asli, sambil mempertahankan gaya visual referensi (lantai kayu herringbone, partisi kaca hitam, properti bernuansa kayu/hitam/krem, pohon planter bulat, dan bubble putih).',
            ],
        ],
        [
            'version' => 'v1.7.0',
            'date' => '2026-12-08',
            'title' => 'Redesign Virtual Map Sekolah Bergaya Diorama 3D',
            'items' => [
                'Mengubah seluruh penamaan Simulasi Map menjadi Virtual Map Sekolah pada menu, dashboard, dan studio denah.',
                'Mendesain ulang tampilan interior bangunan menjadi diorama cutaway arsitektural 3D bergaya modern (lantai kayu herringbone, partisi kaca hitam transparan, jendela panorama skyline, pohon dalam planter bertingkat, area lounge, serta gelembung status putih yang bersih).',
            ],
        ],
        [
            'version' => 'v1.6.1',
            'date' => '2026-12-06',
            'title' => 'Pengaturan Nama & Ikon Aplikasi',
            'items' => [
                'Menambahkan pengaturan Nama Aplikasi, Nama Pendek PWA, serta unggah/reset Ikon Aplikasi di /admin/settings.',
                'Menjadikan /manifest.webmanifest dinamis serta menyinkronkan judul, favicon, apple-touch-icon, sidebar, halaman login, dan halaman install sesuai pengaturan aplikasi.',
            ],
        ],
        [
            'version' => 'v1.6.0',
            'date' => '2026-12-06',
            'title' => 'Pemisahan Cetak QR A4 & ID Card',
            'items' => [
                'Memisahkan tombol cetak QR per bagian pada /admin/qr-center: QR Utama dan QR Ruangan diformat ukuran A4 (1 halaman penuh per QR), sedangkan QR Login User diformat ukuran standar ID Card (85.6 x 54 mm) lengkap dengan filter gedung/role dan cetak satuan.',
            ],
        ],
        [
            'version' => 'v1.5.2',
            'date' => '2026-12-06',
            'title' => 'Pemindahan Log Versi ke Menu Admin',
            'items' => [
                'Menghapus footer dan badge log versi dari seluruh halaman aplikasi, serta memindahkan halaman Log Versi khusus ke menu Admin (/admin/version-log).',
            ],
        ],
        [
            'version' => 'v1.5.1',
            'date' => '2026-12-06',
            'title' => 'Penggantian Label NIP Menjadi NUPTK',
            'items' => [
                'Mengganti seluruh label NIP menjadi NUPTK di halaman profil, master data, cetak QR, penugasan, laporan WA, export Excel, template CSV, dan perintah qr:admin (import CSV tetap mendukung kolom nuptk maupun nip).',
            ],
        ],
        [
            'version' => 'v1.5.0',
            'date' => '2026-12-06',
            'title' => 'Edit Data & Foto Profil Guru/Staff',
            'items' => [
                'Menambahkan modal Edit & Upload Foto pada Master Data Admin (/admin/users) serta Edit Profil & Foto mandiri di halaman Guru/Staff (/home) dengan tampilan kartu profil modern.',
            ],
        ],
        [
            'version' => 'v1.4.3',
            'date' => '2026-12-06',
            'title' => 'Aktivitas Animatif NPC Siswa di Dalam Ruangan',
            'items' => [
                'Menambahkan animasi lengan & aktivitas khusus tiap ruangan untuk NPC siswa (menulis & angkat tangan di kelas, mengetik di lab, berjalan di rak buku perpus, presentasi di aula, olahraga di gym, dan lalu-lalang di ruangan).',
            ],
        ],
        [
            'version' => 'v1.4.2',
            'date' => '2026-12-06',
            'title' => 'NPC Siswa pada Simulasi Map Sekolah',
            'items' => [
                'Menambahkan NPC siswa animatif di area koridor, lapangan basket, lapangan bola, kantin, dan di dalam kelas/lab/perpus/mushola/aula beserta tombol toggle NPC Siswa.',
            ],
        ],
        [
            'version' => 'v1.4.1',
            'date' => '2026-12-05',
            'title' => 'Validasi Absensi untuk Scan Ruangan',
            'items' => [
                'Mewajibkan user (kecuali Admin) sudah melakukan scan absen masuk dan belum scan pulang sebelum dapat masuk ruangan.',
            ],
        ],
        [
            'version' => 'v1.4.0',
            'date' => '2026-12-05',
            'title' => 'Footer Log Versi Aplikasi',
            'items' => [
                'Menampilkan badge versi aktif dan modal riwayat Log Versi pada footer seluruh halaman aplikasi (termasuk halaman Login QR & Install).',
            ],
        ],
        [
            'version' => 'v1.3.2',
            'date' => '2026-12-05',
            'title' => 'Sinkronisasi Otomatis Data 8 Gedung',
            'items' => [
                'Memisahkan seeder denah ke SchoolFloorplanSeeder (idempoten) dan migrasi sinkronisasi otomatis saat deploy.',
            ],
        ],
        [
            'version' => 'v1.3.1',
            'date' => '2026-12-05',
            'title' => 'Perbaikan Label Map Isometrik',
            'items' => [
                '2-Pass Overlay Rendering + Anti-Overlap Resolver agar nama ruangan & gedung selalu tampil jelas di lapisan teratas.',
            ],
        ],
        [
            'version' => 'v1.3.0',
            'date' => '2026-12-05',
            'title' => 'Simulasi AI-Office Isometrik & Studio Konversi Denah',
            'items' => [
                'Canvas Isometrik 60fps lengkap dengan properti interior ruangan, Overview Sekolah 8 gedung + fasilitas, dan Studio Konversi Gambar Denah.',
            ],
        ],
        [
            'version' => 'v1.2.0',
            'date' => '2026-12-05',
            'title' => 'Penerapan Denah Kelas 2026-2027',
            'items' => [
                'Pemetaan 8 gedung (GD-1 s/d GD-8) dan 57 ruangan beserta kode lantai & koordinat.',
            ],
        ],
        [
            'version' => 'v1.1.1',
            'date' => '2026-12-04',
            'title' => 'Perbaikan CLI qr:admin & HTTPS Proxy',
            'items' => [
                'Fallback SVG/HTML saat ekstensi PHP GD belum aktif dan dukungan reverse proxy HTTPS.',
            ],
        ],
        [
            'version' => 'v1.1.0',
            'date' => '2026-12-04',
            'title' => 'Route Khusus /install PWA',
            'items' => [
                'Instalasi pintasan aplikasi dipindahkan ke halaman khusus /install dan banner global dihapus.',
            ],
        ],
        [
            'version' => 'v1.0.0',
            'date' => '2026-12-04',
            'title' => 'Rilis Awal Aplikasi Absensi Sekolah',
            'items' => [
                'Login QR terenkripsi, absen masuk/pulang maks 2x, scan ruangan + timer + GPS, lapor WA, jadwal guru, ruang kerja staff, CSV, chart & Excel.',
            ],
        ],
    ],
];

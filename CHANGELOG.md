# Changelog & Log Versi

Semua perubahan penting pada proyek **Absensi Warga Sekolah** dicatat di dokumen ini.

---

## [v1.15.2] - 2026-12-19
### Diubah
- Memindahkan form pengajuan, tombol kabari WhatsApp, pembatalan, dan riwayat **Izin Pulang Lebih Awal** ke Menu **Lapor** ([leave/index.blade.php](resources/views/leave/index.blade.php), [LeaveReportController.php](app/Http/Controllers/LeaveReportController.php), [EarlyCheckoutController.php](app/Http/Controllers/EarlyCheckoutController.php), dan [routes/web.php](routes/web.php)) dengan antarmuka 2 tab (`Lapor Tidak Masuk` & `Izin Pulang Lebih Awal`).
- Menyederhanakan halaman Scan Absen ([attendance/index.blade.php](resources/views/attendance/index.blade.php) & [AttendanceController.php](app/Http/Controllers/AttendanceController.php)) agar fokus pada scanner QR dengan status ringkas dan tautan menuju Menu Lapor.

---

## [v1.15.1] - 2026-12-17
### Ditingkatkan
- Menyederhanakan panel **Absen Khusus Hari Ini (Guru Tidak Tetap / GTT)** pada [assignments/index.blade.php](resources/views/assignments/index.blade.php) menjadi lebih ringkas (badge ringkasan `Total`, `Tanpa Jadwal`, `Aktif Khusus`, area scroll `max-h-72`, dan header tabel sticky).
- Menambahkan filter instan per **Nama / NUPTK**, **Unit Sekolah**, dan **Kondisi Jadwal / Status** serta tombol pilih cepat (`Pilih Tanpa Jadwal`, `Pilih Aktif`, centang semua yang tampil).
- Menambahkan endpoint penerapan & pembatalan massal `POST /penugasan/absen-khusus-massal` (`bulkSpecialAttendance()`) di [AcademicAssignmentController.php](app/Http/Controllers/AcademicAssignmentController.php) & [routes/web.php](routes/web.php) beserta pengujian di [GuruTidakTetapAttendanceTest.php](tests/Feature/GuruTidakTetapAttendanceTest.php).

---

## [v1.15.0] - 2026-12-17
### Ditambahkan
- Fitur **Izin Pulang Lebih Awal** melalui [EarlyCheckoutRequest.php](app/Models/EarlyCheckoutRequest.php), [EarlyCheckoutController.php](app/Http/Controllers/EarlyCheckoutController.php), [AttendanceService.php](app/Services/AttendanceService.php), [attendance/index.blade.php](resources/views/attendance/index.blade.php), dan komponen approval [early-checkout-approvals.blade.php](resources/views/components/early-checkout-approvals.blade.php) untuk Kurikulum, Staf Kepegawaian, & Admin.
- Status absensi baru `AttendanceStatus::PulangCepat` (`Pulang Cepat (Sah)`), penutupan sesi ruangan otomatis saat scan pulang lebih awal, tampilan catatan di laporan, serta sheet **Izin Pulang Awal** pada [ExcelExportService.php](app/Services/ExcelExportService.php).
- Pembaruan halaman Dokumentasi Aplikasi ([docs/index.blade.php](resources/views/docs/index.blade.php)) lengkap dengan 15 screenshot antarmuka terbaru di `public/docs/screenshots/` mencakup fitur Fullscreen & Pencarian Virtual Map, GTY/GTT & Absen Khusus, Unit SMK Amaliah 1 & 2, PWA Wake Lock / Push, Import CSV Jadwal Mengajar, serta Izin Pulang Lebih Awal.

---

## [v1.14.0] - 2026-12-16
### Ditambahkan
- Fitur **Import Massal Jadwal Mengajar Guru (CSV)** melalui [CsvImportService.php](app/Services/CsvImportService.php) (`importSchedules()`, `scheduleTemplateCsv()`), [AcademicAssignmentController.php](app/Http/Controllers/AcademicAssignmentController.php), [MasterDataController.php](app/Http/Controllers/Admin/MasterDataController.php), [assignments/index.blade.php](resources/views/assignments/index.blade.php), dan [imports.blade.php](resources/views/admin/imports.blade.php) lengkap dengan template CSV, mode upsert, serta opsi ganti jadwal lama guru.

---

## [v1.13.0] - 2026-12-16
### Ditambahkan
- Data **Unit Sekolah** (`SMK Amaliah 1`, `SMK Amaliah 2`, dan `SMK Amaliah 1 & 2`) melalui [SchoolUnit.php](app/Enums/SchoolUnit.php) serta kolom `unit` pada tabel `users`.
- Pilihan & filter Unit di [users.blade.php](resources/views/admin/users.blade.php), [MasterDataController.php](app/Http/Controllers/Admin/MasterDataController.php), [CsvImportService.php](app/Services/CsvImportService.php), [qr-center.blade.php](resources/views/admin/qr-center.blade.php), [home.blade.php](resources/views/home.blade.php), [assignments/index.blade.php](resources/views/assignments/index.blade.php), [MapSimulationController.php](app/Http/Controllers/MapSimulationController.php), [ReportController.php](app/Http/Controllers/ReportController.php), [reports/index.blade.php](resources/views/reports/index.blade.php), dan [ExcelExportService.php](app/Services/ExcelExportService.php).

---

## [v1.12.0] - 2026-12-15
### Ditambahkan
- **Lifecycle-Aware GPS PWA** di [layouts/app.blade.php](resources/views/layouts/app.blade.php): heartbeat langsung saat kembali ke PWA (`visibilitychange`/`focus`), `navigator.sendBeacon()` saat layar terkunci (`pagehide`), tombol **Segarkan GPS**, dan toggle **Jaga Layar** (Screen Wake Lock API).
- **Audit GPS Keluar Lengkap** di [RoomActivityService.php](app/Services/RoomActivityService.php) & [AttendanceService.php](app/Services/AttendanceService.php): kolom `event_type` pada `location_logs` (`entered`, `heartbeat`, `exited`, `auto_closed_checkout`, `auto_closed_permit`) serta penyimpanan koordinat keluar saat scan keluar ruangan, izin keluar, dan absen pulang.
- **Kesegaran Sinyal & Wi-Fi Sekolah** di [MapSimulationController.php](app/Http/Controllers/MapSimulationController.php), [GpsService.php](app/Services/GpsService.php), [map/index.blade.php](resources/views/map/index.blade.php), dan [settings.blade.php](resources/views/admin/settings.blade.php) (`Live` vs `Standby` vs `Perlu Update` + `school_wifi_ips`).
- **Web Push Notification Native** di [WebPushService.php](app/Services/WebPushService.php), [PushSubscriptionController.php](app/Http/Controllers/PushSubscriptionController.php), [sw.js](public/sw.js), dan [RemindActiveRoomsCommand.php](app/Console/Commands/RemindActiveRoomsCommand.php) (terjadwal tiap 5 menit di [console.php](routes/console.php)) tanpa library tambahan.

---

## [v1.11.2] - 2026-12-15
### Diubah
- Menghapus blok **Mode Demo Lokal** beserta daftar kartu QR demo dari [qr-login.blade.php](resources/views/auth/qr-login.blade.php) dan [QrLoginController.php](app/Http/Controllers/Auth/QrLoginController.php).
- Menyiapkan [DatabaseSeeder.php](database/seeders/DatabaseSeeder.php) versi fresh siap deploy (hanya membuat pengaturan awal, token QR acak, dan 1 akun Admin awal tanpa data dummy) serta memindahkan data simulasi ke [DemoSeeder.php](database/seeders/DemoSeeder.php).

---

## [v1.11.1] - 2026-12-15
### Ditambahkan
- Fitur pencarian cepat guru dan staff pada **Virtual Map Sekolah** ([map/index.blade.php](resources/views/map/index.blade.php), [MapSimulationController.php](app/Http/Controllers/MapSimulationController.php), dan [iso-office-map.js](resources/js/iso-office-map.js)) baik di mode normal maupun mode Fullscreen, lengkap dengan daftar status kehadiran real-time, filter daftar aktivitas live, serta sorotan lingkaran biru saat melompat ke avatar di dalam ruangan.

---

## [v1.11.0] - 2026-12-09
### Ditambahkan
- Klasifikasi `employment_type` (`tetap` vs `tidak_tetap` / GTT) melalui [EmploymentType.php](app/Enums/EmploymentType.php), form Data Pegawai, dan [CsvImportService.php](app/Services/CsvImportService.php).
- Kalkulasi window absensi berbasis jadwal mengajar pertama s.d. terakhir khusus akun **Guru Tidak Tetap (GTT)** pada [AttendanceService.php](app/Services/AttendanceService.php) (`resolveAttendanceWindow()`, tetap 1x scan masuk & 1x scan pulang) beserta snapshot mode & jam jadwal di tabel `attendances`.
- 5 pengaturan toleransi waktu GTT terpusat pada halaman **Pengaturan Sistem** ([settings.blade.php](resources/views/admin/settings.blade.php) & [MasterDataController.php](app/Http/Controllers/Admin/MasterDataController.php)).
- Model [SpecialAttendanceGrant.php](app/Models/SpecialAttendanceGrant.php) dan tombol khusus **Absen Khusus Hari Ini** di [assignments/index.blade.php](resources/views/assignments/index.blade.php) serta [admin/users.blade.php](resources/views/admin/users.blade.php) untuk Admin, Kurikulum, dan Staf Kepegawaian.
- Pembaruan tampilan info jam absensi personal di [attendance/index.blade.php](resources/views/attendance/index.blade.php), badge GTY/GTT dan hitungan kewajiban hadir harian di [ReportController.php](app/Http/Controllers/ReportController.php) & [reports/index.blade.php](resources/views/reports/index.blade.php), serta kolom Status Kepegawaian & Jadwal pada [ExcelExportService.php](app/Services/ExcelExportService.php).
- Perbaikan glitch FOUC popup/modal Alpine.js dengan menambahkan aturan `[x-cloak] { display: none !important; }` di [app.css](resources/css/app.css) dan `<head>` layout utama serta halaman login/install.

---

## [v1.10.3] - 2026-12-08
### Diubah
- Memfokuskan render avatar karakter guru/staff aktif hanya di dalam ruangan ([iso-office-map.js](resources/js/iso-office-map.js) `renderBuildingFloor()`), sedangkan mode **Overview Sekolah** (`renderSchoolOverview()`) menampilkan **daftar nama pegawai + kode ruangan** secara rapi langsung pada label pill setiap gedung (`measurePillLabel()` / `drawPillLabel()`).

---

## [v1.10.2] - 2026-12-08
### Diperbaiki
- Memperbaiki posisi avatar guru/staff aktif di mode **Overview Sekolah** pada [iso-office-map.js](resources/js/iso-office-map.js) (`getOverviewEntranceAnchor()`, `z = 0.8`) agar tampil di permukaan pelataran / area pintu masuk gedung, tidak lagi muncul di atas atap gedung.

---

## [v1.10.1] - 2026-12-08
### Ditambahkan
- Menambahkan fitur **Fullscreen (Layar Penuh)** pada Virtual Map Sekolah di [map/index.blade.php](resources/views/map/index.blade.php) (`toggleFullscreen()`, dukungan Browser Fullscreen API + fallback full-viewport + tombol Esc, bar switcher Gedung/Lantai khusus saat fullscreen, dan kartu detail mini mengambang).
- Menambahkan verifikasi rendering tombol fullscreen pada [RoomAndGpsFlowTest.php](tests/Feature/RoomAndGpsFlowTest.php).

---

## [v1.10.0] - 2026-12-08
### Ditambahkan
- Menambahkan halaman **Dokumentasi & Panduan Lengkap Aplikasi** ([docs/index.blade.php](resources/views/docs/index.blade.php), route `/dokumentasi`) khusus untuk **Admin** dan **Staf Kepegawaian (`petugas`)** pada [routes/web.php](routes/web.php), [MasterDataController.php](app/Http/Controllers/Admin/MasterDataController.php), [layouts/app.blade.php](resources/views/layouts/app.blade.php), [admin/dashboard.blade.php](resources/views/admin/dashboard.blade.php), dan [home.blade.php](resources/views/home.blade.php).
- Dilengkapi dengan 14 **screenshot asli aplikasi** di `public/docs/screenshots/`, matriks peran & hak akses, tutorial kalibrasi GPS lapangan, pencarian kata kunci, filter kategori, modal perbesar screenshot (*lightbox*), serta tombol cetak PDF.
- Menambahkan pengujian pembatasan akses role pada [AssignmentCsvExcelTest.php](tests/Feature/AssignmentCsvExcelTest.php).

---

## [v1.9.3] - 2026-12-08
### Diubah (Redesign Warna UI Soft & Estetik)
- Memperbarui token warna dasar Tailwind CSS di [app.css](resources/css/app.css) ke palet soft warm editorial (`#f6f3ed` warm linen canvas, muted slate/stone, dusty blue, sage green, warm amber, dan dusty rose).
- Meredesign tampilan utama pada [layouts/app.blade.php](resources/views/layouts/app.blade.php) (sidebar ivory hangat & header frosted glass), [qr-login.blade.php](resources/views/auth/qr-login.blade.php), [install.blade.php](resources/views/install.blade.php), [home.blade.php](resources/views/home.blade.php), [admin/dashboard.blade.php](resources/views/admin/dashboard.blade.php), [admin/version-log.blade.php](resources/views/admin/version-log.blade.php), [attendance/index.blade.php](resources/views/attendance/index.blade.php), [rooms/scan.blade.php](resources/views/rooms/scan.blade.php), serta palet grafik pastel di [reports/index.blade.php](resources/views/reports/index.blade.php).

---

## [v1.9.2] - 2026-12-08
### Ditingkatkan (Audit & Akurasi Ketat GPS)
- Memperketat [GpsService.php](app/Services/GpsService.php), [AttendanceService.php](app/Services/AttendanceService.php), dan [RoomActivityService.php](app/Services/RoomActivityService.php): menghapus kelonggaran `+60m` pada sinyal lemah, menambahkan batas akurasi maksimal (`gps_max_accuracy_meters`, default `35m`), mewajibkan kesesuaian radius area sekolah (`school_radius_meters`, default `50m`), serta memblokir scan masuk/keluar ruangan di luar radius ruangan (`gps_strict_margin_meters`, default `2m`).
- Meningkatkan pengambilan posisi di [app.js](resources/js/app.js) & [layouts/app.blade.php](resources/views/layouts/app.blade.php) dengan `maximumAge: 0` dan sampling `watchPosition` untuk memilih koordinat GPS dengan akurasi terbaik.
- Menambahkan tombol **Kalibrasi GPS / Ambil GPS Sekarang** pada [admin/rooms.blade.php](resources/views/admin/rooms.blade.php) (radius mulai `2m`, default seeder `10m`) dan [admin/settings.blade.php](resources/views/admin/settings.blade.php).

---

## [v1.9.1] - 2026-12-08
### Ditambahkan
- Kewajiban **GPS aktif & izin lokasi diizinkan** pada pemindaian absen, izin keluar sekolah, serta masuk/keluar ruangan di [AttendanceService.php](app/Services/AttendanceService.php), [RoomActivityService.php](app/Services/RoomActivityService.php), [app.js](resources/js/app.js), [attendance/index.blade.php](resources/views/attendance/index.blade.php), dan [rooms/scan.blade.php](resources/views/rooms/scan.blade.php) (pengecualian khusus Admin tetap dipertahankan untuk testing/development).

---

## [v1.9.0] - 2026-12-08
### Ditambahkan & Diubah
- Menambahkan role **Kepala Sekolah (`kepsek`)** dan **Kurikulum (`kurikulum`)** serta mengubah role **Petugas Piket (`petugas`)** menjadi **Staf Kepegawaian** pada [UserRole.php](app/Enums/UserRole.php), [User.php](app/Models/User.php), [UserFactory.php](database/factories/UserFactory.php), dan [DatabaseSeeder.php](database/seeders/DatabaseSeeder.php).
- Pembagian hak akses & menu sesuai kepentingan masing-masing di [web.php](routes/web.php), [QrLoginController.php](app/Http/Controllers/Auth/QrLoginController.php), [MasterDataController.php](app/Http/Controllers/Admin/MasterDataController.php), [layouts/app.blade.php](resources/views/layouts/app.blade.php), [assignments/index.blade.php](resources/views/assignments/index.blade.php), [admin/users.blade.php](resources/views/admin/users.blade.php), dan [home.blade.php](resources/views/home.blade.php):
  - **Kepala Sekolah:** Pantau Virtual Map Sekolah, Laporan & Export Excel, serta supervisi jadwal & ruang kerja (read-only).
  - **Kurikulum:** Kelola jadwal pelajaran guru serta pantau Virtual Map & Laporan.
  - **Staf Kepegawaian:** Kelola data guru/pegawai (kecuali akun Admin), penempatan ruang kerja & shift staff, serta monitoring/laporan absensi.

---

## [v1.8.3] - 2026-12-08
### Diubah
- Menghapus tombol & fungsi **Upload Gambar QR** (`scanFile()`) pada [app.js](resources/js/app.js), [qr-login.blade.php](resources/views/auth/qr-login.blade.php), [attendance/index.blade.php](resources/views/attendance/index.blade.php), dan [rooms/scan.blade.php](resources/views/rooms/scan.blade.php) agar pemindaian QR tidak bisa dilakukan dari file gambar yang diunggah.

---

## [v1.8.2] - 2026-12-08
### Ditambahkan
- Efek suara gagal (`window.playScanErrorSound`) di [app.js](resources/js/app.js) dengan nada rendah berturun ketika pembacaan gambar QR gagal, scan ditolak server, atau koneksi bermasalah di [qr-login.blade.php](resources/views/auth/qr-login.blade.php), [attendance/index.blade.php](resources/views/attendance/index.blade.php), dan [rooms/scan.blade.php](resources/views/rooms/scan.blade.php).

---

## [v1.8.1] - 2026-12-08
### Ditambahkan
- Efek suara konfirmasi (`window.playScanSuccessSound`) menggunakan Web Audio API di [app.js](resources/js/app.js) yang diputar otomatis setiap kali scan berhasil pada [qr-login.blade.php](resources/views/auth/qr-login.blade.php), [attendance/index.blade.php](resources/views/attendance/index.blade.php), dan [rooms/scan.blade.php](resources/views/rooms/scan.blade.php).

---

## [v1.8.0] - 2026-12-08
### Ditambahkan
- Model & tabel `out_of_school_permits` ([OutOfSchoolPermit.php](app/Models/OutOfSchoolPermit.php)) beserta QR statis `out_permit` di [QrTokenService.php](app/Services/QrTokenService.php) & poster cetak A4 khusus **Izin Keluar & Pembelajaran di Luar Sekolah (Bukan Scan Pulang)** di [qr-center.blade.php](resources/views/admin/qr-center.blade.php).
- Dukungan pemindaian keluar & kembali di [AttendanceService.php](app/Services/AttendanceService.php), [AttendanceController.php](app/Http/Controllers/AttendanceController.php), [RoomScanController.php](app/Http/Controllers/RoomScanController.php), dan [attendance/index.blade.php](resources/views/attendance/index.blade.php) tanpa mengganggu kuota scan pulang.
- Laporan tabel & sheet Excel `Izin Keluar Sekolah` di [ReportController.php](app/Http/Controllers/ReportController.php), [reports/index.blade.php](resources/views/reports/index.blade.php), dan [ExcelExportService.php](app/Services/ExcelExportService.php).

---

## [v1.7.3] - 2026-12-08
### Ditambahkan
- Filter laporan **per user (`user_id`)** pada [ReportController.php](app/Http/Controllers/ReportController.php), [reports/index.blade.php](resources/views/reports/index.blade.php), dan [ExcelExportService.php](app/Services/ExcelExportService.php) untuk menyaring grafik kehadiran, grafik ruangan, tabel absensi masuk/pulang, log aktivitas ruangan, laporan izin, serta file unduhan `.xlsx`.
- Banner ringkasan khusus per user saat filter aktif serta tautan klik nama user langsung di tabel laporan.

---

## [v1.7.2] - 2026-12-08
### Ditambahkan
- Pengelolaan multi-kontak **Chat WhatsApp Tujuan** (`wa_contacts`) di [settings.blade.php](resources/views/admin/settings.blade.php) & [MasterDataController.php](app/Http/Controllers/Admin/MasterDataController.php): admin dapat menambah banyak nomor kontak beserta nama/jabatan dan keterangan, mengubah urutan kontak utama, atau menghapus kontak.
- Pilihan kontak WhatsApp di [leave/index.blade.php](resources/views/leave/index.blade.php) & [LeaveReportController.php](app/Http/Controllers/LeaveReportController.php) melalui helper [Setting.php](app/Models/Setting.php) (`Setting::waContacts()`).

---

## [v1.7.1] - 2026-12-08
### Diperbaiki
- Menyelaraskan [iso-office-map.js](resources/js/iso-office-map.js) agar **tata letak, bentuk gedung, koordinat lantai, dan posisi setiap ruangan** tetap persis mengikuti denah yang diunggah serta bentuk gedung sekolah asli, hanya menerapkan **gaya visual referensi** (latar krem hangat, lantai kayu herringbone isometrik, partisi kaca bingkai hitam pada ruang kantor/lab/perpustakaan, furnitur bernuansa kayu walnut & hitam matte, pohon bulat berplanter, dan status bubble putih).

---

## [v1.7.0] - 2026-12-08
### Diubah
- Mengubah penamaan **Simulasi Map / Map Isometrik** menjadi **Virtual Map Sekolah** pada [app.blade.php](resources/views/layouts/app.blade.php), [map/index.blade.php](resources/views/map/index.blade.php), [home.blade.php](resources/views/home.blade.php), [admin/dashboard.blade.php](resources/views/admin/dashboard.blade.php), [admin/map-studio.blade.php](resources/views/admin/map-studio.blade.php), [rooms/scan.blade.php](resources/views/rooms/scan.blade.php), dan [web.php](routes/web.php).
- Mendesain ulang renderer [iso-office-map.js](resources/js/iso-office-map.js) dengan gaya **Diorama Arsitektural 3D Cutaway** bernuansa hangat (lantai parquet kayu herringbone, partisi kaca berbingkai hitam, jendela panorama pemandangan kota, pohon planter melingkar di tengah lobi, sofa & area lounge, serta badge/speech bubble putih modern).

---

## [v1.6.1] - 2026-12-06
### Ditambahkan
- Pengaturan **Nama Aplikasi (`app_name`)**, **Nama Pendek PWA (`app_short_name`)**, dan unggah/reset **Ikon Aplikasi (`app_icon`)** pada [settings.blade.php](resources/views/admin/settings.blade.php) & [MasterDataController.php](app/Http/Controllers/Admin/MasterDataController.php).
- Route dinamis `/manifest.webmanifest` di [web.php](routes/web.php) (menggantikan file statis `public/manifest.webmanifest`) dan penyajian ikon aplikasi melalui [Setting.php](app/Models/Setting.php) & [AppServiceProvider.php](app/Providers/AppServiceProvider.php) ke sidebar, favicon, apple-touch-icon, [qr-login.blade.php](resources/views/auth/qr-login.blade.php), dan [install.blade.php](resources/views/install.blade.php).

---

## [v1.6.0] - 2026-12-06
### Diubah
- Memisahkan tombol & mode cetak pada [qr-center.blade.php](resources/views/admin/qr-center.blade.php) dan [MasterDataController.php](app/Http/Controllers/Admin/MasterDataController.php):
  - **QR Utama & QR Ruangan:** Tombol cetak terpisah dengan layout poster penuh ukuran **A4** (`1 QR = 1 halaman A4`, QR `132 x 132 mm`), lengkap dengan filter per gedung dan tombol cetak per ruangan.
  - **QR Login Warga Sekolah:** Tombol cetak terpisah dengan ukuran standar **ID Card CR80 (`85.6 x 54 mm`)** dalam grid 2 kolom per lembar A4, lengkap dengan foto, nama, jabatan, NUPTK, filter role, dan tombol cetak per user.

---

## [v1.5.2] - 2026-12-06
### Diubah
- Menghapus footer dan badge log versi global dari [app.blade.php](resources/views/layouts/app.blade.php), [qr-login.blade.php](resources/views/auth/qr-login.blade.php), dan [install.blade.php](resources/views/install.blade.php).
- Memindahkan tampilan catatan rilis ke menu khusus Admin `/admin/version-log` ([version-log.blade.php](resources/views/admin/version-log.blade.php)).

---

## [v1.5.1] - 2026-12-06
### Diubah
- Mengganti seluruh tampilan & label **NIP** menjadi **NUPTK** di [home.blade.php](resources/views/home.blade.php), [users.blade.php](resources/views/admin/users.blade.php), [qr-center.blade.php](resources/views/admin/qr-center.blade.php), [imports.blade.php](resources/views/admin/imports.blade.php), [assignments/index.blade.php](resources/views/assignments/index.blade.php), [leave/index.blade.php](resources/views/leave/index.blade.php), [ExcelExportService.php](app/Services/ExcelExportService.php), [MasterDataController.php](app/Http/Controllers/Admin/MasterDataController.php), dan [GenerateAdminQrCommand.php](app/Console/Commands/GenerateAdminQrCommand.php).
- [CsvImportService.php](app/Services/CsvImportService.php) memprioritaskan kolom `nuptk` sambil tetap kompatibel dengan `nip`.

---

## [v1.5.0] - 2026-12-06
### Ditambahkan
- **Edit Data & Upload Foto di Admin ([users.blade.php](resources/views/admin/users.blade.php), [MasterDataController.php](app/Http/Controllers/Admin/MasterDataController.php)):** Tombol **Edit & Foto** beserta modal lengkap (preview foto langsung, opsi hapus foto, edit NIP, nama, email, role, jenis kelamin, telepon/WA, alamat, jabatan, tugas tambahan, mapel, ruang kerja staff, shift, dan status aktif).
- **Edit Profil & Foto Mandiri di Halaman Guru/Staff ([home.blade.php](resources/views/home.blade.php), [HomeController.php](app/Http/Controllers/HomeController.php)):** Kartu profil diperbarui dengan banner header, foto berbingkai besar, dan modal **Edit Profil & Foto**.
- **Fallback Penyajian Media ([web.php](routes/web.php), [User.php](app/Models/User.php)):** Menambahkan route `/media/{path}` agar foto profil tetap tampil meski server belum membuat symlink `storage:link`.

---

## [v1.4.3] - 2026-12-06
### Diperbarui
- Menambahkan gerakan & aktivitas spesifik pada **NPC Siswa di dalam ruangan** ([iso-office-map.js](resources/js/iso-office-map.js)):
  - **Kelas:** menulis di meja, sesekali mengangkat tangan, dan 1 siswa berjalan menuju papan tulis.
  - **Lab Komputer & Mesin Jahit:** animasi tangan mengetik/menjahit cepat + siswa berjalan mengecek area lab.
  - **Perpustakaan, Mushola, Aula, Gym, & TU:** siswa membaca buku & berjalan di rak, gerakan ibadah di mushola, presentasi di podium aula, latihan di gym, serta berjalan mengurus administrasi di TU.

---

## [v1.4.2] - 2026-12-06
### Ditambahkan
- Menambahkan **NPC Siswa** animatif di [iso-office-map.js](resources/js/iso-office-map.js) dan kontrol toggle **NPC Siswa: ON/OFF** di [map/index.blade.php](resources/views/map/index.blade.php):
  - **Overview Sekolah:** NPC siswa berjalan di koridor antar gedung, bermain di Lapangan Basket & Lapangan Sepak Bola (lengkap dengan animasi bola), Lapangan Voli, serta berkumpul di area Kantin 1–4.
  - **Detail Gedung:** NPC siswa duduk/beraktivitas di bangku kelas, komputer lab, meja perpustakaan, mushola, aula, ruang gym, dan ruang mesin jahit tanpa mengganggu kejelasan avatar GPS Guru/Staff.

---

## [v1.4.1] - 2026-12-05
### Diubah
- Memperketat aturan scan masuk ruangan di [RoomActivityService.php](app/Services/RoomActivityService.php) dan tampilan [rooms/scan.blade.php](resources/views/rooms/scan.blade.php):
  - User yang **belum scan absen masuk** hari ini tidak dapat melakukan scan masuk ruangan.
  - User yang **sudah scan absen pulang** tidak dapat melakukan scan masuk ruangan lagi (namun tetap dapat menutup/scan keluar ruangan bila masih ada sesi aktif).
  - **Admin dikecualikan** agar tetap memiliki akses penuh untuk keperluan development dan pengujian.

---

## [v1.4.0] - 2026-12-05
### Ditambahkan
- Menampilkan versi aktif dan modal riwayat **Log Versi** di footer seluruh halaman aplikasi melalui [config/version.php](config/version.php) dan [version-footer.blade.php](resources/views/partials/version-footer.blade.php).

---

## [v1.3.2] - 2026-12-05
### Ditambahkan
- Memisahkan seeder denah ke [SchoolFloorplanSeeder.php](database/seeders/SchoolFloorplanSeeder.php) (idempoten dengan `updateOrCreate` untuk 8 gedung `GD-1`–`GD-8` dan 57 ruangan).
- Menambahkan migrasi sinkronisasi [2026_12_05_163000_sync_school_floorplan_buildings_and_rooms.php](database/migrations/2026_12_05_163000_sync_school_floorplan_buildings_and_rooms.php) agar data seluruh gedung & ruangan otomatis masuk saat `php artisan migrate --force` dijalankan di server (sekaligus menonaktifkan gedung dummy lama `GD-A`–`GD-C` bila masih ada).

---

## [v1.3.1] - 2026-12-05
### Diperbaiki
- Memperbaiki sistem rendering label pada [iso-office-map.js](resources/js/iso-office-map.js) menjadi **2-Pass Overlay Rendering + Anti-Overlap Resolver** sehingga nama ruangan, nama gedung, dan bubble avatar selalu berada di lapisan teratas (tidak lagi tertutup dinding cutaway ruangan di depannya maupun saling bertumpuk).
- Menambahkan area klik pada kedua sayap bangunan L-shape `GD-2`.

---

## [v1.3.0] - 2026-12-05
### Ditambahkan
- **AI-Office Isometric Simulator ([iso-office-map.js](resources/js/iso-office-map.js)):** Mengganti renderer map menjadi mesin Canvas Isometrik 60fps lengkap dengan pan & zoom, dinding cutaway ruangan, jendela/AC/papan tulis, dan **properti interior ruangan otomatis** (meja guru & siswa, komputer lab menyala, rak buku perpustakaan, sajadah & mimbar mushola, panggung aula, peralatan gym, mesin jahit, serta sofa ruang kepala sekolah) melalui kolom `rooms.props`.
- **Studio & Konversi Gambar Denah ([MapStudioController.php](app/Http/Controllers/Admin/MapStudioController.php), [map-studio.blade.php](resources/views/admin/map-studio.blade.php)):** Admin kini dapat mengunggah gambar denah, menjalankan **Deteksi Otomatis Blok Warna** atau menggambar blok ruangan langsung di atas gambar denah, memilih preset properti ruangan, melihat preview isometrik secara langsung, dan mengonversinya ke database.

### Diubah
- Mengganti label **Overview Kampus** menjadi **Overview Sekolah** pada [map/index.blade.php](resources/views/map/index.blade.php) dan memastikan seluruh 8 gedung, kantin 1–4, toilet, lapangan basket, lapangan tengah, lapangan bola hijau, Gedung G Univ Djuanda, FILKOM, serta mini-avatar aktif tampil lengkap.

---

## [v1.2.0] - 2026-12-05
### Diperbarui
- Menerapkan denah resmi sekolah **Denah Kelas 2026-2027 (Gedung 1 – Gedung 8)** ke dalam [DatabaseSeeder.php](database/seeders/DatabaseSeeder.php): 8 gedung terpisah (`GD-1` s/d `GD-8`) dan 57 ruangan beserta kode (`G1.1.1` – `G8.2.1`), lantai, warna per lantai (Biru Lt.1, Kuning Lt.2, Hijau Lt.3), serta koordinat isometrik & GPS.
- Meningkatkan tampilan **Simulasi Map Sekolah Isometrik** di [map/index.blade.php](resources/views/map/index.blade.php) dan [MapSimulationController.php](app/Http/Controllers/MapSimulationController.php):
  - Overview Kampus isometrik menampilkan seluruh 8 gedung (termasuk Gedung 2 berbentuk L), Lapangan Basket, Lapangan Tengah, Lapangan Bola Hijau, area Kantin, Gedung G Univ Djuanda, dan FILKOM.
  - Depth sorting isometrik untuk gedung dan ruangan per lantai serta tombol modal referensi **Denah Asli 2D** ([denah-sekolah.png](public/images/denah-sekolah.png)).

---

## [v1.1.1] - 2026-12-04
### Diperbaiki
- Membuat command `php artisan qr:admin` lebih tangguh di server produksi/staging (aman jika ekstensi PHP `gd` belum aktif, otomatis fallback ke output SVG/HTML dan tetap mencetak payload terenkripsi).
- Mengaktifkan `trustProxies(at: '*')` di [bootstrap/app.php](bootstrap/app.php) serta menggunakan path relatif pada `fetch` login QR agar verifikasi tetap berjalan mulus di balik reverse proxy HTTPS.

---

## [v1.1.0] - 2026-12-04
### Diubah
- Memindahkan alur instalasi PWA / shortcut layar utama HP ke halaman khusus `/install` ([install.blade.php](resources/views/install.blade.php)).
- Menghapus banner/card instalasi PWA global dari layout utama ([app.blade.php](resources/views/layouts/app.blade.php)) agar tidak tampil di setiap halaman aplikasi.

### Pengujian
- Menambahkan pengujian fitur untuk route `/install` dan verifikasi halaman aplikasi bebas banner install pada [ExampleTest.php](tests/Feature/ExampleTest.php).

---

## [v1.0.0] - 2026-12-04
### Ditambahkan
- **Fondasi Laravel 13 & Mobile-First PWA:** Layout responsif mirip aplikasi native dengan Bottom Navigation Bar, `public/manifest.webmanifest`, Service Worker (`public/sw.js`), dan ikon PWA (`public/icons/icon-192.png`, `icon-512.png`).
- **Autentikasi QR Code Terenkripsi:** Login khusus scan QR (tanpa username dan password) untuk Guru, Staff, Petugas, dan Admin melalui `QrTokenService` dan `QrLoginController`, serta command `php artisan qr:admin` (`GenerateAdminQrCommand`) untuk bootstrap/pemulihan QR Admin.
- **Halaman Guru & Staff:** Menampilkan foto profil, biodata, jabatan, tugas tambahan, mata pelajaran yang diampu, jadwal mengajar (Guru), dan ruangan kerja beserta shift (Staff).
- **Absensi Masuk/Pulang & Ruangan + GPS:**
  - Scan QR statis absensi harian dengan pembatasan rentang jam masuk/pulang dan maksimal 2 kali scan per hari (`AttendanceService`).
  - Scan QR statis ruangan untuk masuk (mengaktifkan floating bar, timer berjalan, dan pelacakan GPS berkala) serta scan kedua di ruangan yang sama untuk menghentikan timer dan GPS (`RoomActivityService`, `GpsService`).
- **Simulasi Map Sekolah Isometrik Multi-Gedung:** Peta isometrik 2.5D dengan tampilan Overview Kampus (3 gedung terpisah) dan tampilan Per-Gedung & Lantai lengkap dengan avatar animatif dan status validasi GPS real-time (`MapSimulationController`).
- **Fitur Petugas & Admin:** Kelola jadwal pelajaran guru dan ruangan kerja staff (`AcademicAssignmentController`), master data warga sekolah & gedung/ruangan, pusat cetak QR (`qr-center`), import data CSV (`CsvImportService`), laporan dengan Chart.js, export Excel `.xlsx` (`ExcelExportService`), dan seeder data dummy (`DatabaseSeeder`).
- **Lapor Tidak Masuk:** Form laporan izin/sakit/dinas luar yang terhubung langsung ke chat WhatsApp tujuan (`LeaveReportController`).

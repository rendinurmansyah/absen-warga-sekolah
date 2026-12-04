# Changelog & Log Versi

Semua perubahan penting pada proyek **Absensi Warga Sekolah** dicatat di dokumen ini.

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

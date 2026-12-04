<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\GpsStatus;
use App\Enums\LeaveType;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Building;
use App\Models\LeaveReport;
use App\Models\Room;
use App\Models\RoomActivity;
use App\Models\Schedule;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'school_name' => 'SMA Negeri Nusantara 1',
            'school_address' => 'Jl. Pendidikan No. 1, Jakarta',
            'check_in_start' => '06:00',
            'check_in_end' => '08:30',
            'late_after' => '07:15',
            'check_out_start' => '13:30',
            'check_out_end' => '17:30',
            'wa_target_number' => '6281234567890',
            'school_lat' => '-6.2087634',
            'school_lng' => '106.8455990',
            'attendance_qr_token' => 'GATE-ABSEN-SEKOLAH-2026',
        ];

        foreach ($settings as $key => $value) {
            Setting::setValue($key, $value);
        }

        // Gedung A: Utama & Administrasi
        $gedungA = Building::create([
            'code' => 'GD-A',
            'name' => 'Gedung A (Utama)',
            'description' => 'Pusat administrasi, ruang guru, dan kelas utama',
            'floors' => 2,
            'iso_x' => 110,
            'iso_y' => 130,
            'iso_w' => 190,
            'iso_h' => 130,
            'color' => '#2563eb',
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'radius_meters' => 70,
        ]);

        // Gedung B: Laboratorium & Praktik
        $gedungB = Building::create([
            'code' => 'GD-B',
            'name' => 'Gedung B (Lab & Sains)',
            'description' => 'Laboratorium komputer, sains, dan multimedia',
            'floors' => 2,
            'iso_x' => 360,
            'iso_y' => 110,
            'iso_w' => 170,
            'iso_h' => 120,
            'color' => '#059669',
            'latitude' => -6.2085200,
            'longitude' => 106.8458900,
            'radius_meters' => 70,
        ]);

        // Gedung C: Perpustakaan & UKS
        $gedungC = Building::create([
            'code' => 'GD-C',
            'name' => 'Gedung C (Perpus & Aula)',
            'description' => 'Perpustakaan sekolah, ruang UKS, dan aula serbaguna',
            'floors' => 1,
            'iso_x' => 240,
            'iso_y' => 300,
            'iso_w' => 180,
            'iso_h' => 110,
            'color' => '#d97706',
            'latitude' => -6.2090100,
            'longitude' => 106.8457200,
            'radius_meters' => 70,
        ]);

        // Ruangan Gedung A
        $a101 = Room::create([
            'building_id' => $gedungA->id,
            'floor' => 1,
            'code' => 'A-101',
            'name' => 'Ruang Kepala Sekolah',
            'type' => 'kantor',
            'qr_token' => 'RM-A101-KEPSEK',
            'iso_x' => 70,
            'iso_y' => 80,
            'iso_w' => 140,
            'iso_h' => 100,
            'color' => '#3b82f6',
            'latitude' => -6.2087400,
            'longitude' => 106.8455600,
            'radius_meters' => 40,
        ]);
        $a102 = Room::create([
            'building_id' => $gedungA->id,
            'floor' => 1,
            'code' => 'A-102',
            'name' => 'Ruang Tata Usaha',
            'type' => 'kantor',
            'qr_token' => 'RM-A102-TU',
            'iso_x' => 240,
            'iso_y' => 80,
            'iso_w' => 150,
            'iso_h' => 100,
            'color' => '#6366f1',
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'radius_meters' => 40,
        ]);
        $a103 = Room::create([
            'building_id' => $gedungA->id,
            'floor' => 1,
            'code' => 'A-103',
            'name' => 'Ruang Guru',
            'type' => 'kantor',
            'qr_token' => 'RM-A103-GURU',
            'iso_x' => 70,
            'iso_y' => 210,
            'iso_w' => 170,
            'iso_h' => 110,
            'color' => '#0ea5e9',
            'latitude' => -6.2087800,
            'longitude' => 106.8456200,
            'radius_meters' => 40,
        ]);
        $a104 = Room::create([
            'building_id' => $gedungA->id,
            'floor' => 1,
            'code' => 'A-104',
            'name' => 'Pos Piket & Lobi',
            'type' => 'kantor',
            'qr_token' => 'RM-A104-PIKET',
            'iso_x' => 260,
            'iso_y' => 210,
            'iso_w' => 130,
            'iso_h' => 110,
            'color' => '#14b8a6',
            'latitude' => -6.2087950,
            'longitude' => 106.8456400,
            'radius_meters' => 40,
        ]);
        $a201 = Room::create([
            'building_id' => $gedungA->id,
            'floor' => 2,
            'code' => 'A-201',
            'name' => 'Kelas X-A',
            'type' => 'kelas',
            'qr_token' => 'RM-A201-XA',
            'iso_x' => 70,
            'iso_y' => 90,
            'iso_w' => 145,
            'iso_h' => 105,
            'color' => '#2563eb',
            'latitude' => -6.2087500,
            'longitude' => 106.8455800,
            'radius_meters' => 40,
        ]);
        $a202 = Room::create([
            'building_id' => $gedungA->id,
            'floor' => 2,
            'code' => 'A-202',
            'name' => 'Kelas X-B',
            'type' => 'kelas',
            'qr_token' => 'RM-A202-XB',
            'iso_x' => 240,
            'iso_y' => 90,
            'iso_w' => 145,
            'iso_h' => 105,
            'color' => '#2563eb',
            'latitude' => -6.2087650,
            'longitude' => 106.8456100,
            'radius_meters' => 40,
        ]);
        $a203 = Room::create([
            'building_id' => $gedungA->id,
            'floor' => 2,
            'code' => 'A-203',
            'name' => 'Kelas XI-IPA 1',
            'type' => 'kelas',
            'qr_token' => 'RM-A203-XIIPA1',
            'iso_x' => 155,
            'iso_y' => 220,
            'iso_w' => 155,
            'iso_h' => 105,
            'color' => '#4f46e5',
            'latitude' => -6.2087850,
            'longitude' => 106.8456250,
            'radius_meters' => 40,
        ]);

        // Ruangan Gedung B
        $b101 = Room::create([
            'building_id' => $gedungB->id,
            'floor' => 1,
            'code' => 'B-101',
            'name' => 'Lab Komputer 1',
            'type' => 'lab',
            'qr_token' => 'RM-B101-LABKOM1',
            'iso_x' => 80,
            'iso_y' => 110,
            'iso_w' => 150,
            'iso_h' => 110,
            'color' => '#10b981',
            'latitude' => -6.2085100,
            'longitude' => 106.8458700,
            'radius_meters' => 40,
        ]);
        $b102 = Room::create([
            'building_id' => $gedungB->id,
            'floor' => 1,
            'code' => 'B-102',
            'name' => 'Lab Komputer 2',
            'type' => 'lab',
            'qr_token' => 'RM-B102-LABKOM2',
            'iso_x' => 255,
            'iso_y' => 110,
            'iso_w' => 150,
            'iso_h' => 110,
            'color' => '#059669',
            'latitude' => -6.2085300,
            'longitude' => 106.8459100,
            'radius_meters' => 40,
        ]);
        $b201 = Room::create([
            'building_id' => $gedungB->id,
            'floor' => 2,
            'code' => 'B-201',
            'name' => 'Lab IPA Terpadu',
            'type' => 'lab',
            'qr_token' => 'RM-B201-LABIPA',
            'iso_x' => 140,
            'iso_y' => 120,
            'iso_w' => 190,
            'iso_h' => 120,
            'color' => '#0d9488',
            'latitude' => -6.2085200,
            'longitude' => 106.8458900,
            'radius_meters' => 40,
        ]);

        // Ruangan Gedung C
        $c101 = Room::create([
            'building_id' => $gedungC->id,
            'floor' => 1,
            'code' => 'C-101',
            'name' => 'Perpustakaan',
            'type' => 'perpus',
            'qr_token' => 'RM-C101-PERPUS',
            'iso_x' => 75,
            'iso_y' => 100,
            'iso_w' => 150,
            'iso_h' => 110,
            'color' => '#f59e0b',
            'latitude' => -6.2090000,
            'longitude' => 106.8457000,
            'radius_meters' => 40,
        ]);
        $c102 = Room::create([
            'building_id' => $gedungC->id,
            'floor' => 1,
            'code' => 'C-102',
            'name' => 'Ruang UKS',
            'type' => 'kantor',
            'qr_token' => 'RM-C102-UKS',
            'iso_x' => 250,
            'iso_y' => 100,
            'iso_w' => 130,
            'iso_h' => 110,
            'color' => '#ef4444',
            'latitude' => -6.2090200,
            'longitude' => 106.8457400,
            'radius_meters' => 40,
        ]);

        // Users
        User::create([
            'nip' => 'ADM001',
            'name' => 'Rendy Pratama (Admin)',
            'email' => 'admin@sekolah.sch.id',
            'role' => UserRole::Admin,
            'phone' => '081200000001',
            'gender' => 'L',
            'address' => 'Jakarta Selatan',
            'position' => 'Administrator Sistem',
            'additional_duty' => 'Kepala Tim IT Sekolah',
            'subjects' => [],
            'qr_secret' => 'ADMIN-QR-SECRET-KEY-001',
        ]);

        User::create([
            'nip' => 'PTG001',
            'name' => 'Budi Santoso',
            'email' => 'piket@sekolah.sch.id',
            'role' => UserRole::Petugas,
            'phone' => '081200000002',
            'gender' => 'L',
            'address' => 'Jakarta Timur',
            'position' => 'Koordinator Piket',
            'additional_duty' => 'Monitoring Kedisiplinan',
            'subjects' => [],
            'work_room_id' => $a104->id,
            'work_shift' => 'Piket Pagi (06:30 - 15:00)',
            'qr_secret' => 'PETUGAS-QR-SECRET-KEY-001',
        ]);

        $guru1 = User::create([
            'nip' => '198501012010011001',
            'name' => 'Siti Aminah, S.Pd',
            'email' => 'siti@sekolah.sch.id',
            'role' => UserRole::Guru,
            'phone' => '081234560011',
            'gender' => 'P',
            'address' => 'Jl. Melati No. 12',
            'position' => 'Guru Matematika',
            'additional_duty' => 'Wali Kelas X-A',
            'subjects' => ['Matematika Wajib', 'Matematika Peminatan'],
            'qr_secret' => 'GURU-QR-SECRET-KEY-001',
        ]);

        $guru2 = User::create([
            'nip' => '198804152014021002',
            'name' => 'Ahmad Fauzi, M.Kom',
            'email' => 'fauzi@sekolah.sch.id',
            'role' => UserRole::Guru,
            'phone' => '081234560012',
            'gender' => 'L',
            'address' => 'Jl. Anggrek No. 5',
            'position' => 'Guru Informatika',
            'additional_duty' => 'Kepala Lab Komputer',
            'subjects' => ['Informatika', 'Pemrograman Web'],
            'qr_secret' => 'GURU-QR-SECRET-KEY-002',
        ]);

        $guru3 = User::create([
            'nip' => '199109202018032003',
            'name' => 'Dewi Lestari, S.Si',
            'email' => 'dewi@sekolah.sch.id',
            'role' => UserRole::Guru,
            'phone' => '081234560013',
            'gender' => 'P',
            'address' => 'Jl. Kenanga No. 8',
            'position' => 'Guru Biologi & Kimia',
            'additional_duty' => 'Pembina KIR',
            'subjects' => ['Biologi', 'IPA Terpadu'],
            'qr_secret' => 'GURU-QR-SECRET-KEY-003',
        ]);

        $staff1 = User::create([
            'nip' => '199205102019011004',
            'name' => 'Andi Wijaya',
            'email' => 'andi.tu@sekolah.sch.id',
            'role' => UserRole::Staff,
            'phone' => '081234560014',
            'gender' => 'L',
            'address' => 'Jl. Dahlia No. 19',
            'position' => 'Staff Tata Usaha',
            'additional_duty' => 'Operator Dapodik',
            'subjects' => [],
            'work_room_id' => $a102->id,
            'work_shift' => 'Senin - Jumat (07:00 - 15:30)',
            'qr_secret' => 'STAFF-QR-SECRET-KEY-001',
        ]);

        $staff2 = User::create([
            'nip' => '199411032020012005',
            'name' => 'Rina Kartika',
            'email' => 'rina.perpus@sekolah.sch.id',
            'role' => UserRole::Staff,
            'phone' => '081234560015',
            'gender' => 'P',
            'address' => 'Jl. Mawar No. 3',
            'position' => 'Pustakawan',
            'additional_duty' => 'Pengelola Koleksi Digital',
            'subjects' => [],
            'work_room_id' => $c101->id,
            'work_shift' => 'Senin - Jumat (07:00 - 15:00)',
            'qr_secret' => 'STAFF-QR-SECRET-KEY-002',
        ]);

        // Jadwal mengajar untuk guru
        $todayDay = (int) now()->dayOfWeekIso;
        $days = array_unique([$todayDay, 1, 2, 3, 4, 5]);
        foreach ($days as $day) {
            Schedule::create([
                'user_id' => $guru1->id,
                'room_id' => $a201->id,
                'day_of_week' => $day,
                'start_time' => '07:30:00',
                'end_time' => '09:00:00',
                'subject_name' => 'Matematika Wajib',
                'class_name' => 'X-A',
            ]);
            Schedule::create([
                'user_id' => $guru1->id,
                'room_id' => $a202->id,
                'day_of_week' => $day,
                'start_time' => '09:30:00',
                'end_time' => '11:00:00',
                'subject_name' => 'Matematika Peminatan',
                'class_name' => 'X-B',
            ]);
            Schedule::create([
                'user_id' => $guru2->id,
                'room_id' => $b101->id,
                'day_of_week' => $day,
                'start_time' => '07:30:00',
                'end_time' => '09:45:00',
                'subject_name' => 'Informatika',
                'class_name' => 'XI-IPA 1',
            ]);
            Schedule::create([
                'user_id' => $guru3->id,
                'room_id' => $b201->id,
                'day_of_week' => $day,
                'start_time' => '10:00:00',
                'end_time' => '11:30:00',
                'subject_name' => 'Biologi',
                'class_name' => 'XI-IPA 1',
            ]);
        }

        // Sample kehadiran hari ini & aktivitas ruangan agar simulasi map langsung terlihat hidup
        Attendance::create([
            'user_id' => $guru1->id,
            'date' => today(),
            'check_in_at' => now()->setTime(6, 55),
            'scan_count' => 1,
            'status' => AttendanceStatus::Hadir,
            'is_late' => false,
            'is_valid' => false,
        ]);

        Attendance::create([
            'user_id' => $guru2->id,
            'date' => today(),
            'check_in_at' => now()->setTime(7, 5),
            'scan_count' => 1,
            'status' => AttendanceStatus::Hadir,
            'is_late' => false,
            'is_valid' => false,
        ]);

        Attendance::create([
            'user_id' => $staff1->id,
            'date' => today(),
            'check_in_at' => now()->setTime(6, 50),
            'scan_count' => 1,
            'status' => AttendanceStatus::Hadir,
            'is_late' => false,
            'is_valid' => false,
        ]);

        RoomActivity::create([
            'user_id' => $guru1->id,
            'room_id' => $a201->id,
            'entered_at' => now()->subMinutes(18),
            'entry_lat' => $a201->latitude,
            'entry_lng' => $a201->longitude,
            'last_lat' => $a201->latitude,
            'last_lng' => $a201->longitude,
            'last_accuracy' => 8.5,
            'last_distance_meters' => 4.2,
            'last_gps_status' => GpsStatus::Valid,
            'last_gps_at' => now()->subSeconds(10),
            'status' => 'active',
        ]);

        RoomActivity::create([
            'user_id' => $guru2->id,
            'room_id' => $b101->id,
            'entered_at' => now()->subMinutes(11),
            'entry_lat' => $b101->latitude,
            'entry_lng' => $b101->longitude,
            'last_lat' => $b101->latitude,
            'last_lng' => $b101->longitude,
            'last_accuracy' => 12.0,
            'last_distance_meters' => 6.8,
            'last_gps_status' => GpsStatus::Valid,
            'last_gps_at' => now()->subSeconds(8),
            'status' => 'active',
        ]);

        RoomActivity::create([
            'user_id' => $staff1->id,
            'room_id' => $a102->id,
            'entered_at' => now()->subMinutes(34),
            'entry_lat' => $a102->latitude,
            'entry_lng' => $a102->longitude,
            'last_lat' => $a102->latitude,
            'last_lng' => $a102->longitude,
            'last_accuracy' => 10.0,
            'last_distance_meters' => 5.0,
            'last_gps_status' => GpsStatus::Valid,
            'last_gps_at' => now()->subSeconds(12),
            'status' => 'active',
        ]);

        // Riwayat dummy 5 hari ke belakang untuk grafik dashboard & laporan Excel
        foreach ([1, 2, 3, 4, 5] as $daysAgo) {
            $pastDate = today()->subDays($daysAgo);
            foreach ([$guru1, $guru2, $staff1, $staff2] as $idx => $person) {
                $isLate = ($daysAgo % 2 === 0 && $idx === 1);
                Attendance::create([
                    'user_id' => $person->id,
                    'date' => $pastDate,
                    'check_in_at' => $pastDate->copy()->setTime($isLate ? 7 : 6, $isLate ? 25 : 50 + $idx),
                    'check_out_at' => $pastDate->copy()->setTime(14, 15 + $idx),
                    'scan_count' => 2,
                    'status' => AttendanceStatus::Sah,
                    'is_late' => $isLate,
                    'is_valid' => true,
                ]);
            }

            RoomActivity::create([
                'user_id' => $guru1->id,
                'room_id' => $a201->id,
                'entered_at' => $pastDate->copy()->setTime(7, 30),
                'exited_at' => $pastDate->copy()->setTime(9, 0),
                'duration_seconds' => 5400,
                'last_gps_status' => GpsStatus::Valid,
                'last_gps_at' => $pastDate->copy()->setTime(9, 0),
                'status' => 'completed',
            ]);
        }

        // Contoh laporan tidak masuk / izin
        LeaveReport::create([
            'user_id' => $guru3->id,
            'date' => today(),
            'type' => LeaveType::DinasLuar,
            'reason' => 'Mengikuti MGMP Biologi tingkat kota.',
            'wa_sent_at' => now()->subHours(2),
            'status' => 'reported',
        ]);
    }
}

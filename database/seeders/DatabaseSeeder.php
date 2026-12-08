<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\GpsStatus;
use App\Enums\LeaveType;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\LeaveReport;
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
            'school_name' => 'SMK Negeri / Sekolah Terpadu (Denah 2026-2027)',
            'school_address' => 'Kawasan Pendidikan Terpadu',
            'check_in_start' => '06:00',
            'check_in_end' => '08:30',
            'late_after' => '07:15',
            'check_out_start' => '13:30',
            'check_out_end' => '17:30',
            'wa_target_number' => '6281234567890',
            'school_lat' => '-6.6470000',
            'school_lng' => '106.8470000',
            'school_radius_meters' => '50',
            'gps_max_accuracy_meters' => '35',
            'gps_strict_margin_meters' => '2',
            'attendance_qr_token' => 'GATE-ABSEN-SEKOLAH-2026',
            'out_permit_qr_token' => 'OUT-IZIN-SEKOLAH-2026',
        ];

        foreach ($settings as $key => $value) {
            Setting::setValue($key, $value);
        }

        $roomsByCode = (new SchoolFloorplanSeeder)->run();

        // Users
        User::query()->updateOrCreate(
            ['nip' => 'ADM001'],
            [
                'name' => 'Rendy Pratama (Admin)',
                'email' => 'admin@sekolah.sch.id',
                'role' => UserRole::Admin,
                'phone' => '081200000001',
                'gender' => 'L',
                'address' => 'Bogor',
                'position' => 'Administrator Sistem',
                'additional_duty' => 'Kepala Tim IT Sekolah',
                'subjects' => [],
                'qr_secret' => 'ADMIN-QR-SECRET-KEY-001',
            ]
        );

        User::query()->updateOrCreate(
            ['nip' => 'KPS001'],
            [
                'name' => 'Drs. H. Ahmad Fauzi, M.Pd',
                'email' => 'kepsek@sekolah.sch.id',
                'role' => UserRole::Kepsek,
                'phone' => '081200000010',
                'gender' => 'L',
                'address' => 'Bogor',
                'position' => 'Kepala Sekolah',
                'additional_duty' => 'Pimpinan Satuan Pendidikan',
                'subjects' => [],
                'work_room_id' => $roomsByCode['G1.1.2']->id ?? null,
                'qr_secret' => 'KEPSEK-QR-SECRET-KEY-001',
            ]
        );

        User::query()->updateOrCreate(
            ['nip' => 'KRK001'],
            [
                'name' => 'Dewi Lestari, M.Pd',
                'email' => 'kurikulum@sekolah.sch.id',
                'role' => UserRole::Kurikulum,
                'phone' => '081200000011',
                'gender' => 'P',
                'address' => 'Bogor Barat',
                'position' => 'Wakasek Kurikulum',
                'additional_duty' => 'Pengelola Jadwal Akademik',
                'subjects' => [],
                'work_room_id' => $roomsByCode['G1.1.3']->id ?? null,
                'qr_secret' => 'KURIKULUM-QR-SECRET-KEY-001',
            ]
        );

        User::query()->updateOrCreate(
            ['nip' => 'PTG001'],
            [
                'name' => 'Budi Santoso',
                'email' => 'kepegawaian@sekolah.sch.id',
                'role' => UserRole::Petugas,
                'phone' => '081200000002',
                'gender' => 'L',
                'address' => 'Bogor Timur',
                'position' => 'Staf Kepegawaian',
                'additional_duty' => 'Pengelola Data & Presensi Pegawai',
                'subjects' => [],
                'work_room_id' => $roomsByCode['G1.1.4']->id ?? $roomsByCode['G1.1.1']->id,
                'work_shift' => 'Pagi (06:30 - 15:00)',
                'qr_secret' => 'PETUGAS-QR-SECRET-KEY-001',
            ]
        );

        $guru1 = User::query()->updateOrCreate(
            ['nip' => '198501012010011001'],
            [
                'name' => 'Siti Aminah, S.Pd',
                'email' => 'siti@sekolah.sch.id',
                'role' => UserRole::Guru,
                'phone' => '081234560011',
                'gender' => 'P',
                'address' => 'Jl. Melati No. 12',
                'position' => 'Guru Matematika & MP',
                'additional_duty' => 'Wali Kelas X MP 1',
                'subjects' => ['Matematika', 'Manajemen Perkantoran'],
                'qr_secret' => 'GURU-QR-SECRET-KEY-001',
            ]
        );

        $guru2 = User::query()->updateOrCreate(
            ['nip' => '198804152014021002'],
            [
                'name' => 'Ahmad Fauzi, M.Kom',
                'email' => 'fauzi@sekolah.sch.id',
                'role' => UserRole::Guru,
                'phone' => '081234560012',
                'gender' => 'L',
                'address' => 'Jl. Anggrek No. 5',
                'position' => 'Guru Produktif RPL & TKJ',
                'additional_duty' => 'Kepala Lab. Komp. 1',
                'subjects' => ['Pemrograman Web', 'Basis Data'],
                'qr_secret' => 'GURU-QR-SECRET-KEY-002',
            ]
        );

        $guru3 = User::query()->updateOrCreate(
            ['nip' => '199109202018032003'],
            [
                'name' => 'Dewi Lestari, S.Pd',
                'email' => 'dewi@sekolah.sch.id',
                'role' => UserRole::Guru,
                'phone' => '081234560013',
                'gender' => 'P',
                'address' => 'Jl. Kenanga No. 8',
                'position' => 'Guru Bahasa Jepang & BR',
                'additional_duty' => 'Pembina Klub Bahasa',
                'subjects' => ['Bahasa Jepang', 'Bisnis Ritel'],
                'qr_secret' => 'GURU-QR-SECRET-KEY-003',
            ]
        );

        $staff1 = User::query()->updateOrCreate(
            ['nip' => '199205102019011004'],
            [
                'name' => 'Andi Wijaya',
                'email' => 'andi.tu@sekolah.sch.id',
                'role' => UserRole::Staff,
                'phone' => '081234560014',
                'gender' => 'L',
                'address' => 'Jl. Dahlia No. 19',
                'position' => 'Staff TU & PMB',
                'additional_duty' => 'Operator Dapodik',
                'subjects' => [],
                'work_room_id' => $roomsByCode['G1.1.4']->id,
                'work_shift' => 'Senin - Jumat (07:00 - 15:30)',
                'qr_secret' => 'STAFF-QR-SECRET-KEY-001',
            ]
        );

        $staff2 = User::query()->updateOrCreate(
            ['nip' => '199411032020012005'],
            [
                'name' => 'Rina Kartika',
                'email' => 'rina.perpus@sekolah.sch.id',
                'role' => UserRole::Staff,
                'phone' => '081234560015',
                'gender' => 'P',
                'address' => 'Jl. Mawar No. 3',
                'position' => 'Pustakawan',
                'additional_duty' => 'Pengelola Perpustakaan Gedung 5',
                'subjects' => [],
                'work_room_id' => $roomsByCode['G5.1.5']->id,
                'work_shift' => 'Senin - Jumat (07:00 - 15:00)',
                'qr_secret' => 'STAFF-QR-SECRET-KEY-002',
            ]
        );

        // Jadwal mengajar untuk guru sesuai ruangan denah (hindari duplikasi jika di-seed ulang)
        if (Schedule::query()->count() === 0) {
            $todayDay = (int) now()->dayOfWeekIso;
            $days = array_unique([$todayDay, 1, 2, 3, 4, 5]);
            foreach ($days as $day) {
                Schedule::create([
                    'user_id' => $guru1->id,
                    'room_id' => $roomsByCode['G2.3.1']->id,
                    'day_of_week' => $day,
                    'start_time' => '07:30:00',
                    'end_time' => '09:00:00',
                    'subject_name' => 'Matematika',
                    'class_name' => 'X MP 1',
                ]);
                Schedule::create([
                    'user_id' => $guru1->id,
                    'room_id' => $roomsByCode['G6.1.1']->id,
                    'day_of_week' => $day,
                    'start_time' => '09:30:00',
                    'end_time' => '11:00:00',
                    'subject_name' => 'Matematika',
                    'class_name' => 'XI MP 1',
                ]);
                Schedule::create([
                    'user_id' => $guru2->id,
                    'room_id' => $roomsByCode['G4.2.2']->id,
                    'day_of_week' => $day,
                    'start_time' => '07:30:00',
                    'end_time' => '09:45:00',
                    'subject_name' => 'Pemrograman Web',
                    'class_name' => 'XI RPL 1',
                ]);
                Schedule::create([
                    'user_id' => $guru2->id,
                    'room_id' => $roomsByCode['G3.2.1']->id,
                    'day_of_week' => $day,
                    'start_time' => '10:00:00',
                    'end_time' => '12:00:00',
                    'subject_name' => 'Basis Data',
                    'class_name' => 'XII RPL 1',
                ]);
                Schedule::create([
                    'user_id' => $guru3->id,
                    'room_id' => $roomsByCode['G8.2.1']->id,
                    'day_of_week' => $day,
                    'start_time' => '08:00:00',
                    'end_time' => '09:30:00',
                    'subject_name' => 'Bahasa Jepang',
                    'class_name' => 'Kelas Jepang',
                ]);
            }
        }

        if (Attendance::query()->count() === 0) {
            foreach ([$guru1, $guru2, $staff1, $staff2] as $idx => $person) {
                Attendance::create([
                    'user_id' => $person->id,
                    'date' => today(),
                    'check_in_at' => now()->setTime(6, 50 + ($idx * 4)),
                    'scan_count' => 1,
                    'status' => AttendanceStatus::Hadir,
                    'is_late' => false,
                    'is_valid' => false,
                ]);
            }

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
                    'room_id' => $roomsByCode['G2.3.1']->id,
                    'entered_at' => $pastDate->copy()->setTime(7, 30),
                    'exited_at' => $pastDate->copy()->setTime(9, 0),
                    'duration_seconds' => 5400,
                    'last_gps_status' => GpsStatus::Valid,
                    'last_gps_at' => $pastDate->copy()->setTime(9, 0),
                    'status' => 'completed',
                ]);
            }
        }

        if (RoomActivity::query()->where('status', 'active')->count() === 0) {
            $liveSeeds = [
                [$guru1, $roomsByCode['G2.3.1'], 18],
                [$guru2, $roomsByCode['G4.2.2'], 11],
                [$staff1, $roomsByCode['G1.1.4'], 34],
                [$staff2, $roomsByCode['G5.1.5'], 26],
            ];

            foreach ($liveSeeds as [$person, $room, $minsAgo]) {
                RoomActivity::create([
                    'user_id' => $person->id,
                    'room_id' => $room->id,
                    'entered_at' => now()->subMinutes($minsAgo),
                    'entry_lat' => $room->latitude,
                    'entry_lng' => $room->longitude,
                    'last_lat' => $room->latitude,
                    'last_lng' => $room->longitude,
                    'last_accuracy' => 8.5,
                    'last_distance_meters' => 4.2,
                    'last_gps_status' => GpsStatus::Valid,
                    'last_gps_at' => now()->subSeconds(10),
                    'status' => 'active',
                ]);
            }
        }

        if (LeaveReport::query()->count() === 0) {
            LeaveReport::create([
                'user_id' => $guru3->id,
                'date' => today(),
                'type' => LeaveType::DinasLuar,
                'reason' => 'Mengikuti MGMP Bahasa Jepang tingkat kota.',
                'wa_sent_at' => now()->subHours(2),
                'status' => 'reported',
            ]);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Enums\EmploymentType;
use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed baseline settings and initial administrator account for a fresh production deployment.
     */
    public function run(): void
    {
        $defaults = [
            'app_name' => 'Absensi Warga Sekolah',
            'app_short_name' => 'AbsenSekolah',
            'school_name' => 'Sekolah Kita',
            'school_address' => '',
            'check_in_start' => '06:00',
            'check_in_end' => '08:30',
            'late_after' => '07:15',
            'check_out_start' => '13:30',
            'check_out_end' => '17:30',
            'gtt_check_in_early_minutes' => '30',
            'gtt_late_after_minutes' => '15',
            'gtt_check_in_late_limit_minutes' => '120',
            'gtt_check_out_early_minutes' => '0',
            'gtt_check_out_late_minutes' => '120',
            'wa_target_number' => '6281234567890',
            'school_radius_meters' => '50',
            'gps_max_accuracy_meters' => '35',
            'gps_strict_margin_meters' => '2',
            'attendance_qr_token' => Str::upper(Str::random(24)),
            'out_permit_qr_token' => Str::upper(Str::random(24)),
        ];

        foreach ($defaults as $key => $value) {
            Setting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        if (User::query()->where('role', UserRole::Admin->value)->doesntExist()) {
            User::create([
                'nip' => 'ADM001',
                'name' => 'Administrator Sekolah',
                'role' => UserRole::Admin,
                'employment_type' => EmploymentType::Tetap,
                'position' => 'Administrator Sistem',
                'subjects' => [],
                'is_active' => true,
            ]);
        }
    }
}

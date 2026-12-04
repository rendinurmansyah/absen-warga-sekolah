<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'date' => today(),
            'check_in_at' => now()->setTime(7, 5),
            'check_out_at' => null,
            'scan_count' => 1,
            'status' => AttendanceStatus::BelumPulang,
            'is_late' => false,
            'is_valid' => false,
        ];
    }
}

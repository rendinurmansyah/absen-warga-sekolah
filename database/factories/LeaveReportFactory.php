<?php

namespace Database\Factories;

use App\Enums\LeaveType;
use App\Models\LeaveReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveReport>
 */
class LeaveReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'date' => today(),
            'type' => LeaveType::Izin,
            'reason' => fake()->sentence(),
            'status' => 'reported',
        ];
    }
}

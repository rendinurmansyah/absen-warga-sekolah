<?php

namespace Database\Factories;

use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'room_id' => Room::factory(),
            'day_of_week' => fake()->numberBetween(1, 5),
            'start_time' => '07:30:00',
            'end_time' => '09:00:00',
            'subject_name' => fake()->randomElement(['Matematika', 'Bahasa Indonesia', 'Fisika', 'Informatika']),
            'class_name' => fake()->randomElement(['X-A', 'XI-IPA 1', 'XII-IPS 2']),
            'notes' => null,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Enums\GpsStatus;
use App\Models\Room;
use App\Models\RoomActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomActivity>
 */
class RoomActivityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'room_id' => Room::factory(),
            'entered_at' => now()->subMinutes(15),
            'exited_at' => null,
            'duration_seconds' => 0,
            'last_gps_status' => GpsStatus::Valid,
            'last_gps_at' => now(),
            'status' => 'active',
        ];
    }
}

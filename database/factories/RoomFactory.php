<?php

namespace Database\Factories;

use App\Models\Building;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'building_id' => Building::factory(),
            'floor' => 1,
            'code' => 'RM-'.fake()->unique()->numerify('###'),
            'name' => 'Ruang '.fake()->word(),
            'type' => 'kelas',
            'qr_token' => 'RM-'.Str::upper(Str::random(16)),
            'iso_x' => 100,
            'iso_y' => 100,
            'iso_w' => 130,
            'iso_h' => 95,
            'color' => '#0ea5e9',
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'radius_meters' => 35,
            'is_active' => true,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Building;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Building>
 */
class BuildingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'GD-'.fake()->unique()->lexify('??'),
            'name' => 'Gedung '.fake()->word(),
            'description' => fake()->sentence(),
            'floors' => 2,
            'iso_x' => 120,
            'iso_y' => 120,
            'iso_w' => 180,
            'iso_h' => 120,
            'color' => '#2563eb',
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'radius_meters' => 80,
            'is_active' => true,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Enums\EmploymentType;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nip' => fake()->unique()->numerify('198#######20######'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => null,
            'role' => UserRole::Guru,
            'employment_type' => EmploymentType::Tetap,
            'phone' => '08'.fake()->numerify('1#########'),
            'gender' => fake()->randomElement(['L', 'P']),
            'address' => fake()->address(),
            'position' => 'Guru Mata Pelajaran',
            'additional_duty' => null,
            'subjects' => ['Matematika'],
            'qr_secret' => Str::random(32),
            'token_version' => 1,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Admin,
            'position' => 'Administrator Sistem',
            'subjects' => [],
        ]);
    }

    public function kepsek(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Kepsek,
            'position' => 'Kepala Sekolah',
            'subjects' => [],
        ]);
    }

    public function kurikulum(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Kurikulum,
            'position' => 'Wakasek Kurikulum',
            'subjects' => [],
        ]);
    }

    public function petugas(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Petugas,
            'position' => 'Staf Kepegawaian',
            'subjects' => [],
        ]);
    }

    public function staff(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Staff,
            'employment_type' => EmploymentType::Tetap,
            'position' => 'Staff Tata Usaha',
            'subjects' => [],
        ]);
    }

    public function guruTidakTetap(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Guru,
            'employment_type' => EmploymentType::TidakTetap,
            'position' => 'Guru Tidak Tetap (GTT)',
        ]);
    }
}

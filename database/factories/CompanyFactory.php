<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Company>
 */
class CompanyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->perusahaan(),
            'nama' => fake()->company(),
            'nib' => fake()->unique()->numerify('#############'),
            'deskripsi' => fake()->paragraph(),
            'lokasi' => fake()->city(),
            'alamat' => fake()->address(),
            'industri' => 'Teknologi Informasi',
            'website' => 'https://example.com',
            'pic_nama' => fake()->name(),
            'pic_jabatan' => 'HR Manager',
            'pic_phone' => '081234567890',
            'verification_status' => Company::VERIFICATION_VERIFIED,
            'verified_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'verification_status' => Company::VERIFICATION_PENDING,
            'verified_at' => null,
        ]);
    }
}

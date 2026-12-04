<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Job>
 */
class JobFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'judul' => fake()->jobTitle(),
            'deskripsi' => fake()->paragraphs(2, true),
            'lokasi' => fake()->city(),
            'tipe' => fake()->randomElement(['magang', 'paruh_waktu']),
            'deadline' => now()->addDays(14),
            'status' => 'buka',
        ];
    }
}

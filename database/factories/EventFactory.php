<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * Nilai tanggal, status, dan user_id dibuat eksplisit dan deterministik
     * (BUG-25/28): tidak memakai tanggal/status acak dan tidak meng-hardcode
     * user_id = 1 yang bisa melanggar foreign key.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'deskripsi' => fake()->text(),
            'tanggal' => now()->addDay()->toDateString(),
            'jam' => '19:00',
            'lokasi' => fake()->address(),
            'kategori' => 'Pertunjukan',
            'status' => 'belum selesai',
            'user_id' => User::factory(),
        ];
    }
}

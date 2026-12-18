<?php

namespace Database\Factories;

use App\Models\RecruitmentApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecruitmentApplication>
 */
class RecruitmentApplicationFactory extends Factory
{
    protected $model = RecruitmentApplication::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ic_name' => fake()->name(),
            'ooc_age' => fake()->numberBetween(16, 30),
            'discord_tag' => fake()->userName(),
            'whatsapp' => '6281234567890',
            'active_hours' => '19:00 - 23:00 WIB',
            'rp_experience' => fake()->sentence(),
            'reason' => fake()->sentence(),
            'status' => 'pending',
            'admin_notes' => '',
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\LeaveRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveRequest>
 */
class LeaveRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('now', '+10 days');

        return [
            'member_name' => fake()->name(),
            'starts_on' => $start->format('Y-m-d'),
            'ends_on' => $start->format('Y-m-d'),
            'reason' => fake()->sentence(),
        ];
    }
}

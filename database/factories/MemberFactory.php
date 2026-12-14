<?php

namespace Database\Factories;

use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    protected $model = Member::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ic_name' => fake()->name(),
            'avatar_url' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=85&w=700&auto=format&fit=crop',
            'division' => 'Tactical Operations',
            'rank' => 'Soldado',
            'bio' => fake()->paragraph(),
            'is_high_command' => false,
            'display_order' => fake()->numberBetween(10, 200),
            'status' => 'Active',
        ];
    }

    public function highCommand(int $order = 1): static
    {
        return $this->state(fn (): array => [
            'division' => 'High Command',
            'is_high_command' => true,
            'display_order' => $order,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'status' => 'Inactive',
        ]);
    }

    public function retired(): static
    {
        return $this->state(fn (): array => [
            'status' => 'Retired',
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteSetting>
 */
class SiteSettingFactory extends Factory
{
    protected $model = SiteSetting::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        /** @var array<string, mixed> $defaults */
        $defaults = config('faction.default_content', []);

        return [
            'key' => 'main',
            'data' => $defaults,
        ];
    }
}

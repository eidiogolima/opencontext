<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ContextBaseColor;
use App\Models\ContextBase;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContextBase>
 */
class ContextBaseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'team_id' => fn (array $attributes): int => User::query()->findOrFail($attributes['user_id'])->activeTeamId(),
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'color' => fake()->randomElement(ContextBaseColor::values()),
        ];
    }
}

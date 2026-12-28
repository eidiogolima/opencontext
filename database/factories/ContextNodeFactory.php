<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ContextNodeType;
use App\Models\ContextBase;
use App\Models\ContextNode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContextNode>
 */
class ContextNodeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'context_base_id' => ContextBase::factory(),
            'parent_id' => null,
            'type' => ContextNodeType::Folder,
            'name' => fake()->words(2, true),
        ];
    }
}

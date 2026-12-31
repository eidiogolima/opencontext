<?php

declare(strict_types=1);

namespace App\Actions\ContextBases;

use App\Models\ContextBase;
use App\Models\User;

class CreateContextBaseAction
{
    /**
     * @param  array{name: string, description?: string|null, color: string}  $data
     */
    public function handle(User $user, array $data): ContextBase
    {
        return ContextBase::query()->create([
            'user_id' => $user->id,
            'team_id' => $user->activeTeamId(),
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'color' => $data['color'],
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Actions\ContextBases;

use App\Models\ContextBase;

class UpdateContextBaseAction
{
    /**
     * @param  array{name: string, description?: string|null, color: string}  $data
     */
    public function handle(ContextBase $contextBase, array $data): ContextBase
    {
        $contextBase->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'color' => $data['color'],
        ]);

        return $contextBase;
    }
}

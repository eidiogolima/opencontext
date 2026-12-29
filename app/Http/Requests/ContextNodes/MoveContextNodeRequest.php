<?php

declare(strict_types=1);

namespace App\Http\Requests\ContextNodes;

class MoveContextNodeRequest extends ContextNodeRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'integer'],
        ];
    }
}

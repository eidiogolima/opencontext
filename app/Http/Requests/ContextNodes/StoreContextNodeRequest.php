<?php

declare(strict_types=1);

namespace App\Http\Requests\ContextNodes;

use Illuminate\Validation\Rule;

class StoreContextNodeRequest extends ContextNodeRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['folder', 'page'])],
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer'],
        ];
    }
}

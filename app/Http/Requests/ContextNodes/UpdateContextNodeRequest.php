<?php

declare(strict_types=1);

namespace App\Http\Requests\ContextNodes;

class UpdateContextNodeRequest extends ContextNodeRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}

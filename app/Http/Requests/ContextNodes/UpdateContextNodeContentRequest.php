<?php

declare(strict_types=1);

namespace App\Http\Requests\ContextNodes;

use App\Actions\ContextNodes\SanitizeBlocksAction;
use Illuminate\Validation\Rule;

class UpdateContextNodeContentRequest extends ContextNodeRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'content' => ['required', 'array', 'max:2000'],
            'content.*.id' => ['nullable', 'string', 'max:64'],
            'content.*.type' => ['required', Rule::in(SanitizeBlocksAction::TYPES)],
            'content.*.text' => ['nullable', 'string', 'max:50000'],
            'content.*.checked' => ['nullable', 'boolean'],
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\ContextBases;

use App\Enums\ContextBaseColor;
use App\Models\ContextBase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateContextBaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->contextBase()) ?? false;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'color' => ['required', Rule::in(ContextBaseColor::values())],
        ];
    }

    public function contextBase(): ContextBase
    {
        /** @var ContextBase */
        return $this->route('context_base');
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\ContextBases;

use App\Models\ContextBase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DestroyContextBaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('delete', $this->contextBase()) ?? false;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function contextBase(): ContextBase
    {
        /** @var ContextBase */
        return $this->route('context_base');
    }
}

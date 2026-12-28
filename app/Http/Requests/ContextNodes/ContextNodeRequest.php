<?php

declare(strict_types=1);

namespace App\Http\Requests\ContextNodes;

use App\Models\ContextBase;
use App\Models\ContextNode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base request: the owner of the context base may do anything inside it.
 */
class ContextNodeRequest extends FormRequest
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
        return [];
    }

    public function contextBase(): ContextBase
    {
        /** @var ContextBase */
        return $this->route('context_base');
    }

    public function contextNode(): ContextNode
    {
        /** @var ContextNode */
        return $this->route('context_node');
    }

    /**
     * Parent folder id, only when it is a folder of this base.
     */
    protected function validParentId(): ?int
    {
        $parentId = $this->input('parent_id');

        if ($parentId === null || $parentId === '') {
            return null;
        }

        $exists = $this->contextBase()->contextNodes()
            ->whereKey($parentId)
            ->where('type', 'folder')
            ->exists();

        abort_unless($exists, 422);

        return (int) $parentId;
    }

    public function parentId(): ?int
    {
        return $this->validParentId();
    }
}

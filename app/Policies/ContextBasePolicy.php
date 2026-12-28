<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ContextBase;
use App\Models\User;

class ContextBasePolicy
{
    public function viewAny(User $authenticatedUser): bool
    {
        return true;
    }

    public function create(User $authenticatedUser): bool
    {
        return true;
    }

    public function view(User $authenticatedUser, ContextBase $contextBase): bool
    {
        return $contextBase->user_id === $authenticatedUser->id;
    }

    public function update(User $authenticatedUser, ContextBase $contextBase): bool
    {
        return $contextBase->user_id === $authenticatedUser->id;
    }

    public function delete(User $authenticatedUser, ContextBase $contextBase): bool
    {
        return $contextBase->user_id === $authenticatedUser->id;
    }
}

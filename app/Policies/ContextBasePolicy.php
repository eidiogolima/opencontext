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

    /**
     * Bases belong to a team: every member of the team can read and edit them.
     */
    public function view(User $authenticatedUser, ContextBase $contextBase): bool
    {
        return $this->isMember($authenticatedUser, $contextBase);
    }

    public function update(User $authenticatedUser, ContextBase $contextBase): bool
    {
        return $this->isMember($authenticatedUser, $contextBase);
    }

    /**
     * Only the creator or a team owner/admin can delete a base.
     */
    public function delete(User $authenticatedUser, ContextBase $contextBase): bool
    {
        if ($contextBase->user_id === $authenticatedUser->id && $this->isMember($authenticatedUser, $contextBase)) {
            return true;
        }

        return $contextBase->team?->roleOf($authenticatedUser)?->canManageMembers() ?? false;
    }

    private function isMember(User $user, ContextBase $contextBase): bool
    {
        return $contextBase->team?->roleOf($user) !== null;
    }
}

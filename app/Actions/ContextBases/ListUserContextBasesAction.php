<?php

declare(strict_types=1);

namespace App\Actions\ContextBases;

use App\Models\ContextBase;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListUserContextBasesAction
{
    /**
     * @return LengthAwarePaginator<int, ContextBase>
     */
    public function handle(User $user, int $perPage = 12): LengthAwarePaginator
    {
        return ContextBase::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}

<?php

namespace Webkul\Business\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Webkul\Business\Contracts\Business;
use Webkul\Core\Eloquent\Repository;
use Webkul\User\Models\User;

class BusinessRepository extends Repository
{
    public function model(): string
    {
        return Business::class;
    }

    public function activeFor(User $user): Builder
    {
        return $this->model->newQuery()
            ->whereNull('archived_at')
            ->when(
                $user->role->permission_type !== 'all',
                fn (Builder $query) => $query->whereHas('users', fn (Builder $users) => $users->whereKey($user->id))
            );
    }

    public function updateWithMembers(int $id, string $name, array $userIds): void
    {
        DB::transaction(function () use ($id, $name, $userIds) {
            $business = $this->model->newQuery()->lockForUpdate()->findOrFail($id);
            $business->update(['name' => $name]);
            $business->users()->sync($userIds);
        }, 3);
    }
}

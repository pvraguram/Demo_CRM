<?php

namespace Webkul\Business\Repositories;

use Illuminate\Support\Facades\DB;
use Webkul\Business\Contracts\Business;
use Webkul\Core\Eloquent\Repository;

class BusinessRepository extends Repository
{
    public function model(): string
    {
        return Business::class;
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

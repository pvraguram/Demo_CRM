<?php

namespace Webkul\Business\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Webkul\Business\Contracts\BusinessLead;
use Webkul\Business\Models\Business;
use Webkul\Core\Eloquent\Repository;

class BusinessLeadRepository extends Repository
{
    public function model(): string
    {
        return BusinessLead::class;
    }

    public function forBusiness(Business $business, ?array $ownerIds): Builder
    {
        return $this->model->newQuery()
            ->where('business_id', $business->id)
            ->when($ownerIds !== null, fn (Builder $query) => $query->whereIn('user_id', $ownerIds));
    }
}

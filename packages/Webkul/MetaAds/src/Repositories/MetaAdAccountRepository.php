<?php

namespace Webkul\MetaAds\Repositories;

use Webkul\Core\Eloquent\Repository;
use Webkul\MetaAds\Contracts\MetaAdAccount;

class MetaAdAccountRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return MetaAdAccount::class;
    }
}

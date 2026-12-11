<?php

namespace Webkul\MetaAds\Repositories;

use Webkul\Core\Eloquent\Repository;
use Webkul\MetaAds\Contracts\MetaAdLead;

class MetaAdLeadRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return MetaAdLead::class;
    }
}

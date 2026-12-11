<?php

namespace Webkul\MetaAds\Repositories;

use Webkul\Core\Eloquent\Repository;
use Webkul\MetaAds\Contracts\MetaAdForm;

class MetaAdFormRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return MetaAdForm::class;
    }
}

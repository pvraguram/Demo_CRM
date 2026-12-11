<?php

namespace Webkul\MetaAds\Providers;

use Webkul\Core\Providers\BaseModuleServiceProvider;
use Webkul\MetaAds\Models\MetaAdAccount;
use Webkul\MetaAds\Models\MetaAdForm;
use Webkul\MetaAds\Models\MetaAdLead;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    /**
     * Concord models registered by this module.
     *
     * @var array<int, class-string>
     */
    protected $models = [
        MetaAdAccount::class,
        MetaAdForm::class,
        MetaAdLead::class,
    ];
}

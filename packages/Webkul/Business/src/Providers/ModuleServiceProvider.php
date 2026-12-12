<?php

namespace Webkul\Business\Providers;

use Webkul\Business\Models\Business;
use Webkul\Business\Models\BusinessLead;
use Webkul\Core\Providers\BaseModuleServiceProvider;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [Business::class, BusinessLead::class];
}

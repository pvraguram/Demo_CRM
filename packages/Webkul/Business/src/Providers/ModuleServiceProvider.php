<?php

namespace Webkul\Business\Providers;

use Webkul\Business\Models\Business;
use Webkul\Core\Providers\BaseModuleServiceProvider;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [Business::class];
}

<?php

namespace Webkul\MetaAds\Console\Commands;

use Illuminate\Console\Command;
use Webkul\MetaAds\Services\MetaLeadRouter;

class AssignQueuedMetaLeads extends Command
{
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'meta-ads:assign-queued-leads';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign queued overnight/offline Meta Ads leads to active checked-in sales reps using round-robin.';

    /**
     * Execute the console command.
     */
    public function handle(MetaLeadRouter $router): int
    {
        $assigned = $router->assignQueuedLeads();

        $this->info("Assigned {$assigned} queued Meta Ads lead(s).");

        return self::SUCCESS;
    }
}

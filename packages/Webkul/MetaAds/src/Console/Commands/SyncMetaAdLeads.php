<?php

namespace Webkul\MetaAds\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;
use Webkul\MetaAds\Models\MetaAdForm;
use Webkul\MetaAds\Services\MetaGraphClient;
use Webkul\MetaAds\Services\MetaLeadProcessor;

class SyncMetaAdLeads extends Command
{
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'meta-ads:sync-leads {--form= : Optional Meta form ID to sync}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Backfill leads from active Meta Lead Ad forms via the Graph API.';

    /**
     * Execute the console command.
     */
    public function handle(MetaGraphClient $client, MetaLeadProcessor $processor): int
    {
        $query = MetaAdForm::query()
            ->with('account')
            ->where('is_active', true)
            ->whereHas('account', fn ($q) => $q->where('is_active', true));

        if ($formId = $this->option('form')) {
            $query->where('meta_form_id', (string) $formId);
        }

        $syncedTotal = 0;

        foreach ($query->get() as $form) {
            if (! $form->account) {
                continue;
            }

            try {
                $leads = $client->fetchFormLeads($form->account, $form->meta_form_id, $form->last_synced_at);

                foreach ($leads as $payload) {
                    $processor->processPayload($form->account, $payload, $form);
                    $syncedTotal++;
                }

                $form->update(['last_synced_at' => Carbon::now()]);
            } catch (Throwable $e) {
                $this->error("Form {$form->meta_form_id}: {$e->getMessage()}");
            }
        }

        $this->info("Processed {$syncedTotal} Meta Ads lead(s).");

        return self::SUCCESS;
    }
}

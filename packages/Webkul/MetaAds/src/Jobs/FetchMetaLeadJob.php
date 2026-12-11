<?php

namespace Webkul\MetaAds\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Webkul\MetaAds\Models\MetaAdAccount;
use Webkul\MetaAds\Models\MetaAdForm;
use Webkul\MetaAds\Services\MetaGraphClient;
use Webkul\MetaAds\Services\MetaLeadProcessor;

class FetchMetaLeadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Number of retry attempts for transient Meta Graph errors.
     */
    public int $tries = 3;

    /**
     * Exponential backoff intervals in seconds.
     *
     * @var array<int, int>
     */
    public array $backoff = [10, 60, 180];

    public function __construct(
        public int $accountId,
        public string $leadgenId,
        public ?string $formId = null,
        public ?string $adId = null,
    ) {
        $this->onQueue((string) config('meta_ads.queue', 'default'));
    }

    /**
     * Fetch the full lead from Meta Graph API and store/route it into the CRM.
     */
    public function handle(MetaGraphClient $client, MetaLeadProcessor $processor): void
    {
        $account = MetaAdAccount::query()
            ->whereKey($this->accountId)
            ->where('is_active', true)
            ->first();

        if (! $account) {
            return;
        }

        $payload = $client->fetchLead($account, $this->leadgenId);

        if ($this->formId && empty($payload['form_id'])) {
            $payload['form_id'] = $this->formId;
        }

        if ($this->adId && empty($payload['ad_id'])) {
            $payload['ad_id'] = $this->adId;
        }

        $form = ! empty($payload['form_id'])
            ? MetaAdForm::query()->where('meta_form_id', (string) $payload['form_id'])->first()
            : null;

        $processor->processPayload($account, $payload, $form);
    }
}

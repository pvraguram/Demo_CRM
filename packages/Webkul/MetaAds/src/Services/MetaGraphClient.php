<?php

namespace Webkul\MetaAds\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Webkul\MetaAds\Models\MetaAdAccount;

class MetaGraphClient
{
    /**
     * Verify that the stored Page ID and System User / Page token are valid.
     *
     * @return array<string, mixed>
     */
    public function verifyPageConnection(MetaAdAccount $account): array
    {
        $response = $this->client($account)->get("/{$account->page_id}", [
            'fields' => 'id,name',
        ]);

        return $this->decodeResponse($response, 'Failed to verify Meta Page connection.');
    }

    /**
     * Subscribe the Facebook Page's app edge to `leadgen` webhook events.
     *
     * @return array<string, mixed>
     */
    public function subscribePageToLeadgen(MetaAdAccount $account): array
    {
        $response = $this->client($account)->post("/{$account->page_id}/subscribed_apps", [
            'subscribed_fields' => 'leadgen',
        ]);

        return $this->decodeResponse($response, 'Failed to subscribe Meta Page to leadgen webhooks.');
    }

    /**
     * Fetch Lead Ad Instant Forms defined on the connected Facebook Page.
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetchPageForms(MetaAdAccount $account): array
    {
        $response = $this->client($account)->get("/{$account->page_id}/leadgen_forms", [
            'fields' => 'id,name,status,questions',
            'limit' => 100,
        ]);

        $payload = $this->decodeResponse($response, 'Failed to fetch Meta Lead Ad forms.');

        return $payload['data'] ?? [];
    }

    /**
     * Fetch a single lead's submitted answers and campaign metadata by leadgen ID.
     *
     * @return array<string, mixed>
     */
    public function fetchLead(MetaAdAccount $account, string $leadgenId): array
    {
        $response = $this->client($account)->get("/{$leadgenId}", [
            'fields' => 'id,created_time,ad_id,adset_id,campaign_id,form_id,field_data',
        ]);

        return $this->decodeResponse($response, "Failed to fetch Meta lead {$leadgenId}.");
    }

    /**
     * Fetch leads submitted on a specific form since an optional timestamp.
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetchFormLeads(MetaAdAccount $account, string $formId, ?Carbon $since = null, int $maxPages = 5): array
    {
        $params = [
            'fields' => 'id,created_time,ad_id,adset_id,campaign_id,form_id,field_data',
            'limit' => 50,
        ];

        if ($since) {
            $params['filtering'] = json_encode([[
                'field' => 'time_created',
                'operator' => 'GREATER_THAN',
                'value' => $since->timestamp,
            ]]);
        }

        $leads = [];
        $page = 0;
        $response = $this->client($account)->get("/{$formId}/leads", $params);

        while ($page < $maxPages) {
            $payload = $this->decodeResponse($response, "Failed to fetch leads for Meta form {$formId}.");

            foreach ($payload['data'] ?? [] as $row) {
                $leads[] = $row;
            }

            $nextUrl = $payload['paging']['next'] ?? null;
            if (! $nextUrl) {
                break;
            }

            $page++;
            $response = Http::withToken($account->access_token)
                ->acceptJson()
                ->timeout(15)
                ->get($nextUrl);
        }

        return $leads;
    }

    /**
     * Build a preconfigured Meta Graph HTTP client for an account.
     */
    protected function client(MetaAdAccount $account): PendingRequest
    {
        $baseUrl = rtrim((string) config('meta_ads.graph_base_url', 'https://graph.facebook.com'), '/');
        $version = trim((string) config('meta_ads.graph_version', 'v21.0'), '/');

        return Http::baseUrl("{$baseUrl}/{$version}")
            ->withToken($account->access_token)
            ->acceptJson()
            ->timeout(15);
    }

    /**
     * Decode a Graph API response or throw a contextual RuntimeException.
     *
     * @param  Response  $response
     * @return array<string, mixed>
     */
    protected function decodeResponse($response, string $fallbackMessage): array
    {
        if ($response->failed()) {
            $errorMessage = $response->json('error.message') ?: $response->body() ?: $fallbackMessage;

            throw new RuntimeException($errorMessage);
        }

        return $response->json() ?? [];
    }
}

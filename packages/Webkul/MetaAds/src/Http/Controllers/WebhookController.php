<?php

namespace Webkul\MetaAds\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Webkul\MetaAds\Jobs\FetchMetaLeadJob;
use Webkul\MetaAds\Models\MetaAdAccount;
use Webkul\MetaAds\Services\MetaWebhookVerifier;

class WebhookController extends Controller
{
    public function __construct(
        protected MetaWebhookVerifier $verifier
    ) {}

    /**
     * Handle Meta's webhook subscription verification challenge (GET).
     */
    public function verify(Request $request): Response
    {
        $mode = $request->query('hub_mode') ?? $request->query('hub.mode');
        $token = $request->query('hub_verify_token') ?? $request->query('hub.verify_token');
        $challenge = (string) ($request->query('hub_challenge') ?? $request->query('hub.challenge') ?? '');

        if (! $this->verifier->findAccountForChallenge($mode, $token)) {
            return response('Forbidden', 403);
        }

        return response($challenge, 200)->header('Content-Type', 'text/plain');
    }

    /**
     * Handle signed Meta `leadgen` webhook deliveries (POST).
     */
    public function handle(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = $request->header('X-Hub-Signature-256');
        $payload = json_decode($rawBody, true);

        if (! is_array($payload)) {
            return response()->json(['message' => 'Invalid JSON payload.'], 400);
        }

        $firstPageId = isset($payload['entry'][0]['id']) ? (string) $payload['entry'][0]['id'] : null;
        $signedAccount = $this->verifier->resolveSignedAccount($rawBody, $signature, $firstPageId)
            ?? $this->verifier->resolveSignedAccount($rawBody, $signature);

        if (! $signedAccount) {
            return response()->json(['message' => 'Invalid webhook signature.'], 403);
        }

        $dispatched = 0;

        foreach ($payload['entry'] ?? [] as $entry) {
            $entryPageId = isset($entry['id']) ? (string) $entry['id'] : null;

            foreach ($entry['changes'] ?? [] as $change) {
                if (($change['field'] ?? null) !== 'leadgen') {
                    continue;
                }

                $value = $change['value'] ?? [];
                $leadgenId = isset($value['leadgen_id']) ? (string) $value['leadgen_id'] : '';

                if ($leadgenId === '') {
                    continue;
                }

                $pageId = (string) ($value['page_id'] ?? $entryPageId ?? '');
                $account = $pageId !== ''
                    ? (MetaAdAccount::query()->where('page_id', $pageId)->where('is_active', true)->first() ?? $signedAccount)
                    : $signedAccount;

                FetchMetaLeadJob::dispatch(
                    accountId: $account->id,
                    leadgenId: $leadgenId,
                    formId: isset($value['form_id']) ? (string) $value['form_id'] : null,
                    adId: isset($value['ad_id']) ? (string) $value['ad_id'] : null,
                );

                $dispatched++;
            }
        }

        return response()->json([
            'status' => 'ok',
            'dispatched' => $dispatched,
        ]);
    }
}

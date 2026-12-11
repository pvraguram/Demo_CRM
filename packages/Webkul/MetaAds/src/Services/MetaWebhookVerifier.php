<?php

namespace Webkul\MetaAds\Services;

use Webkul\MetaAds\Models\MetaAdAccount;

class MetaWebhookVerifier
{
    /**
     * Find an active Meta account whose verify token matches the challenge request.
     */
    public function findAccountForChallenge(?string $mode, ?string $verifyToken): ?MetaAdAccount
    {
        if ($mode !== 'subscribe' || ! is_string($verifyToken) || $verifyToken === '') {
            return null;
        }

        return MetaAdAccount::query()
            ->where('is_active', true)
            ->get()
            ->first(fn (MetaAdAccount $account) => hash_equals((string) $account->verify_token, $verifyToken));
    }

    /**
     * Verify Meta's X-Hub-Signature-256 HMAC header against an account's App Secret.
     */
    public function verifySignature(string $rawPayload, ?string $signatureHeader, string $appSecret): bool
    {
        if (! is_string($signatureHeader) || ! str_starts_with($signatureHeader, 'sha256=') || $appSecret === '') {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $rawPayload, $appSecret);

        return hash_equals($expected, $signatureHeader);
    }

    /**
     * Resolve the active Meta account matching both the optional Page ID and webhook signature.
     */
    public function resolveSignedAccount(string $rawPayload, ?string $signatureHeader, ?string $pageId = null): ?MetaAdAccount
    {
        $query = MetaAdAccount::query()->where('is_active', true);

        if ($pageId) {
            $query->where('page_id', $pageId);
        }

        return $query->get()->first(
            fn (MetaAdAccount $account) => $this->verifySignature($rawPayload, $signatureHeader, (string) $account->app_secret)
        );
    }
}

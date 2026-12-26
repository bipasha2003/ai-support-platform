<?php

namespace App\Modules\Integrations\Support;

/**
 * Signs messages the way the Standard Webhooks specification describes, so
 * receivers can use its ready-made libraries.
 *
 * @see https://www.standardwebhooks.com
 */
class WebhookSignature
{
    public static function newSecret(): string
    {
        return 'whsec_'.base64_encode(random_bytes(32));
    }

    /**
     * The time is signed too, so an old message cannot be sent again later.
     */
    public static function sign(string $secret, string $messageId, int $timestamp, string $payload): string
    {
        $key = (string) base64_decode(substr($secret, strlen('whsec_')), true);

        return 'v1,'.base64_encode(hash_hmac('sha256', "{$messageId}.{$timestamp}.{$payload}", $key, binary: true));
    }
}

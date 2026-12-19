<?php

namespace App\Services;

/**
 * Signature scheme: hex HMAC-SHA256 of "{timestamp}.{raw body}" with the shared
 * secret, sent as "X-Webhook-Signature: sha256=<hex>" next to
 * "X-Webhook-Timestamp: <unix seconds>". Signing the timestamp stops replays.
 */
class WebhookSignature
{
    public static function sign(string $secret, int $timestamp, string $body): string
    {
        return 'sha256='.hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    /** @return string|null null when valid, otherwise the reason it failed */
    public static function verify(string $secret, ?string $header, ?string $timestamp, string $body, int $tolerance, ?int $now = null): ?string
    {
        if ($secret === '') {
            return 'webhook secret not configured';
        }
        if (! $header || ! $timestamp || ! ctype_digit($timestamp)) {
            return 'missing signature or timestamp header';
        }
        $now ??= time();
        if (abs($now - (int) $timestamp) > $tolerance) {
            return 'timestamp outside tolerance';
        }
        if (! hash_equals(self::sign($secret, (int) $timestamp, $body), $header)) {
            return 'signature mismatch';
        }

        return null;
    }
}

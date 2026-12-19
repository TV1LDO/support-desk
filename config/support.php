<?php

return [
    // Bearer token for the JSON API. Leave empty to disable the API.
    'api_token' => env('SUPPORT_API_TOKEN'),

    // Shared secret for signing inbound webhooks (HMAC-SHA256).
    'webhook_secret' => env('SUPPORT_WEBHOOK_SECRET'),

    // Reject webhook deliveries whose timestamp is older than this (replay protection).
    'webhook_tolerance_seconds' => (int) env('SUPPORT_WEBHOOK_TOLERANCE', 300),
];

<?php

namespace App\Services;

use App\Enums\TicketPriority;

/**
 * Rule-based first pass at triage: tags and a suggested priority from the
 * ticket text. Deterministic and testable; an LLM classifier could replace
 * classify() later behind the same return shape.
 */
class TicketTagger
{
    /** @var array<string, list<string>> tag => keywords (whole words, case-insensitive) */
    private const RULES = [
        'billing' => ['invoice', 'refund', 'charge', 'charged', 'subscription', 'payment', 'billing', 'stripe'],
        'webhook' => ['webhook', 'webhooks', 'callback', 'delivery'],
        'api' => ['api', 'endpoint', 'json', '401', '403', '404', '429', '500', 'token', 'rate limit'],
        'bug' => ['bug', 'error', 'broken', 'crash', 'crashes', 'fail', 'fails', 'failed', 'failing', 'exception'],
        'onboarding' => ['setup', 'set up', 'getting started', 'integrate', 'integration', 'onboarding'],
        'account' => ['login', 'log in', 'password', 'account', '2fa'],
    ];

    private const URGENT = ['outage', 'down', 'urgent', 'asap', 'production'];

    /** @return array{tags: list<string>, priority: TicketPriority} */
    public function classify(string $text): array
    {
        $tags = [];
        foreach (self::RULES as $tag => $keywords) {
            foreach ($keywords as $keyword) {
                if ($this->contains($text, $keyword)) {
                    $tags[] = $tag;
                    break;
                }
            }
        }

        $priority = TicketPriority::Normal;
        foreach (self::URGENT as $keyword) {
            if ($this->contains($text, $keyword)) {
                $priority = TicketPriority::Urgent;
                break;
            }
        }
        if ($priority === TicketPriority::Normal && in_array('billing', $tags, true)) {
            $priority = TicketPriority::High;
        }

        return ['tags' => $tags, 'priority' => $priority];
    }

    private function contains(string $text, string $keyword): bool
    {
        $pattern = '/(?<![\p{L}\p{N}])'.preg_quote($keyword, '/').'(?![\p{L}\p{N}])/iu';

        return (bool) preg_match($pattern, $text);
    }
}

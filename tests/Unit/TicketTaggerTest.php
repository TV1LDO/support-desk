<?php

namespace Tests\Unit;

use App\Enums\TicketPriority;
use App\Services\TicketTagger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TicketTaggerTest extends TestCase
{
    #[DataProvider('cases')]
    public function test_it_tags_and_prioritises(string $text, array $tags, TicketPriority $priority): void
    {
        $result = (new TicketTagger)->classify($text);

        $this->assertSame($tags, $result['tags']);
        $this->assertSame($priority, $result['priority']);
    }

    public static function cases(): array
    {
        return [
            'webhook outage is urgent' => ['Webhook deliveries fail in production with 401', ['webhook', 'api', 'bug'], TicketPriority::Urgent],
            'billing without urgency is high' => ['Please refund the duplicate charge', ['billing'], TicketPriority::High],
            'plain question stays normal' => ['How do I get started with the integration?', ['onboarding'], TicketPriority::Normal],
            'whole words only' => ['The apiary sells honey', [], TicketPriority::Normal],
            'nothing matched' => ['Thanks for the quick help!', [], TicketPriority::Normal],
        ];
    }
}

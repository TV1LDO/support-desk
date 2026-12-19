<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\WebhookEvent;
use App\Services\WebhookSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InboundWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'whsec_test';

    protected function setUp(): void
    {
        parent::setUp();
        config(['support.webhook_secret' => self::SECRET]);
    }

    private function deliver(array $payload, ?string $signature = null, ?int $timestamp = null)
    {
        $body = json_encode($payload);
        $timestamp ??= time();
        $signature ??= WebhookSignature::sign(self::SECRET, $timestamp, $body);

        return $this->call('POST', '/api/webhooks/inbound', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
            'HTTP_X_WEBHOOK_TIMESTAMP' => (string) $timestamp,
        ], $body);
    }

    private function event(string $id, string $email = 'ana@agency.example', string $body = 'Webhooks fail with 401'): array
    {
        return ['id' => $id, 'type' => 'message.received', 'data' => [
            'customer_email' => $email, 'customer_name' => 'Ana', 'subject' => 'Webhook problem', 'body' => $body, 'channel' => 'telegram',
        ]];
    }

    public function test_signed_event_opens_a_tagged_ticket(): void
    {
        $this->deliver($this->event('evt_1'))->assertCreated()->assertJson(['status' => 'processed']);

        $ticket = Ticket::sole();
        $this->assertSame('telegram', $ticket->channel->value);
        $this->assertContains('webhook', $ticket->tags);
        $this->assertSame(1, $ticket->messages()->count());
        $this->assertDatabaseHas('webhook_events', ['event_id' => 'evt_1', 'result' => 'processed', 'ticket_id' => $ticket->id]);
    }

    public function test_retried_event_is_processed_once(): void
    {
        $this->deliver($this->event('evt_1'))->assertCreated();
        $this->deliver($this->event('evt_1'))->assertOk()->assertJson(['status' => 'duplicate']);

        $this->assertSame(1, Ticket::count());
        $this->assertSame(1, Ticket::sole()->messages()->count());
    }

    public function test_follow_up_joins_the_active_ticket_and_reopens_it(): void
    {
        $this->deliver($this->event('evt_1'))->assertCreated();
        $ticket = Ticket::sole();
        $ticket->transitionTo(TicketStatus::Pending);

        $this->deliver($this->event('evt_2', body: 'Still failing'))->assertCreated();

        $this->assertSame(1, Ticket::count());
        $this->assertSame(2, $ticket->messages()->count());
        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
    }

    public function test_bad_signature_is_rejected_and_logged(): void
    {
        $this->deliver($this->event('evt_1'), signature: 'sha256=forged')->assertUnauthorized();

        $this->assertSame(0, Ticket::count());
        $log = WebhookEvent::sole();
        $this->assertFalse($log->signature_valid);
        $this->assertSame('rejected', $log->result);
        $this->assertNull($log->event_id);
    }

    public function test_stale_timestamp_is_rejected(): void
    {
        $this->deliver($this->event('evt_1'), timestamp: time() - 3600)
            ->assertUnauthorized()->assertJson(['error' => 'timestamp outside tolerance']);
    }

    public function test_invalid_payload_is_422_and_logged(): void
    {
        $bad = $this->event('evt_1');
        unset($bad['data']['customer_email']);

        $this->deliver($bad)->assertUnprocessable();
        $this->assertSame('invalid', WebhookEvent::sole()->result);
        $this->assertSame(0, Ticket::count());
    }
}

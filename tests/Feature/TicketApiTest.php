<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketApiTest extends TestCase
{
    use RefreshDatabase;

    private array $auth = ['Authorization' => 'Bearer test-token', 'Accept' => 'application/json'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['support.api_token' => 'test-token']);
    }

    public function test_requests_without_a_valid_token_are_rejected(): void
    {
        $this->getJson('/api/tickets')->assertUnauthorized();
        $this->getJson('/api/tickets', ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
    }

    public function test_api_is_disabled_when_no_token_is_configured(): void
    {
        config(['support.api_token' => null]);
        $this->getJson('/api/tickets', $this->auth)->assertStatus(503);
    }

    public function test_create_show_and_list_tickets(): void
    {
        $id = $this->postJson('/api/tickets', [
            'subject' => 'Refund request',
            'body' => 'Please refund the duplicate charge.',
            'customer_email' => 'Luka@Studio.example',
        ], $this->auth)
            ->assertCreated()
            ->assertJsonPath('data.channel', 'api')
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.tags', ['billing'])
            ->assertJsonPath('data.customer.email', 'luka@studio.example')
            ->json('data.id');

        $this->getJson("/api/tickets/{$id}", $this->auth)->assertOk()->assertJsonCount(1, 'data.messages');
        $this->getJson('/api/tickets?tag=billing', $this->auth)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/tickets?status=closed', $this->auth)->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_validation_errors_are_json(): void
    {
        $this->postJson('/api/tickets', ['subject' => ''], $this->auth)
            ->assertUnprocessable()->assertJsonValidationErrors(['subject', 'body', 'customer_email']);
    }

    public function test_reply_moves_open_ticket_to_pending(): void
    {
        $ticket = Ticket::factory()->create();

        $this->postJson("/api/tickets/{$ticket->id}/replies", ['body' => 'Try rotating the key.'], $this->auth)
            ->assertOk()->assertJsonPath('data.status', 'pending')->assertJsonPath('data.messages.0.author', 'agent');
    }

    public function test_status_transitions_are_enforced(): void
    {
        $ticket = Ticket::factory()->status(TicketStatus::Closed)->create();

        $this->patchJson("/api/tickets/{$ticket->id}", ['status' => 'pending'], $this->auth)->assertStatus(409);
        $this->patchJson("/api/tickets/{$ticket->id}", ['status' => 'open'], $this->auth)->assertOk()->assertJsonPath('data.status', 'open');
        $this->patchJson("/api/tickets/{$ticket->id}", ['status' => 'resolved'], $this->auth)
            ->assertOk()->assertJsonPath('data.status', 'resolved');
        $this->assertNotNull($ticket->fresh()->resolved_at);
    }
}

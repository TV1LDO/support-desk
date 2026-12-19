<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_redirects_to_ticket_list(): void
    {
        $this->get('/')->assertRedirect('/tickets');
    }

    public function test_list_filters_by_status_and_search(): void
    {
        Ticket::factory()->create(['subject' => 'Webhook failing', 'customer_email' => 'a@x.example']);
        Ticket::factory()->status(TicketStatus::Closed)->create(['subject' => 'Old billing question']);

        $this->get('/tickets')->assertOk()->assertSee('Webhook failing')->assertSee('Old billing question');
        $this->get('/tickets?status=open')->assertOk()->assertSee('Webhook failing')->assertDontSee('Old billing question');
        $this->get('/tickets?q=billing')->assertOk()->assertSee('Old billing question')->assertDontSee('Webhook failing');
        $this->get('/tickets?status=bogus')->assertRedirect();
    }

    public function test_create_ticket_from_the_form(): void
    {
        $this->post('/tickets', [
            'subject' => 'API returns 500',
            'body' => 'The endpoint crashes with an error.',
            'customer_email' => 'dev@x.example',
        ])->assertRedirect();

        $ticket = Ticket::sole();
        $this->assertSame('web', $ticket->channel->value);
        $this->assertEqualsCanonicalizing(['api', 'bug'], $ticket->tags);
        $this->get("/tickets/{$ticket->id}")->assertOk()->assertSee('The endpoint crashes with an error.');
    }

    public function test_reply_and_status_change(): void
    {
        $ticket = Ticket::factory()->create();

        $this->post("/tickets/{$ticket->id}/replies", ['body' => 'Fixed on our side.'])->assertRedirect();
        $this->assertSame(TicketStatus::Pending, $ticket->fresh()->status);

        $this->patch("/tickets/{$ticket->id}/status", ['status' => 'resolved'])->assertRedirect();
        $this->assertSame(TicketStatus::Resolved, $ticket->fresh()->status);
    }

    public function test_output_is_escaped(): void
    {
        $ticket = Ticket::factory()->create(['subject' => '<script>alert(1)</script>']);

        $this->get("/tickets/{$ticket->id}")->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_webhook_log_page_renders(): void
    {
        $this->get('/webhooks')->assertOk()->assertSee('No deliveries yet.');
    }
}

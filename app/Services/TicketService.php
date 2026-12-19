<?php

namespace App\Services;

use App\Enums\Channel;
use App\Enums\MessageAuthor;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;

class TicketService
{
    public function __construct(private TicketTagger $tagger) {}

    /** Open a ticket with its first customer message, tagged and prioritised. */
    public function open(array $data, Channel $channel): Ticket
    {
        return DB::transaction(function () use ($data, $channel) {
            $triage = $this->tagger->classify($data['subject'].' '.$data['body']);
            $ticket = Ticket::create([
                'subject' => $data['subject'],
                'customer_name' => $data['customer_name'] ?? null,
                'customer_email' => strtolower($data['customer_email']),
                'channel' => $channel,
                'status' => TicketStatus::Open,
                'priority' => $data['priority'] ?? $triage['priority'],
                'tags' => $triage['tags'],
            ]);
            $ticket->messages()->create(['author' => MessageAuthor::Customer, 'body' => $data['body']]);

            return $ticket;
        });
    }

    /**
     * A customer writes in: append to their newest active ticket, or open a new
     * one. A reply to a pending ticket moves it back to open.
     */
    public function receive(array $data, Channel $channel): Ticket
    {
        $existing = Ticket::active()
            ->where('customer_email', strtolower($data['customer_email']))
            ->latest('updated_at')
            ->first();

        if (! $existing) {
            return $this->open($data, $channel);
        }

        return DB::transaction(function () use ($existing, $data) {
            $existing->messages()->create(['author' => MessageAuthor::Customer, 'body' => $data['body']]);
            if ($existing->status === TicketStatus::Pending) {
                $existing->transitionTo(TicketStatus::Open);
            }

            return $existing->refresh();
        });
    }

    /** An agent replies: the ticket waits on the customer. */
    public function reply(Ticket $ticket, string $body): Ticket
    {
        return DB::transaction(function () use ($ticket, $body) {
            $ticket->messages()->create(['author' => MessageAuthor::Agent, 'body' => $body]);
            if ($ticket->status === TicketStatus::Open) {
                $ticket->transitionTo(TicketStatus::Pending);
            }

            return $ticket->refresh();
        });
    }
}

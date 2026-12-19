<?php

namespace Database\Seeders;

use App\Enums\Channel;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Realistic demo tickets for an API product's support queue. */
    public function run(TicketService $tickets): void
    {
        $samples = [
            ['Webhook deliveries stopped after rotating our secret', 'Since yesterday every webhook to our endpoint fails with 401. We rotated the signing secret in the dashboard. Production is affected.', 'ana@agency.example', 'Ana', Channel::Email],
            ['Charged twice for the December invoice', 'Our card was charged twice for the same subscription period. Can you refund the duplicate payment?', 'billing@studio.example', 'Luka', Channel::Telegram],
            ['How do I paginate the messages endpoint?', 'Getting started with the API. The JSON response has a next cursor but I am not sure how to pass it.', 'dev@newcomer.example', 'Mia', Channel::Web],
            ['429 errors during nightly sync', 'Our nightly job gets 429 rate limit responses after about 200 requests. What is the limit per token?', 'ops@scale.example', 'Nino', Channel::Api],
            ['Cannot log in after enabling 2FA', 'I enabled 2FA and now the login page says my code is invalid.', 'sam@solo.example', 'Sam', Channel::Email],
        ];
        foreach ($samples as [$subject, $body, $email, $name, $channel]) {
            $tickets->open(compact('subject', 'body') + ['customer_email' => $email, 'customer_name' => $name], $channel);
        }

        $t = Ticket::where('customer_email', 'dev@newcomer.example')->first();
        $tickets->reply($t, 'Pass the `next` cursor as `?cursor=` on the next request; when it is null you have every page.');
        $done = Ticket::where('customer_email', 'sam@solo.example')->first();
        $tickets->reply($done, 'Your device clock was 3 minutes off, which invalidates TOTP codes. Syncing the clock fixes it.');
        $done->transitionTo(TicketStatus::Resolved);
    }
}

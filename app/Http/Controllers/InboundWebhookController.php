<?php

namespace App\Http\Controllers;

use App\Enums\Channel;
use App\Models\WebhookEvent;
use App\Services\TicketService;
use App\Services\WebhookSignature;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class InboundWebhookController extends Controller
{
    public function __invoke(Request $request, TicketService $tickets): JsonResponse
    {
        $raw = $request->getContent();
        $payload = json_decode($raw, true);

        $failure = WebhookSignature::verify(
            (string) config('support.webhook_secret'),
            $request->header('X-Webhook-Signature'),
            $request->header('X-Webhook-Timestamp'),
            $raw,
            (int) config('support.webhook_tolerance_seconds'),
        );
        if ($failure !== null) {
            // event_id stays null: an unsigned request must not claim a real event's id.
            WebhookEvent::create([
                'type' => is_array($payload) ? ($payload['type'] ?? null) : null,
                'signature_valid' => false,
                'result' => 'rejected',
                'error' => $failure,
                'payload' => is_array($payload) ? $payload : null,
            ]);

            return response()->json(['error' => $failure], 401);
        }

        $validator = Validator::make(is_array($payload) ? $payload : [], [
            'id' => ['required', 'string', 'max:191'],
            'type' => ['required', 'in:message.received'],
            'data.customer_email' => ['required', 'email'],
            'data.customer_name' => ['nullable', 'string', 'max:255'],
            'data.subject' => ['required', 'string', 'max:255'],
            'data.body' => ['required', 'string', 'max:20000'],
            'data.channel' => ['nullable', 'in:email,telegram,web,api'],
        ]);
        if ($validator->fails()) {
            WebhookEvent::create([
                'type' => $payload['type'] ?? null,
                'signature_valid' => true,
                'result' => 'invalid',
                'error' => $validator->errors()->first(),
                'payload' => is_array($payload) ? $payload : null,
            ]);

            return response()->json(['error' => 'invalid payload', 'details' => $validator->errors()], 422);
        }

        // Senders retry on timeouts, so the same event id may arrive twice.
        if ($seen = WebhookEvent::where('event_id', $payload['id'])->first()) {
            return response()->json(['status' => 'duplicate', 'ticket_id' => $seen->ticket_id]);
        }

        $data = $payload['data'];
        try {
            // Claim the event id before touching tickets, in one transaction: if a
            // concurrent retry claimed it first, the unique index rejects this one
            // and no second customer message is written.
            $ticket = DB::transaction(function () use ($payload, $data, $tickets) {
                $event = WebhookEvent::create([
                    'event_id' => $payload['id'],
                    'type' => $payload['type'],
                    'signature_valid' => true,
                    'result' => 'processing',
                    'payload' => $payload,
                ]);
                $ticket = $tickets->receive($data, Channel::from($data['channel'] ?? 'email'));
                $event->update(['result' => 'processed', 'ticket_id' => $ticket->id]);

                return $ticket;
            });
        } catch (UniqueConstraintViolationException) {
            $seen = WebhookEvent::where('event_id', $payload['id'])->first();

            return response()->json(['status' => 'duplicate', 'ticket_id' => $seen?->ticket_id]);
        }

        return response()->json(['status' => 'processed', 'ticket_id' => $ticket->id], 201);
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subject' => $this->subject,
            'customer' => ['name' => $this->customer_name, 'email' => $this->customer_email],
            'channel' => $this->channel->value,
            'status' => $this->status->value,
            'priority' => $this->priority->value,
            'tags' => $this->tags ?? [],
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
            'messages' => $this->whenLoaded('messages', fn () => $this->messages->map(fn ($m) => [
                'id' => $m->id,
                'author' => $m->author->value,
                'body' => $m->body,
                'created_at' => $m->created_at->toIso8601String(),
            ])),
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebhookEvent extends Model
{
    protected $fillable = ['event_id', 'type', 'signature_valid', 'result', 'error', 'ticket_id', 'payload'];

    protected function casts(): array
    {
        return ['signature_valid' => 'boolean', 'payload' => 'array'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}

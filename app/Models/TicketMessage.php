<?php

namespace App\Models;

use App\Enums\MessageAuthor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketMessage extends Model
{
    use HasFactory;

    protected $fillable = ['ticket_id', 'author', 'body'];

    protected $touches = ['ticket'];

    protected function casts(): array
    {
        return ['author' => MessageAuthor::class];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}

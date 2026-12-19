<?php

namespace App\Models;

use App\Enums\Channel;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'subject', 'customer_name', 'customer_email', 'channel', 'status', 'priority', 'tags', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'tags' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->oldest();
    }

    /** Move to a new status, enforcing the allowed transitions. */
    public function transitionTo(TicketStatus $next): void
    {
        if ($this->status === $next) {
            return;
        }
        if (! $this->status->canTransitionTo($next)) {
            throw new \DomainException("Cannot move a ticket from {$this->status->value} to {$next->value}.");
        }
        $this->status = $next;
        $this->resolved_at = $next === TicketStatus::Resolved ? now() : ($next->isActive() ? null : $this->resolved_at);
        $this->save();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [TicketStatus::Open->value, TicketStatus::Pending->value]);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q
            ->where('subject', 'like', "%{$term}%")
            ->orWhere('customer_email', 'like', "%{$term}%")
            ->orWhere('customer_name', 'like', "%{$term}%"));
    }
}

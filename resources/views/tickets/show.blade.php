@extends('layouts.app')
@section('title', "#{$ticket->id} {$ticket->subject} · Support Desk")
@section('content')
    <div class="card">
        <h2 style="margin:.2rem 0">#{{ $ticket->id }} {{ $ticket->subject }}</h2>
        <div class="row muted">
            <span class="pill s-{{ $ticket->status->value }}">{{ $ticket->status->label() }}</span>
            <span class="pill p-{{ $ticket->priority->value }}">{{ $ticket->priority->value }}</span>
            @foreach ($ticket->tags ?? [] as $tag)<span class="pill">{{ $tag }}</span>@endforeach
            <span>{{ $ticket->customer_name ?? $ticket->customer_email }} &lt;{{ $ticket->customer_email }}&gt; via {{ $ticket->channel->value }}</span>
        </div>
        <form method="POST" action="{{ route('tickets.status', $ticket) }}" class="row" style="margin-top:.8rem">
            @csrf @method('PATCH')
            <select name="status" aria-label="New status">
                @foreach ($ticket->status->allowedTransitions() as $next)
                    <option value="{{ $next->value }}">{{ $next->label() }}</option>
                @endforeach
            </select>
            <button class="btn btn-light" type="submit">Change status</button>
        </form>
    </div>

    <div class="card">
        @foreach ($ticket->messages as $m)
            <div class="msg {{ $m->author->value }}"><div class="muted">{{ ucfirst($m->author->value) }} · {{ $m->created_at->format('Y-m-d H:i') }}</div>{{ $m->body }}</div>
        @endforeach
    </div>

    @if ($ticket->status->isActive())
        <form method="POST" action="{{ route('tickets.reply', $ticket) }}" class="card">
            @csrf
            <label for="body">Reply</label>
            <textarea id="body" name="body" required>{{ old('body') }}</textarea>
            <p class="muted">Replying moves an open ticket to Pending (waiting on the customer).</p>
            <button type="submit">Send reply</button>
        </form>
    @endif
@endsection

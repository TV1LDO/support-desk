@extends('layouts.app')
@section('title', 'Tickets · Support Desk')
@section('content')
    <form method="GET" class="row card">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search subject, name or email" style="flex:1; min-width:14rem">
        <select name="status">
            <option value="">All statuses</option>
            @foreach (\App\Enums\TicketStatus::cases() as $s)
                <option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }} ({{ $counts[$s->value] ?? 0 }})</option>
            @endforeach
        </select>
        <button class="btn-light btn" type="submit">Filter</button>
    </form>

    <table>
        <thead><tr><th>#</th><th>Subject</th><th>Customer</th><th>Status</th><th>Priority</th><th>Tags</th><th>Updated</th></tr></thead>
        <tbody>
        @forelse ($tickets as $t)
            <tr>
                <td>{{ $t->id }}</td>
                <td><a href="{{ route('tickets.show', $t) }}">{{ $t->subject }}</a><div class="muted">{{ $t->messages_count }} {{ Str::plural('message', $t->messages_count) }} · {{ $t->channel->value }}</div></td>
                <td>{{ $t->customer_name ?? '—' }}<div class="muted">{{ $t->customer_email }}</div></td>
                <td><span class="pill s-{{ $t->status->value }}">{{ $t->status->label() }}</span></td>
                <td><span class="pill p-{{ $t->priority->value }}">{{ $t->priority->value }}</span></td>
                <td>@foreach ($t->tags ?? [] as $tag)<span class="pill">{{ $tag }}</span> @endforeach</td>
                <td class="muted">{{ $t->updated_at->diffForHumans() }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No tickets match.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div style="margin-top:1rem">{{ $tickets->links('partials.pager') }}</div>
@endsection

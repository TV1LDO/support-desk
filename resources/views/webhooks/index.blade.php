@extends('layouts.app')
@section('title', 'Webhook log · Support Desk')
@section('content')
    <p class="muted">Every inbound delivery to <code>POST /api/webhooks/inbound</code>, including rejected ones, so failed deliveries can be debugged here.</p>
    <table>
        <thead><tr><th>Received</th><th>Event</th><th>Signature</th><th>Result</th><th>Ticket</th><th>Payload</th></tr></thead>
        <tbody>
        @forelse ($events as $e)
            <tr>
                <td class="muted">{{ $e->created_at->format('Y-m-d H:i:s') }}</td>
                <td>{{ $e->type ?? '—' }}<div class="muted">{{ $e->event_id ?? 'no id' }}</div></td>
                <td>{{ $e->signature_valid ? 'valid' : 'invalid' }}</td>
                <td><span class="pill">{{ $e->result }}</span>@if ($e->error)<div class="muted">{{ $e->error }}</div>@endif</td>
                <td>@if ($e->ticket_id)<a href="{{ route('tickets.show', $e->ticket_id) }}">#{{ $e->ticket_id }}</a>@else — @endif</td>
                <td><pre>{{ json_encode($e->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre></td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No deliveries yet.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div style="margin-top:1rem">{{ $events->links('partials.pager') }}</div>
@endsection

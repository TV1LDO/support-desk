<?php

namespace App\Http\Controllers;

use App\Enums\Channel;
use App\Enums\TicketStatus;
use App\Http\Requests\StoreTicketRequest;
use App\Models\Ticket;
use App\Models\WebhookEvent;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
            'q' => ['nullable', 'string', 'max:255'],
        ]);
        $tickets = Ticket::query()
            ->withCount('messages')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->search($request->q)
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        $counts = Ticket::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('tickets.index', compact('tickets', 'counts'));
    }

    public function create(): View
    {
        return view('tickets.create');
    }

    public function store(StoreTicketRequest $request, TicketService $service): RedirectResponse
    {
        $ticket = $service->open($request->validated(), Channel::Web);

        return redirect()->route('tickets.show', $ticket)->with('status', 'Ticket created.');
    }

    public function show(Ticket $ticket): View
    {
        return view('tickets.show', ['ticket' => $ticket->load('messages')]);
    }

    public function reply(Request $request, Ticket $ticket, TicketService $service): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:20000']]);
        $service->reply($ticket, $data['body']);

        return back()->with('status', 'Reply sent.');
    }

    public function updateStatus(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(TicketStatus::class)]]);
        try {
            $ticket->transitionTo(TicketStatus::from($data['status']));
        } catch (\DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('status', 'Status updated to '.$ticket->status->label().'.');
    }

    public function webhooks(): View
    {
        return view('webhooks.index', ['events' => WebhookEvent::latest()->paginate(25)]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Enums\Channel;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
            'tag' => ['nullable', 'string', 'max:50'],
            'q' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $tickets = Ticket::query()
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->tag, fn ($q, $t) => $q->whereJsonContains('tags', $t))
            ->search($request->q)
            ->latest('updated_at')
            ->paginate($request->integer('per_page', 20));

        return TicketResource::collection($tickets);
    }

    public function store(StoreTicketRequest $request, TicketService $service): JsonResponse
    {
        $ticket = $service->open($request->validated(), Channel::Api);

        return TicketResource::make($ticket->load('messages'))->response()->setStatusCode(201);
    }

    public function show(Ticket $ticket): TicketResource
    {
        return TicketResource::make($ticket->load('messages'));
    }

    public function update(Request $request, Ticket $ticket): TicketResource|JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(TicketStatus::class)]]);
        try {
            $ticket->transitionTo(TicketStatus::from($data['status']));
        } catch (\DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 409);
        }

        return TicketResource::make($ticket->load('messages'));
    }

    public function reply(Request $request, Ticket $ticket, TicketService $service): TicketResource
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:20000']]);

        return TicketResource::make($service->reply($ticket, $data['body'])->load('messages'));
    }
}

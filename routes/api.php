<?php

use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\InboundWebhookController;
use App\Http\Middleware\RequireApiToken;
use Illuminate\Support\Facades\Route;

// Signed with HMAC, not a bearer token: the sender is another system.
Route::post('/webhooks/inbound', InboundWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('webhooks.inbound');

Route::middleware([RequireApiToken::class, 'throttle:60,1'])->group(function () {
    Route::get('/tickets', [TicketController::class, 'index']);
    Route::post('/tickets', [TicketController::class, 'store']);
    Route::get('/tickets/{ticket}', [TicketController::class, 'show']);
    Route::patch('/tickets/{ticket}', [TicketController::class, 'update']);
    Route::post('/tickets/{ticket}/replies', [TicketController::class, 'reply']);
});

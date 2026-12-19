# Support Desk

A small support-ticket system for an API product, built with **Laravel 13** and **PHP 8.4**.
Customers write in by web form, JSON API or a signed inbound webhook (for example from an
email or Telegram bridge); agents triage, reply and resolve tickets in a simple web UI.

## Features

- **Tickets and conversations:** each ticket holds the customer's messages and agent replies.
- **Status workflow with enforced transitions:** `open → pending → resolved → closed`, with
  reopening. An agent reply moves an open ticket to *pending*; a new customer message moves a
  pending ticket back to *open*. Invalid transitions are rejected (HTTP 409 on the API).
- **Automatic triage:** a rule-based tagger adds tags (`billing`, `webhook`, `api`, `bug`,
  `onboarding`, `account`) and a priority (urgent for outages, high for billing) from the text.
  Whole-word matching, so "apiary" is not tagged `api`. It sits behind one `classify()` method,
  ready to be swapped for an LLM classifier.
- **Signed inbound webhook** (`POST /api/webhooks/inbound`):
  - HMAC-SHA256 signature over `timestamp.body`, compared in constant time
  - replay protection: deliveries older than 5 minutes are rejected
  - **idempotent:** a retried event id is processed once, even when two retries race
  - follow-up messages join the customer's open ticket instead of creating duplicates
- **Webhook log page:** every delivery is recorded (valid, rejected or invalid, with the
  reason and payload), so a failing integration can be debugged from the UI.
- **JSON API** with bearer-token auth, filters (`status`, `tag`, `q`), pagination and rate limiting.
- **27 automated tests** (PHPUnit): signature checks, retries, transitions, API auth,
  validation, search and HTML escaping.

## Quick start

Requires PHP 8.3+ (with `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`) and Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed      # SQLite database with demo tickets
php artisan serve               # http://127.0.0.1:8000
```

Set `SUPPORT_API_TOKEN` and `SUPPORT_WEBHOOK_SECRET` in `.env` to enable the API and the webhook.
With no token set the API answers `503`, so it is never accidentally open.

Run the tests:

```bash
php artisan test
```

## API

All endpoints except the webhook need `Authorization: Bearer <SUPPORT_API_TOKEN>`.

| Method | Path | Purpose |
|---|---|---|
| `GET` | `/api/tickets?status=open&tag=billing&q=refund` | List and filter tickets |
| `POST` | `/api/tickets` | Open a ticket (`subject`, `body`, `customer_email`, optional `customer_name`, `priority`) |
| `GET` | `/api/tickets/{id}` | Ticket with its messages |
| `PATCH` | `/api/tickets/{id}` | Change status (`{"status": "resolved"}`) |
| `POST` | `/api/tickets/{id}/replies` | Agent reply (`{"body": "..."}`) |

## Inbound webhook

```
POST /api/webhooks/inbound
X-Webhook-Timestamp: 1766160000
X-Webhook-Signature: sha256=<hex HMAC-SHA256 of "1766160000.<raw body>" with SUPPORT_WEBHOOK_SECRET>

{
  "id": "evt_123",
  "type": "message.received",
  "data": {
    "customer_email": "ana@agency.example",
    "customer_name": "Ana",
    "subject": "Webhook deliveries failing",
    "body": "Every delivery returns 401 since we rotated our secret.",
    "channel": "telegram"
  }
}
```

| Response | Meaning |
|---|---|
| `201 {"status":"processed","ticket_id":…}` | New ticket, or message added to the customer's open ticket |
| `200 {"status":"duplicate"}` | This event id was already processed (safe to retry) |
| `401` | Bad or missing signature, or a stale timestamp |
| `422` | Signed, but the payload is invalid |

## Code map

| Path | What it does |
|---|---|
| `app/Services/TicketService.php` | Opening tickets, routing customer messages, agent replies |
| `app/Services/TicketTagger.php` | Tag and priority rules |
| `app/Services/WebhookSignature.php` | Signing and verification |
| `app/Http/Controllers/InboundWebhookController.php` | Verify, validate, dedupe, process, log |
| `app/Enums/TicketStatus.php` | Statuses and allowed transitions |
| `tests/` | Feature and unit tests |

## Built with

Laravel 13, PHP 8.4, SQLite, Blade. Developed with Claude Code as an AI pair programmer.

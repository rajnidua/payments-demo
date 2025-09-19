<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessPaymentEvent;
use App\Models\PaymentEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StripeController extends Controller
{
    public function __invoke(Request $request)
    {
        $payload = json_decode($request->getContent(), true) ?? [];
        $eventId = $payload['id'] ?? Str::uuid()->toString();

        $evt = PaymentEvent::firstOrCreate(['event_id' => $eventId], [
            'type'    => $payload['type'] ?? 'payment_intent.succeeded',
            'payload' => $payload,
            'status'  => 'received',
        ]);

        if (! $evt->wasRecentlyCreated) {
            return response()->json(['ok' => true, 'idempotent' => true]);
        }

        ProcessPaymentEvent::dispatch($evt->id)->onQueue('payments');

        return response()->json(['ok' => true]);
    }
}

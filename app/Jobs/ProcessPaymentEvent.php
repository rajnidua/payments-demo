<?php

namespace App\Jobs;

use App\Models\PaymentEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Throwable;

class ProcessPaymentEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries   = 3;
    public $backoff = [5, 30, 120];

    public function __construct(public int $paymentEventId) {}

    public function tags(): array {
        return ['queue:payments', "payment_event:{$this->paymentEventId}"];
    }

    public function middleware(): array {
        return [
            new WithoutOverlapping("payment-event-{$this->paymentEventId}"),
            new RateLimited('payments'),
        ];
    }

    public function handle(): void
    {
        DB::transaction(function () {
            $evt = PaymentEvent::lockForUpdate()->findOrFail($this->paymentEventId);
            if ($evt->status === 'processed') return;

            // Process payment based on event type
            $payload = $evt->payload;
            
            switch ($evt->type) {
                case 'payment_intent.succeeded':
                    $this->handlePaymentSuccess($payload);
                    break;
                case 'payment_intent.payment_failed':
                    $this->handlePaymentFailure($payload);
                    break;
                case 'invoice.payment_succeeded':
                    $this->handleInvoicePayment($payload);
                    break;
                default:
                    // Log unhandled event type
                    \Log::info("Unhandled payment event type: {$evt->type}", ['event_id' => $evt->event_id]);
            }

            $evt->status = 'processed';
            $evt->save();
        });
    }

    private function handlePaymentSuccess(array $payload): void
    {
        $paymentIntent = $payload['data']['object'] ?? [];
        $amount = $paymentIntent['amount'] ?? 0;
        $currency = $paymentIntent['currency'] ?? 'usd';
        
        // Update user balance, send confirmation email, etc.
        \Log::info("Payment succeeded", [
            'amount' => $amount,
            'currency' => $currency,
            'payment_intent_id' => $paymentIntent['id'] ?? null
        ]);
    }

    private function handlePaymentFailure(array $payload): void
    {
        $paymentIntent = $payload['data']['object'] ?? [];

        // Notify user of failed payment, retry logic, etc.
        \Log::warning("Payment failed", [
            'payment_intent_id' => $paymentIntent['id'] ?? null,
            'failure_reason' => $paymentIntent['last_payment_error']['message'] ?? 'Unknown'
        ]);
    }

    private function handleInvoicePayment(array $payload): void
    {
        $invoice = $payload['data']['object'] ?? [];
        
        // Mark invoice as paid, update subscription status, etc.
        \Log::info("Invoice payment succeeded", [
            'invoice_id' => $invoice['id'] ?? null,
            'amount_paid' => $invoice['amount_paid'] ?? 0
        ]);
    }

    public function failed(Throwable $e): void
    {
        PaymentEvent::whereKey($this->paymentEventId)
            ->update(['status' => 'failed', 'error' => $e->getMessage()]);
    }
}

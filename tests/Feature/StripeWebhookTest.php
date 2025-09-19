<?php

namespace Tests\Feature;

use App\Jobs\ProcessPaymentEvent;
use App\Models\PaymentEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_stripe_webhook_creates_payment_event_and_dispatches_job(): void
    {
        $payload = [
            'id' => 'evt_test_webhook_123',
            'type' => 'payment_intent.succeeded',
            'data' => [
                'object' => [
                    'id' => 'pi_test_123456',
                    'amount' => 2000,
                    'currency' => 'usd',
                    'status' => 'succeeded'
                ]
            ]
        ];

        $response = $this->postJson('/api/webhooks/stripe', $payload);

        $response->assertStatus(200)
                 ->assertJson(['ok' => true]);

        // Assert payment event was created
        $this->assertDatabaseHas('payment_events', [
            'event_id' => 'evt_test_webhook_123',
            'type' => 'payment_intent.succeeded',
            'status' => 'received'
        ]);

        // Assert job was dispatched
        Queue::assertPushed(ProcessPaymentEvent::class, function ($job) {
            $paymentEvent = PaymentEvent::where('event_id', 'evt_test_webhook_123')->first();
            return $job->paymentEventId === $paymentEvent->id;
        });
    }

    public function test_stripe_webhook_handles_duplicate_events_idempotently(): void
    {
        // Create initial payment event
        $payload = [
            'id' => 'evt_test_duplicate_' . uniqid(),
            'type' => 'payment_intent.succeeded'
        ];

        // First request
        $response1 = $this->postJson('/api/webhooks/stripe', $payload);
        $response1->assertStatus(200)
                  ->assertJson(['ok' => true]);

        // Second request with same event ID
        $response2 = $this->postJson('/api/webhooks/stripe', $payload);
        $response2->assertStatus(200)
                  ->assertJson([
                      'ok' => true,
                      'idempotent' => true
                  ]);

        // Assert only one payment event exists for this specific event ID
        $this->assertDatabaseCount('payment_events', 
            PaymentEvent::where('event_id', $payload['id'])->count()
        );

        // Assert job was only dispatched once
        Queue::assertPushed(ProcessPaymentEvent::class, 1);
    }

    public function test_stripe_webhook_handles_missing_event_id(): void
    {
        $eventId = 'evt_test_missing_' . uniqid();
        $payload = [
            'type' => 'payment_intent.succeeded',
            'data' => [
                'object' => [
                    'id' => 'pi_test_no_event_id',
                    'amount' => 1500
                ]
            ]
        ];

        $response = $this->postJson('/api/webhooks/stripe', $payload);

        $response->assertStatus(200)
                 ->assertJson(['ok' => true]);

        // Assert payment event was created with generated UUID
        $latestEvent = PaymentEvent::latest()->first();
        $this->assertNotNull($latestEvent->event_id);
        $this->assertEquals('payment_intent.succeeded', $latestEvent->type);
    }

    public function test_stripe_webhook_handles_empty_payload(): void
    {
        $response = $this->postJson('/api/webhooks/stripe', []);

        $response->assertStatus(200)
                 ->assertJson(['ok' => true]);

        // Assert payment event was created with defaults
        $this->assertDatabaseHas('payment_events', [
            'type' => 'payment_intent.succeeded',
            'status' => 'received'
        ]);
    }

    public function test_stripe_webhook_stores_complete_payload(): void
    {
        $payload = [
            'id' => 'evt_test_complete_payload',
            'type' => 'invoice.payment_succeeded',
            'data' => [
                'object' => [
                    'id' => 'in_test_123456',
                    'amount_paid' => 5000,
                    'currency' => 'usd',
                    'customer' => 'cus_test_customer',
                    'metadata' => [
                        'order_id' => 'order_12345'
                    ]
                ]
            ],
            'livemode' => false,
            'pending_webhooks' => 1,
            'request' => [
                'id' => 'req_test_123',
                'idempotency_key' => null
            ]
        ];

        $response = $this->postJson('/api/webhooks/stripe', $payload);

        $response->assertStatus(200)
                 ->assertJson(['ok' => true]);

        $paymentEvent = PaymentEvent::where('event_id', 'evt_test_complete_payload')->first();
        
        $this->assertNotNull($paymentEvent);
        $this->assertEquals('invoice.payment_succeeded', $paymentEvent->type);
        $this->assertEquals($payload, $paymentEvent->payload);
    }

    public function test_stripe_webhook_job_is_queued_on_payments_queue(): void
    {
        $payload = [
            'id' => 'evt_test_queue_123',
            'type' => 'payment_intent.succeeded'
        ];

        $this->postJson('/api/webhooks/stripe', $payload);

        Queue::assertPushedOn('payments', ProcessPaymentEvent::class);
    }
}

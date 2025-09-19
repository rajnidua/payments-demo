<?php

namespace Tests\Unit\Models;

use App\Models\PaymentEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentEventTest extends TestCase
{
    use RefreshDatabase;

    
    /**
     * Tests the functionality of the target method or class.
     *
     * This test verifies that the expected behavior occurs under specific conditions.
     * It may include assertions to validate outputs, exceptions, or side effects.
     *
     * @return void
     */
    public function test_payment_event_can_be_created(): void
    {
        // Arrange: Prepare the attributes for the PaymentEvent model

        // Act: Create a new PaymentEvent instance with the given attributes

        // Assert: Verify the PaymentEvent was created correctly and its properties match the expected values
        $paymentEvent = PaymentEvent::create([
            'event_id' => 'evt_test_123',
            'type' => 'payment_intent.succeeded',
            'payload' => [
                'id' => 'evt_test_123',
                'type' => 'payment_intent.succeeded',
                'data' => ['test' => 'data']
            ],
            'status' => 'received'
        ]);

        $this->assertInstanceOf(PaymentEvent::class, $paymentEvent);
        $this->assertEquals('evt_test_123', $paymentEvent->event_id);
        $this->assertEquals('payment_intent.succeeded', $paymentEvent->type);
        $this->assertEquals('received', $paymentEvent->status);
        $this->assertIsArray($paymentEvent->payload);
    }

    

}

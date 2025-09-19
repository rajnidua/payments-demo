<?php

namespace Tests\Unit\Jobs;

use App\Jobs\ProcessPaymentEvent;
use App\Models\PaymentEvent;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class ProcessPaymentEventTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_processes_payment_event_successfully(): void
    {
        // Create a payment event
        $paymentEvent = PaymentEvent::create([
            'event_id' => 'evt_test_process_123',
            'type' => 'payment_intent.succeeded',
            'payload' => [
                'id' => 'evt_test_process_123',
                'type' => 'payment_intent.succeeded',
                'data' => [
                    'object' => [
                        'id' => 'pi_test_123',
                        'amount' => 2000
                    ]
                ]
            ],
            'status' => 'received'
        ]);

        // Process the job
        $job = new ProcessPaymentEvent($paymentEvent->id);
        $job->handle();

        // Assert payment event status was updated
        $paymentEvent->refresh();
        $this->assertEquals('processed', $paymentEvent->status);
    }

    public function test_job_skips_already_processed_events(): void
    {
        // Create an already processed payment event
        $paymentEvent = PaymentEvent::create([
            'event_id' => 'evt_test_already_processed',
            'type' => 'payment_intent.succeeded',
            'payload' => ['test' => 'data'],
            'status' => 'processed'
        ]);

        // Process the job
        $job = new ProcessPaymentEvent($paymentEvent->id);
        $job->handle();

        // Assert status remains unchanged
        $paymentEvent->refresh();
        $this->assertEquals('processed', $paymentEvent->status);
    }

    public function test_job_throws_exception_for_nonexistent_payment_event(): void
    {
        // Arrange: Set up a non-existent payment event ID
        $nonExistentId = 99999;

        // Assert: Expect an exception to be thrown for non-existent payment event
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        // Act: Try to process a job with non-existent payment event ID
        $job = new ProcessPaymentEvent($nonExistentId);
        $job->handle();
    }

    public function test_job_handles_database_transaction_failure(): void
    {
        // Create a payment event
        $paymentEvent = PaymentEvent::create([
            'event_id' => 'evt_test_transaction_fail',
            'type' => 'payment_intent.succeeded',
            'payload' => ['test' => 'data'],
            'status' => 'received'
        ]);

        // Mock DB to throw an exception
        DB::shouldReceive('transaction')
            ->once()
            ->andThrow(new Exception('Database transaction failed'));

        // Assert exception is thrown
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Database transaction failed');

        // Act: Process the job
        $job = new ProcessPaymentEvent($paymentEvent->id);
        $job->handle();
    }
}

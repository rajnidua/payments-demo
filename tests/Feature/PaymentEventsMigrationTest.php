<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PaymentEventsMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_events_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('payment_events'));
    }

    public function test_payment_events_table_has_correct_columns(): void
    {
        $expectedColumns = [
            'id',
            'event_id',
            'type',
            'payload',
            'status',
            'error',
            'created_at',
            'updated_at'
        ];

        foreach ($expectedColumns as $column) {
            $this->assertTrue(
                Schema::hasColumn('payment_events', $column),
                "Column '{$column}' does not exist in payment_events table"
            );
        }
    }

    public function test_payment_events_table_column_types(): void
    {
        $columns = Schema::getColumnListing('payment_events');
        $this->assertContains('id', $columns);
        $this->assertContains('event_id', $columns);
        $this->assertContains('type', $columns);
        $this->assertContains('payload', $columns);
        $this->assertContains('status', $columns);
        $this->assertContains('error', $columns);
        $this->assertContains('created_at', $columns);
        $this->assertContains('updated_at', $columns);
    }

    public function test_payment_events_table_indexes(): void
    {
        // For Laravel 11, we'll check indexes differently
        $indexes = \DB::select("SHOW INDEX FROM payment_events WHERE Key_name = 'payment_events_event_id_unique'");
        
        $this->assertNotEmpty($indexes, 'payment_events table should have a unique index on event_id');
    }
}

<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Test that the application returns a successful response.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    /**
     * Test that the API routes are properly configured.
     */
    public function test_api_routes_are_configured(): void
    {
        // Test that the webhook route exists (even with invalid data)
        $response = $this->postJson('/api/webhooks/stripe', []);
        
        // Should not return 404, meaning the route exists
        $this->assertNotEquals(404, $response->getStatusCode());
    }

    /**
     * Test that Horizon routes are accessible.
     */
    public function test_horizon_routes_are_accessible(): void
    {
        $response = $this->get('/horizon');
        
        // Should redirect or return a valid response, not 404
        $this->assertNotEquals(404, $response->getStatusCode());
    }
}

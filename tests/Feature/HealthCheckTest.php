<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_readiness_endpoint_checks_database_and_disables_caching(): void
    {
        $response = $this->get(route('health.ready'))
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}

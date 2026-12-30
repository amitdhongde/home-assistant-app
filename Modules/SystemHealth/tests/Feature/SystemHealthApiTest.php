<?php

namespace Modules\SystemHealth\Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SystemHealthApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('systemhealth.cache_store', 'array');
        Cache::store('array')->forget('system-health.latest');
    }

    public function test_health_endpoint_returns_unknown_targets_before_the_first_scheduled_check(): void
    {
        $this->getJson('/api/system/health')
            ->assertOk()
            ->assertJsonPath('overall_status', 'unknown')
            ->assertJsonPath('checked_at', null)
            ->assertJsonPath('targets.0.id', 'home-assistant')
            ->assertJsonPath('targets.0.status', 'unknown')
            ->assertJsonPath('targets.3.id', 'database');
    }

    public function test_health_endpoint_returns_a_single_target(): void
    {
        $this->getJson('/api/system/health/raspberry-pi')
            ->assertOk()
            ->assertJsonPath('id', 'raspberry-pi')
            ->assertJsonPath('status', 'unknown');
    }

    public function test_health_endpoint_returns_not_found_for_an_unknown_target(): void
    {
        $this->getJson('/api/system/health/not-a-target')
            ->assertNotFound()
            ->assertJsonPath('message', 'The requested health target was not found.');
    }
}

<?php

namespace Modules\SystemHealth\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Modules\SystemHealth\Services\HealthHistoryStore;
use Tests\TestCase;

class SystemHealthApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('systemhealth.cache_store', 'array');
        config()->set('systemhealth.history_disk', 'local');
        Cache::store('array')->forget('system-health.latest');
        Storage::fake('local');
    }

    public function test_health_api_requires_an_authenticated_session(): void
    {
        $this->getJson('/api/system/health')->assertUnauthorized();
    }

    public function test_health_endpoint_returns_unknown_targets_before_first_check(): void
    {
        $this->actingAs(User::factory()->make(['id' => 1]))
            ->getJson('/api/system/health')
            ->assertOk()
            ->assertJsonPath('overall_status', 'unknown')
            ->assertJsonPath('checked_at', null)
            ->assertJsonPath('targets.0.id', 'home-assistant')
            ->assertJsonPath('targets.0.status', 'unknown')
            ->assertJsonPath('targets.3.id', 'database');
    }

    public function test_health_endpoint_returns_a_single_target(): void
    {
        $this->actingAs(User::factory()->make(['id' => 1]))
            ->getJson('/api/system/health/raspberry-pi')
            ->assertOk()
            ->assertJsonPath('id', 'raspberry-pi')
            ->assertJsonPath('status', 'unknown');
    }

    public function test_health_endpoint_returns_not_found_for_an_unknown_target(): void
    {
        $this->actingAs(User::factory()->make(['id' => 1]))
            ->getJson('/api/system/health/not-a-target')
            ->assertNotFound()
            ->assertJsonPath('message', 'The requested health target was not found.');
    }

    public function test_target_history_is_available_to_authenticated_users(): void
    {
        $timestamp = now('UTC')->toIso8601String();

        app(HealthHistoryStore::class)->append([
            'checked_at' => $timestamp,
            'targets' => [[
                'id' => 'database',
                'name' => 'Database',
                'status' => 'online',
                'checked_at' => $timestamp,
                'response_time_ms' => 4,
                'metrics' => [],
            ]],
        ]);

        $this->actingAs(User::factory()->make(['id' => 1]))
            ->getJson('/api/system/health/database/history')
            ->assertOk()
            ->assertJsonPath('target', 'database')
            ->assertJsonPath('count', 1)
            ->assertJsonPath('data.0.status', 'online');
    }
}

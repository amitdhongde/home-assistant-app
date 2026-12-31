<?php

namespace Modules\SystemHealth\Tests\Feature;

use Illuminate\Support\Facades\Http;
use Modules\SystemHealth\Services\Checks\HomeAssistantHealthCheck;
use Tests\TestCase;

class HomeAssistantHealthCheckTest extends TestCase
{
    public function test_home_assistant_is_online_when_its_authenticated_api_probe_succeeds(): void
    {
        config()->set('homeassistantconnect.rest.base_url', 'http://ha.example.test');
        config()->set('homeassistantconnect.rest.access_token', 'test-token');
        config()->set('systemhealth.docker.api_url', '');

        Http::preventStrayRequests();
        Http::fake([
            'http://ha.example.test/api/' => Http::response(['message' => 'API running.'], 200),
        ]);

        $result = app(HomeAssistantHealthCheck::class)->check();

        $this->assertSame('online', $result->status->value);
        $this->assertSame('online', $result->checks['api']['status']);
        Http::assertSent(fn ($request): bool =>
            $request->hasHeader('Authorization', 'Bearer test-token')
        );
    }

    public function test_home_assistant_is_unknown_when_api_credentials_are_not_configured(): void
    {
        config()->set('homeassistantconnect.rest.base_url', '');
        config()->set('homeassistantconnect.rest.access_token', '');
        config()->set('systemhealth.docker.api_url', '');

        $result = app(HomeAssistantHealthCheck::class)->check();

        $this->assertSame('unknown', $result->status->value);
        $this->assertNull($result->responseTimeMs);
    }
}

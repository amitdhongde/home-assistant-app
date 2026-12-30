<?php

namespace Modules\SystemHealth\Tests\Feature;

use Illuminate\Support\Facades\Http;
use Modules\SystemHealth\Services\DockerContainerInspector;
use Tests\TestCase;

class DockerContainerInspectorTest extends TestCase
{
    public function test_running_container_includes_health_and_resource_metrics(): void
    {
        config()->set('systemhealth.docker.api_url', 'http://docker-proxy.example.test');
        config()->set('systemhealth.docker.api_version', 'v1.41');

        Http::preventStrayRequests();
        Http::fake([
            'docker-proxy.example.test/v1.41/containers/homeassistant/json' => Http::response([
                'State' => [
                    'Running' => true,
                    'Status' => 'running',
                    'Health' => ['Status' => 'healthy'],
                ],
            ], 200),
            'docker-proxy.example.test/v1.41/containers/homeassistant/stats?stream=false' => Http::response([
                'cpu_stats' => [
                    'cpu_usage' => ['total_usage' => 300],
                    'system_cpu_usage' => 1000,
                    'online_cpus' => 2,
                ],
                'precpu_stats' => [
                    'cpu_usage' => ['total_usage' => 200],
                    'system_cpu_usage' => 900,
                ],
                'memory_stats' => [
                    'usage' => 250,
                    'limit' => 1000,
                    'stats' => ['total_inactive_file' => 50],
                ],
            ], 200),
        ]);

        $result = app(DockerContainerInspector::class)->inspect('homeassistant');

        $this->assertSame('online', $result['check']['status']);
        $this->assertSame('healthy', $result['check']['health_status']);
        $this->assertSame(200.0, $result['metrics']['cpu_percent']);
        $this->assertSame(20.0, $result['metrics']['memory_percent']);
    }

    public function test_missing_container_is_reported_as_offline(): void
    {
        config()->set('systemhealth.docker.api_url', 'http://docker-proxy.example.test');
        config()->set('systemhealth.docker.api_version', 'v1.41');

        Http::preventStrayRequests();
        Http::fake([
            'docker-proxy.example.test/v1.41/containers/absent/json' => Http::response([], 404),
        ]);

        $result = app(DockerContainerInspector::class)->inspect('absent');

        $this->assertSame('offline', $result['check']['status']);
    }

    public function test_docker_inspection_is_skipped_when_no_proxy_is_configured(): void
    {
        config()->set('systemhealth.docker.api_url', '');

        $this->assertNull(app(DockerContainerInspector::class)->inspect('homeassistant'));
    }
}

<?php

namespace Modules\SystemHealth\Tests\Feature;

use Modules\SystemHealth\Services\Checks\DatabaseHealthCheck;
use Tests\TestCase;

class DatabaseHealthCheckTest extends TestCase
{
    public function test_database_is_online_when_a_simple_query_succeeds(): void
    {
        config()->set('systemhealth.database.connection', 'sqlite');
        config()->set('systemhealth.docker.api_url', '');

        $result = app(DatabaseHealthCheck::class)->check();

        $this->assertSame('online', $result->status->value);
        $this->assertSame('online', $result->checks['connection']['status']);
    }
}

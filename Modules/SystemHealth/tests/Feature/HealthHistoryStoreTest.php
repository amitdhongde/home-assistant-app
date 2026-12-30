<?php

namespace Modules\SystemHealth\Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Modules\SystemHealth\Services\HealthHistoryStore;
use Tests\TestCase;

class HealthHistoryStoreTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('systemhealth.history_disk', 'local');
        config()->set('systemhealth.history_retention_days', 30);
        Storage::fake('local');
    }

    public function test_snapshot_is_appended_and_read_by_target(): void
    {
        $timestamp = now('UTC')->toIso8601String();

        app(HealthHistoryStore::class)->append([
            'checked_at' => $timestamp,
            'targets' => [
                ['id' => 'home-assistant', 'status' => 'online', 'checked_at' => $timestamp],
                ['id' => 'database', 'status' => 'degraded', 'checked_at' => $timestamp],
            ],
        ]);

        $history = app(HealthHistoryStore::class)->forTarget('database');

        $this->assertCount(1, $history);
        $this->assertSame('degraded', $history[0]['status']);
    }
}

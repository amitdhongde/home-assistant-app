<?php

namespace Modules\SystemHealth\Console\Commands;

use Illuminate\Console\Command;
use Modules\SystemHealth\Services\SystemHealthService;

final class RunSystemHealthChecksCommand extends Command
{
    protected $signature = 'system-health:check';

    protected $description = 'Check the availability and resource health of configured infrastructure targets.';

    public function handle(SystemHealthService $systemHealth): int
    {
        $snapshot = $systemHealth->runChecks();
        $rows = [];

        foreach ($snapshot['targets'] as $target) {
            $rows[] = [
                $target['name'],
                strtoupper($target['status']),
                $target['response_time_ms'] === null ? '—' : $target['response_time_ms'].' ms',
            ];
        }

        $this->table(['Target', 'Status', 'Response'], $rows);
        $this->line('Overall status: '.strtoupper($snapshot['overall_status']));

        return self::SUCCESS;
    }
}

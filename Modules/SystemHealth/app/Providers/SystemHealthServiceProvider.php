<?php

namespace Modules\SystemHealth\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Modules\SystemHealth\Console\Commands\RunSystemHealthChecksCommand;
use Modules\SystemHealth\Contracts\MqttBrokerProbe;
use Modules\SystemHealth\Services\PhpMqttBrokerProbe;
use Nwidart\Modules\Support\ModuleServiceProvider;

final class SystemHealthServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'SystemHealth';

    protected string $nameLower = 'systemhealth';

    /**
     * @var array<int, class-string>
     */
    protected array $providers = [
        SystemHealthRouteServiceProvider::class,
    ];

    /**
     * @var array<int, class-string>
     */
    protected array $commands = [
        RunSystemHealthChecksCommand::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->singleton(MqttBrokerProbe::class, PhpMqttBrokerProbe::class);
    }

    protected function configureSchedules(Schedule $schedule): void
    {
        $schedule->command('system-health:check')
            ->everyMinute()
            ->withoutOverlapping(5);
    }
}

<?php

namespace Melassy\LaravelMaintenanceTasks\Commands;

use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'maintenance-tasks:install';

    protected $description = 'Install the Laravel Maintenance Tasks package (publishes config, migrations, and runs migrate)';

    public function handle(): int
    {
        $this->comment('Publishing Maintenance Tasks configuration...');
        $this->callSilent('vendor:publish', ['--tag' => 'maintenance-tasks-config']);

        $this->comment('Publishing Maintenance Tasks migrations...');
        $this->callSilent('vendor:publish', ['--tag' => 'maintenance-tasks-migrations']);

        $this->comment('Running migrations...');
        $this->call('migrate');

        $this->info('Maintenance Tasks installed successfully.');

        return self::SUCCESS;
    }
}

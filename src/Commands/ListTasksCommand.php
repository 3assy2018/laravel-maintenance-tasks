<?php

namespace Melassy\LaravelMaintenanceTasks\Commands;

use Illuminate\Console\Command;

class ListTasksCommand extends Command
{
    protected $signature = 'maintenance-tasks:list';

    protected $description = 'List all available maintenance task classes';

    public function handle(): int
    {
        $this->info('Maintenance tasks list — not yet implemented.');
        return self::SUCCESS;
    }
}

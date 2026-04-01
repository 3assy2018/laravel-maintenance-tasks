<?php

namespace Melassy\LaravelMaintenanceTasks\Commands;

use Illuminate\Console\Command;

class LaravelMaintenanceTasksCommand extends Command
{
    public $signature = 'laravel-maintenance-tasks';

    public $description = 'My command';

    public function handle(): int
    {
        $this->comment('All done');

        return self::SUCCESS;
    }
}

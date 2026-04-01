<?php

namespace Melassy\LaravelMaintenanceTasks\Commands;

use Illuminate\Console\Command;

class RunTaskCommand extends Command
{
    protected $signature = 'maintenance-tasks:run {task : The fully-qualified task class name}';

    protected $description = 'Enqueue a maintenance task for execution';

    public function handle(): int
    {
        $this->info('maintenance-tasks:run — not yet implemented.');
        return self::SUCCESS;
    }
}

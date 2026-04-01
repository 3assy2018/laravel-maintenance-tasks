<?php

namespace Melassy\LaravelMaintenanceTasks\Commands;

use Illuminate\Console\Command;

class MakeTaskCommand extends Command
{
    protected $signature = 'maintenance-tasks:make-task {name : The name of the task class to generate}';

    protected $description = 'Generate a new maintenance task class';

    public function handle(): int
    {
        $this->info('maintenance-tasks:make-task — not yet implemented.');
        return self::SUCCESS;
    }
}

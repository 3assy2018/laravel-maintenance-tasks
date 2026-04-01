<?php

namespace Melassy\LaravelMaintenanceTasks\Commands;

use Illuminate\Console\Command;
use Melassy\LaravelMaintenanceTasks\Support\TaskDiscovery;

class ListTasksCommand extends Command
{
    protected $signature = 'maintenance-tasks:list';

    protected $description = 'List all available maintenance task classes';

    public function handle(): int
    {
        $tasks = TaskDiscovery::allTasks();

        if (empty($tasks)) {
            $this->info('No maintenance tasks found.');

            return self::SUCCESS;
        }

        $this->table(
            ['Task Class'],
            array_map(fn ($class) => [$class], $tasks)
        );

        return self::SUCCESS;
    }
}

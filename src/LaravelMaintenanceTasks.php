<?php

namespace Melassy\LaravelMaintenanceTasks;

use Closure;
use Illuminate\Routing\Controller;

class LaravelMaintenanceTasks
{
    public static function tasksNamespace(): string
    {
        return config('maintenance-tasks.tasks_namespace', 'App\\Tasks\\Maintenance');
    }

    public static function jobClass(): string
    {
        return config('maintenance-tasks.job', Jobs\MaintenanceTaskJob::class);
    }

    public static function parentController(): string
    {
        return config('maintenance-tasks.parent_controller', Controller::class);
    }

    public static function path(): string
    {
        return config('maintenance-tasks.path', 'maintenance-tasks');
    }

    public static function middleware(): array
    {
        return config('maintenance-tasks.middleware', ['web']);
    }

    public static function domain(): ?string
    {
        return config('maintenance-tasks.domain');
    }

    public static function tickerDelay(): float
    {
        return (float) config('maintenance-tasks.ticker_delay', 1);
    }

    public static function stuckTaskDuration(): int
    {
        return (int) config('maintenance-tasks.stuck_task_duration', 300);
    }

    public static function statusReloadFrequency(): float
    {
        return (float) config('maintenance-tasks.status_reload_frequency', 1);
    }

    public static function maxJobRuntime(): int
    {
        return (int) config('maintenance-tasks.max_job_runtime', 300);
    }

    public static function storageDisk(): ?string
    {
        return config('maintenance-tasks.storage_disk');
    }

    public static function backtraceCleaner(): mixed
    {
        return config('maintenance-tasks.backtrace_cleaner');
    }

    public static function reportErrorsAsHandled(): bool
    {
        return (bool) config('maintenance-tasks.report_errors_as_handled', true);
    }

    public static function serializeCursorsAsJson(): bool
    {
        return (bool) config('maintenance-tasks.serialize_cursors_as_json', false);
    }

    public static function metadata(): ?Closure
    {
        $value = config('maintenance-tasks.metadata');

        return $value instanceof Closure ? $value : null;
    }
}

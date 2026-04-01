<?php

namespace Melassy\LaravelMaintenanceTasks\Support;

use Illuminate\Support\Collection;
use Melassy\LaravelMaintenanceTasks\Models\Run;
use ReflectionClass;

class TaskDataShow
{
    public function __construct(
        public readonly string $name,
        /** @var Collection<int, Run> */
        public readonly Collection $activeRuns,
        /** @var Collection<int, Run> */
        public readonly Collection $completedRuns,
        public readonly RunsPage $runsPage,
        public readonly ?string $code,
        public readonly bool $deleted,
        public readonly bool $csvTask,
        /** @var list<string> */
        public readonly array $parameterNames,
    ) {}

    /** Short display name (class basename). */
    public function displayName(): string
    {
        return class_basename($this->name);
    }

    /**
     * Build a TaskDataShow for the given task class and optional pagination cursor.
     */
    public static function forTask(string $taskClass, ?int $cursor = null): ?self
    {
        $deleted = ! class_exists($taskClass);

        // Resolve task instance properties (if class still exists)
        $csvTask        = false;
        $parameterNames = [];

        if (! $deleted) {
            try {
                $instance       = app()->make($taskClass);
                $csvTask        = $instance->isCsvCollection();
                $parameterNames = $taskClass::taskParameterNames();
            } catch (\Throwable) {
                // Graceful fallback
            }
        }

        // Source code
        $code = null;
        if (! $deleted) {
            try {
                $reflection = new ReflectionClass($taskClass);
                $file       = $reflection->getFileName();
                if ($file !== false && is_readable($file)) {
                    $code = file_get_contents($file);
                }
            } catch (\Throwable) {
                // Ignore
            }
        }

        // Active runs
        $activeRuns = Run::where('task_name', $taskClass)
            ->whereIn('status', RunStatusValidator::activeStatuses())
            ->orderByDesc('id')
            ->get();

        // Completed runs (paginated)
        $runsPage     = RunsPage::forTask($taskClass, $cursor);
        $completedRuns = $runsPage->records;

        return new self(
            name: $taskClass,
            activeRuns: $activeRuns,
            completedRuns: $completedRuns,
            runsPage: $runsPage,
            code: $code,
            deleted: $deleted,
            csvTask: $csvTask,
            parameterNames: $parameterNames,
        );
    }
}

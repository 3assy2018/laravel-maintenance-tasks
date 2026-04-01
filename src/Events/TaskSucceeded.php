<?php

namespace Melassy\LaravelMaintenanceTasks\Events;

use Carbon\Carbon;

class TaskSucceeded
{
    public function __construct(
        public readonly string $task_name,
        public readonly ?array $arguments,
        public readonly ?array $metadata,
        public readonly ?string $job_id,
        public readonly int $run_id,
        public readonly float $time_running,
        public readonly ?Carbon $started_at,
        public readonly ?Carbon $ended_at,
    ) {}
}

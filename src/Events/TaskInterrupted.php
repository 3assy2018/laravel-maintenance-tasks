<?php

namespace Melassy\LaravelMaintenanceTasks\Events;

class TaskInterrupted
{
    public function __construct(
        public readonly string $task_name,
        public readonly ?array $arguments,
        public readonly ?array $metadata,
        public readonly ?string $job_id,
        public readonly int $run_id,
    ) {}
}

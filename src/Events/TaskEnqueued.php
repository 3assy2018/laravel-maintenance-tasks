<?php

namespace Melassy\LaravelMaintenanceTasks\Events;

class TaskEnqueued
{
    public function __construct(
        public readonly string $task_name,
        public readonly ?array $arguments,
        public readonly ?array $metadata,
    ) {}
}

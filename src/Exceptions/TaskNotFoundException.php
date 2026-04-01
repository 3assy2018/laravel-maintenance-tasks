<?php

namespace Melassy\LaravelMaintenanceTasks\Exceptions;

use RuntimeException;

class TaskNotFoundException extends RuntimeException
{
    public function __construct(string $taskName)
    {
        parent::__construct(
            "Task '{$taskName}' not found. The class does not exist or does not extend Task."
        );
    }
}

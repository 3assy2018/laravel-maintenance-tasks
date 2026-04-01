<?php

namespace Melassy\LaravelMaintenanceTasks\Exceptions;

use RuntimeException;

class StaleObjectException extends RuntimeException
{
    public function __construct(string $message = 'Optimistic locking conflict: record was modified by another process.')
    {
        parent::__construct($message);
    }
}

<?php

namespace Melassy\LaravelMaintenanceTasks\Exceptions;

use RuntimeException;
use Throwable;

class EnqueuingException extends RuntimeException
{
    public function __construct(string $message = 'Failed to enqueue the maintenance task job.', ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}

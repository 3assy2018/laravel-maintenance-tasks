<?php

namespace Melassy\LaravelMaintenanceTasks\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Wrapper exception used when reporting errors as "handled" to the host exception handler.
 * This allows monitoring tools to distinguish between handled and unhandled task errors.
 */
class HandledTaskException extends RuntimeException
{
    public function __construct(
        public readonly Throwable $originalException,
        public readonly array $context = [],
    ) {
        parent::__construct(
            $originalException->getMessage(),
            $originalException->getCode(),
            $originalException
        );
    }
}

<?php

namespace Melassy\LaravelMaintenanceTasks\Support;

use InvalidArgumentException;

class RunStatusValidator
{
    public const STATUSES = [
        'enqueued',
        'running',
        'pausing',
        'paused',
        'cancelling',
        'cancelled',
        'interrupted',
        'succeeded',
        'errored',
    ];

    /**
     * Valid transitions: from => [to, ...]
     */
    private const TRANSITIONS = [
        'enqueued'    => ['running', 'cancelling'],
        'running'     => ['pausing', 'cancelling', 'interrupted', 'succeeded', 'errored'],
        'pausing'     => ['paused', 'cancelling'],
        'paused'      => ['enqueued', 'cancelling'],
        'cancelling'  => ['cancelled'],
        'cancelled'   => [],
        'interrupted' => ['running', 'cancelling'],
        'succeeded'   => [],
        'errored'     => ['enqueued'],
    ];

    public static function isValidTransition(string $from, string $to): bool
    {
        return isset(self::TRANSITIONS[$from]) && in_array($to, self::TRANSITIONS[$from], true);
    }

    public static function assertValidTransition(string $from, string $to): void
    {
        if (! self::isValidTransition($from, $to)) {
            throw new InvalidArgumentException(
                "Invalid status transition from '{$from}' to '{$to}'."
            );
        }
    }

    public static function isValid(string $status): bool
    {
        return in_array($status, self::STATUSES, true);
    }

    public static function activeStatuses(): array
    {
        return ['enqueued', 'running', 'paused', 'pausing', 'cancelling', 'interrupted'];
    }

    public static function completedStatuses(): array
    {
        return ['succeeded', 'errored', 'cancelled'];
    }

    public static function stoppingStatuses(): array
    {
        return ['pausing', 'cancelling'];
    }

    /**
     * Statuses where the run is not actively progressing.
     * Includes `interrupted` (queued for auto-resume but not currently running).
     * Note: `interrupted` also appears in activeStatuses() because it is visible
     * as an "active" run in the UI — it is both active (not terminal) and stopped
     * (not processing items). This is intentional.
     */
    public static function stoppedStatuses(): array
    {
        return ['paused', 'cancelled', 'errored', 'succeeded', 'interrupted'];
    }
}

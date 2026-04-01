<?php

namespace Melassy\LaravelMaintenanceTasks\Concerns;

use Closure;
use Throwable;

trait HasTaskCallbacks
{
    /** @var array<class-string, array<string, list<Closure|string>>> */
    private static array $callbackRegistry = [];

    protected static function afterStart(Closure|string $callback): void
    {
        static::registerCallback('afterStart', $callback);
    }

    protected static function afterPause(Closure|string $callback): void
    {
        static::registerCallback('afterPause', $callback);
    }

    protected static function afterInterrupt(Closure|string $callback): void
    {
        static::registerCallback('afterInterrupt', $callback);
    }

    protected static function afterCancel(Closure|string $callback): void
    {
        static::registerCallback('afterCancel', $callback);
    }

    protected static function afterComplete(Closure|string $callback): void
    {
        static::registerCallback('afterComplete', $callback);
    }

    protected static function afterError(Closure|string $callback): void
    {
        static::registerCallback('afterError', $callback);
    }

    private static function registerCallback(string $event, Closure|string $callback): void
    {
        $class = static::class;
        if (! isset(self::$callbackRegistry[$class])) {
            self::$callbackRegistry[$class] = [];
        }
        if (! isset(self::$callbackRegistry[$class][$event])) {
            self::$callbackRegistry[$class][$event] = [];
        }
        self::$callbackRegistry[$class][$event][] = $callback;
    }

    public static function getCallbacks(string $event): array
    {
        return self::$callbackRegistry[static::class][$event] ?? [];
    }

    /**
     * Invoke all registered callbacks for an event, suppressing exceptions.
     */
    public static function invokeCallbacksFor(string $event, mixed $task): void
    {
        foreach (static::getCallbacks($event) as $callback) {
            try {
                if ($callback instanceof Closure) {
                    $callback($task);
                } elseif (is_string($callback) && class_exists($callback)) {
                    (new $callback)($task);
                }
            } catch (Throwable) {
                // Suppress callback exceptions (T093)
            }
        }
    }
}

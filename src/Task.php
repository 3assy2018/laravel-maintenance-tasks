<?php

namespace Melassy\LaravelMaintenanceTasks;

use Closure;
use Generator;
use ReflectionClass;
use ReflectionProperty;

abstract class Task
{
    // =========================================================================
    // Collection type configuration (property-based)
    // =========================================================================

    protected bool $csvCollection = false;

    protected int $csvBatchSize = 1;

    protected array $csvParserOptions = [];

    protected bool $noCollection = false;

    protected int $collectionBatchSize = 100;

    // =========================================================================
    // Status reload
    // =========================================================================

    protected int|float $statusReloadFrequency = 1;

    // =========================================================================
    // Internal registries (static per class)
    // =========================================================================

    /** @var array<class-string, bool> Tracks which classes have been booted (boot() called once) */
    private static array $booted = [];

    /** @var array<class-string, array<string, array{options: array}>> */
    private static array $reportOnRegistry = [];

    /** @var array<class-string, array<array{exception: class-string, handler: Closure}>> */
    private static array $rescueFromRegistry = [];

    /** @var array<class-string, array<array{condition: Closure, backoff: int|Closure}>> */
    private static array $throttleRegistry = [];

    /** @var array<class-string, array<string, list<Closure|string>>> */
    private static array $callbackRegistry = [];

    // =========================================================================
    // Methods developers MUST override
    // =========================================================================

    public function collection(): mixed
    {
        return null;
    }

    /**
     * Process a single item from the collection.
     * MUST be implemented by all task subclasses.
     *
     * Signature for collection tasks:    process(mixed $item): void
     * Signature for no-collection tasks: process(): void
     * Signature for CSV batch tasks:     process(array $rows): void
     *
     * Not declared abstract to allow flexible per-task signatures.
     * The job engine calls this via: $task->process($item) or $task->process()
     */

    // =========================================================================
    // Methods developers MAY override
    // =========================================================================

    public function count(): ?int
    {
        return null;
    }

    public function enumeratorBuilder(?string $cursor): ?Generator
    {
        return null;
    }

    public function cursorColumns(): ?array
    {
        return null;
    }

    public function rules(): array
    {
        return [];
    }

    // =========================================================================
    // Collection type helpers
    // =========================================================================

    public function isCsvCollection(): bool
    {
        return $this->csvCollection;
    }

    public function isNoCollection(): bool
    {
        return $this->noCollection;
    }

    public function hasCsvContent(): bool
    {
        return $this->csvCollection;
    }

    public function getCsvBatchSize(): int
    {
        return $this->csvBatchSize;
    }

    public function getCsvParserOptions(): array
    {
        return $this->csvParserOptions;
    }

    public function getCollectionBatchSize(): int
    {
        return $this->collectionBatchSize;
    }

    public function getStatusReloadFrequency(): int|float
    {
        return $this->statusReloadFrequency;
    }

    // =========================================================================
    // Boot mechanism — prevents duplicate registrations in long-running workers
    // =========================================================================

    /**
     * Called once per class when the first instance is constructed.
     * Subclasses should register throttle conditions, callbacks, etc. here
     * instead of in __construct() to avoid duplicate registrations.
     */
    protected static function boot(): void {}

    /**
     * Ensure boot() is called exactly once per concrete class per PHP process.
     */
    public static function bootIfNotBooted(): void
    {
        $class = static::class;
        if (! isset(self::$booted[$class])) {
            self::$booted[$class] = true;
            static::boot();
        }
    }

    public function __construct()
    {
        static::bootIfNotBooted();
    }

    // =========================================================================
    // Error handling registration
    // =========================================================================

    /**
     * Report these exception types to the host handler but continue iteration.
     *
     * Note: PHP variadic parameters cannot be followed by named defaults.
     * Pass $options as the first argument if needed, e.g.:
     *   static::reportOn(['report_as_handled' => false], RuntimeException::class)
     *
     * @param  array|string  $optionsOrFirstException  Options array or first exception class
     * @param  string  ...$exceptions  Additional exception class names
     */
    protected static function reportOn(array|string $optionsOrFirstException, string ...$exceptions): void
    {
        $options = [];

        if (is_array($optionsOrFirstException)) {
            $options = $optionsOrFirstException;
        } else {
            array_unshift($exceptions, $optionsOrFirstException);
        }

        $class = static::class;
        if (! isset(self::$reportOnRegistry[$class])) {
            self::$reportOnRegistry[$class] = [];
        }
        foreach ($exceptions as $exception) {
            self::$reportOnRegistry[$class][$exception] = ['options' => $options];
        }
    }

    /**
     * Register a custom handler for an exception type during iteration.
     * The handler receives the exception. It can return to continue iteration or re-throw.
     */
    protected static function rescueFrom(string $exception, Closure $handler): void
    {
        $class = static::class;
        if (! isset(self::$rescueFromRegistry[$class])) {
            self::$rescueFromRegistry[$class] = [];
        }
        self::$rescueFromRegistry[$class][] = [
            'exception' => $exception,
            'handler' => $handler,
        ];
    }

    /** @return array<class-string, array{options: array<string, mixed>}> */
    public static function getReportOnExceptions(): array
    {
        return self::$reportOnRegistry[static::class] ?? [];
    }

    public static function getRescueFromHandlers(): array
    {
        return self::$rescueFromRegistry[static::class] ?? [];
    }

    // =========================================================================
    // Lifecycle callback registration (T091 — implemented here, invoked in Phase 11)
    // =========================================================================

    protected static function afterStart(Closure|string $callback): void
    {
        self::registerCallback('afterStart', $callback);
    }

    protected static function afterPause(Closure|string $callback): void
    {
        self::registerCallback('afterPause', $callback);
    }

    protected static function afterInterrupt(Closure|string $callback): void
    {
        self::registerCallback('afterInterrupt', $callback);
    }

    protected static function afterCancel(Closure|string $callback): void
    {
        self::registerCallback('afterCancel', $callback);
    }

    protected static function afterComplete(Closure|string $callback): void
    {
        self::registerCallback('afterComplete', $callback);
    }

    protected static function afterError(Closure|string $callback): void
    {
        self::registerCallback('afterError', $callback);
    }

    private static function registerCallback(string $event, Closure|string $callback): void
    {
        $class = static::class;
        if (! isset(self::$callbackRegistry[$class])) {
            self::$callbackRegistry[$class] = [];
        }
        self::$callbackRegistry[$class][$event][] = $callback;
    }

    public static function getCallbacks(string $event): array
    {
        return self::$callbackRegistry[static::class][$event] ?? [];
    }

    // =========================================================================
    // Throttling registration
    // =========================================================================

    protected static function throttleOn(Closure $condition, int|Closure $backoff = 30): void
    {
        $class = static::class;
        if (! isset(self::$throttleRegistry[$class])) {
            self::$throttleRegistry[$class] = [];
        }
        self::$throttleRegistry[$class][] = [
            'condition' => $condition,
            'backoff' => $backoff,
        ];
    }

    public static function getThrottleConditions(): array
    {
        return self::$throttleRegistry[static::class] ?? [];
    }

    // =========================================================================
    // Convenience class method (for testing)
    // =========================================================================

    public static function processItem(mixed ...$args): void
    {
        (new static)->process(...$args);
    }

    // =========================================================================
    // Parameter introspection
    // =========================================================================

    /**
     * Return all properties decorated with #[TaskParameter].
     *
     * @return array<string, array{label: ?string, masked: bool, type: ?string, default: mixed, hasDefault: bool}>
     */
    public static function taskParameters(): array
    {
        $reflection = new ReflectionClass(static::class);
        $parameters = [];

        foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            $attributes = $property->getAttributes(TaskParameter::class);
            if (empty($attributes)) {
                continue;
            }

            $attribute = $attributes[0]->newInstance();

            // Handle named, union, and nullable types safely
            $refType = $property->getType();
            $typeName = null;
            if ($refType instanceof \ReflectionNamedType) {
                $typeName = $refType->getName();
            } elseif ($refType instanceof \ReflectionUnionType) {
                // Use first non-null named type for form rendering heuristics
                foreach ($refType->getTypes() as $t) {
                    if ($t instanceof \ReflectionNamedType && $t->getName() !== 'null') {
                        $typeName = $t->getName();
                        break;
                    }
                }
            }

            $parameters[$property->getName()] = [
                'label' => $attribute->label,
                'masked' => $attribute->masked,
                'type' => $typeName,
                'default' => $property->hasDefaultValue() ? $property->getDefaultValue() : null,
                'hasDefault' => $property->hasDefaultValue(),
            ];
        }

        return $parameters;
    }

    /**
     * Return just the names of task parameters.
     *
     * @return list<string>
     */
    public static function taskParameterNames(): array
    {
        return array_keys(static::taskParameters());
    }
}

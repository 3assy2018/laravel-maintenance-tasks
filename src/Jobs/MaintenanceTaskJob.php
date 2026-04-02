<?php

namespace Melassy\LaravelMaintenanceTasks\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Melassy\LaravelMaintenanceTasks\Collections\BatchCsvCollectionBuilder;
use Melassy\LaravelMaintenanceTasks\Collections\CollectionStrategy;
use Melassy\LaravelMaintenanceTasks\Collections\CsvCollectionBuilder;
use Melassy\LaravelMaintenanceTasks\Collections\EloquentCollectionBuilder;
use Melassy\LaravelMaintenanceTasks\Collections\NoCollectionBuilder;
use Melassy\LaravelMaintenanceTasks\Collections\NullCollectionBuilder;
use Melassy\LaravelMaintenanceTasks\Events\TaskCancelled;
use Melassy\LaravelMaintenanceTasks\Events\TaskErrored;
use Melassy\LaravelMaintenanceTasks\Events\TaskInterrupted;
use Melassy\LaravelMaintenanceTasks\Events\TaskPaused;
use Melassy\LaravelMaintenanceTasks\Events\TaskSucceeded;
use Melassy\LaravelMaintenanceTasks\Exceptions\HandledTaskException;
use Melassy\LaravelMaintenanceTasks\LaravelMaintenanceTasks;
use Melassy\LaravelMaintenanceTasks\Models\Run;
use Melassy\LaravelMaintenanceTasks\Support\Ticker;
use Melassy\LaravelMaintenanceTasks\Task;
use Throwable;

class MaintenanceTaskJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /** @var bool Flag set by SIGTERM/SIGINT handler */
    private bool $shouldStop = false;

    private float $jobStartedAt;

    public function __construct(public readonly int $runId) {}

    public function handle(): void
    {
        $run = Run::find($this->runId);

        if ($run === null) {
            // Run was deleted between enqueue and execution — silently drop
            return;
        }

        // If the run is pausing/cancelling (worker died before completing the transition),
        // immediately finalize when the job is retried/re-queued.
        if ($run->status === 'pausing') {
            $run->status = 'paused';
            $run->ended_at = now();
            $run->save();

            return;
        }

        if ($run->status === 'cancelling') {
            $run->status = 'cancelled';
            $run->ended_at = now();
            $run->save();

            return;
        }

        // Only proceed if run is in a state that allows running.
        // Also allow 'running' in case the worker died mid-iteration (job re-queued by Redis).
        if (! in_array($run->status, ['enqueued', 'interrupted', 'running'], true)) {
            // Run is in a terminal or invalid state — drop silently
            return;
        }

        // Transition to running — store baseline tick_count so ETA is accurate after resume
        $run->status = 'running';
        $run->started_at ??= now();
        $metadata = $run->metadata ?? [];
        $metadata['tick_count_at_start'] = $run->tick_count;
        $run->metadata = $metadata;
        $run->save();

        $task = $run->task();

        if ($task === null) {
            $this->failRun($run, new \RuntimeException("Task class '{$run->task_name}' not found."));

            return;
        }

        // Invoke afterStart callbacks (T091)
        $this->invokeCallbacks($task, 'afterStart');

        // Register signal handlers (T027)
        $this->registerSignalHandlers();

        $this->jobStartedAt = microtime(true);

        $ticker = new Ticker(
            $run,
            throttleDuration: LaravelMaintenanceTasks::tickerDelay(),
        );

        try {
            $this->runIteration($run, $task, $ticker);
        } catch (Throwable $e) {
            $ticker->flush();
            $this->failRun($run, $e, $task);
        }
    }

    private function runIteration(Run $run, Task $task, Ticker $ticker): void
    {
        $strategy = $this->resolveStrategy($task, $run);

        // Set tick_total from count() if available
        $total = $task->count() ?? $strategy->count();
        if ($total !== null && $run->tick_total === null) {
            $run->tick_total = $total;
            $run->save();
        }

        $maxRuntime = LaravelMaintenanceTasks::maxJobRuntime();
        $statusReloadFrequency = $task->getStatusReloadFrequency();
        $lastStatusCheck = microtime(true);

        foreach ($strategy->enumerateItems($run->cursor) as [$item, $cursor]) {
            // Check throttle conditions
            if ($this->checkThrottle($task, $run, $cursor, $ticker)) {
                return;
            }

            // Process the item with error handling
            $this->processItem($task, $run, $item, $ticker);

            // Update cursor
            $run->cursor = $cursor;

            // Check for pause/cancel signal from DB (T029)
            $now = microtime(true);
            if (($now - $lastStatusCheck) >= $statusReloadFrequency) {
                // Persist cursor before reloading (so pause/cancel has current position)
                $pendingCursor = $run->cursor;
                $run->refresh();
                $run->cursor = $pendingCursor; // re-apply after reload
                $lastStatusCheck = $now;

                if ($run->status === 'pausing') {
                    // Handle pause (T032)
                    $ticker->flush();
                    $run->status = 'paused';
                    $run->ended_at = now();
                    $run->save();
                    $this->dispatchEvent($run, 'paused');
                    $this->invokeCallbacks($task, 'afterPause');

                    return;
                }

                if ($run->status === 'cancelling') {
                    // Handle cancel (T033)
                    $ticker->flush();
                    $run->status = 'cancelled';
                    $run->ended_at = now();
                    $run->save();
                    $this->dispatchEvent($run, 'cancelled');
                    $this->invokeCallbacks($task, 'afterCancel');

                    return;
                }
            }

            // Check max runtime (T028)
            if ($this->shouldStop || ($now - $this->jobStartedAt) >= $maxRuntime) {
                $ticker->flush();
                // Single save: cursor + status change together to avoid race
                $run->status = 'interrupted';
                $run->save();
                $this->dispatchEvent($run, 'interrupted');
                $this->invokeCallbacks($task, 'afterInterrupt');
                // Dispatch new job to continue
                static::dispatch($this->runId)->onQueue($this->queue);

                return;
            }
        }

        // Iteration complete
        $ticker->flush();
        $run->status = 'succeeded';
        $run->cursor = null;
        $run->ended_at = now();
        // Align tick_total with actual processed count so progress bar shows 100%
        if ($run->tick_total !== null) {
            $run->tick_total = $run->tick_count;
        }
        $run->save();

        $this->dispatchEvent($run, 'succeeded');
        $this->invokeCallbacks($task, 'afterComplete');
    }

    private function processItem(Task $task, Run $run, mixed $item, Ticker $ticker): void
    {
        try {
            // For no-collection tasks, item is null — call with no arguments
            if ($item === null) {
                $task->process();
            } else {
                $task->process($item);
            }
            $ticker->tick();
        } catch (Throwable $e) {
            // Check rescueFrom handlers (T116)
            $handlers = $task::getRescueFromHandlers();
            foreach ($handlers as $handler) {
                if ($e instanceof $handler['exception']) {
                    ($handler['handler'])($e);
                    $ticker->tick();

                    return;
                }
            }

            // Check reportOn (T045)
            $reportOn = $task::getReportOnExceptions();
            foreach ($reportOn as $exClass => $options) {
                if ($e instanceof $exClass) {
                    $this->reportException($e, $run, $item, true);
                    $ticker->tick();

                    return;
                }
            }

            // Unhandled — re-throw to be caught by runIteration's try/catch
            throw $e;
        }
    }

    private function resolveStrategy(Task $task, Run $run): CollectionStrategy
    {
        if ($task->isCsvCollection()) {
            return $this->resolveCsvStrategy($task, $run);
        }

        if ($task->isNoCollection()) {
            return new NoCollectionBuilder;
        }

        // Try custom enumeratorBuilder
        $generator = $task->enumeratorBuilder($run->cursor);
        if ($generator !== null) {
            return new class($generator) implements CollectionStrategy
            {
                public function __construct(private readonly \Generator $gen) {}

                public function enumerateItems(?string $cursor): \Generator
                {
                    yield from $this->gen;
                }

                public function count(): ?int
                {
                    return null;
                }
            };
        }

        // Eloquent collection
        $collection = $task->collection();

        if ($collection instanceof Builder) {
            return new EloquentCollectionBuilder(
                $collection,
                batchSize: $task->getCollectionBatchSize(),
                cursorColumns: $task->cursorColumns(),
            );
        }

        return new NullCollectionBuilder;
    }

    private function resolveCsvStrategy(Task $task, Run $run): CollectionStrategy
    {
        $csvPath = $run->metadata['csv_file_path'] ?? null;

        if ($csvPath === null) {
            return new NullCollectionBuilder;
        }

        $disk = LaravelMaintenanceTasks::storageDisk();
        $stream = Storage::disk($disk)->readStream($csvPath);

        if ($stream === null || $stream === false) {
            return new NullCollectionBuilder;
        }

        $parserOptions = $task->getCsvParserOptions();
        $csvBuilder = new CsvCollectionBuilder($stream, $parserOptions);

        $batchSize = $task->getCsvBatchSize();
        if ($batchSize > 1) {
            return new BatchCsvCollectionBuilder($csvBuilder, $batchSize);
        }

        return $csvBuilder;
    }

    private function checkThrottle(Task $task, Run $run, ?string $cursor, Ticker $ticker): bool
    {
        foreach ($task::getThrottleConditions() as $throttle) {
            if (($throttle['condition'])()) {
                $backoff = $throttle['backoff'] instanceof \Closure
                    ? ($throttle['backoff'])()
                    : $throttle['backoff'];

                $ticker->flush();
                $run->cursor = $cursor;
                $run->status = 'interrupted';
                $run->save();

                $this->dispatchEvent($run, 'interrupted');
                $this->invokeCallbacks($task, 'afterInterrupt');
                static::dispatch($this->runId)
                    ->onQueue($this->queue)
                    ->delay(now()->addSeconds($backoff));

                return true;
            }
        }

        return false;
    }

    private function failRun(Run $run, Throwable $e, ?Task $task = null): void
    {
        // Truncate to column limit (255 chars per T043)
        $errorClass = mb_substr(get_class($e), 0, 255);
        $errorMessage = mb_substr($e->getMessage(), 0, 255);

        // Clean backtrace
        $backtrace = $this->cleanBacktrace($e);

        $run->status = 'errored';
        $run->error_class = $errorClass;
        $run->error_message = $errorMessage;
        $run->backtrace = $backtrace;
        $run->started_at ??= now();
        $run->ended_at = now();
        $run->save();

        // Report to host exception handler (T046)
        $this->reportException($e, $run, null, LaravelMaintenanceTasks::reportErrorsAsHandled());

        $this->dispatchEvent($run, 'errored');

        if ($task !== null) {
            $this->invokeCallbacks($task, 'afterError');
        }
    }

    private function cleanBacktrace(Throwable $e): array
    {
        $cleaner = LaravelMaintenanceTasks::backtraceCleaner();
        $trace = array_map(
            fn ($frame) => ($frame['file'] ?? '?').':'.($frame['line'] ?? '?').' '.($frame['class'] ?? '').($frame['type'] ?? '').($frame['function'] ?? ''),
            $e->getTrace()
        );

        if ($cleaner === null) {
            return $trace;
        }

        if ($cleaner instanceof \Closure) {
            return $cleaner($trace);
        }

        if (is_string($cleaner) && class_exists($cleaner)) {
            return (new $cleaner)->clean($trace);
        }

        return $trace;
    }

    private function reportException(Throwable $e, Run $run, mixed $item, bool $asHandled): void
    {
        $context = [
            'task_name' => $run->task_name,
            'run_id' => $run->id,
            'started_at' => $run->started_at,
            'ended_at' => $run->ended_at,
            'tick_count' => $run->tick_count,
            'errored_element' => $item,
        ];

        try {
            /** @var ExceptionHandler $handler */
            $handler = app(ExceptionHandler::class);

            if (method_exists($handler, 'report')) {
                if ($asHandled) {
                    // Report as already handled — won't trigger unhandled-exception alerts
                    // in tools like Sentry (uses withoutContext for some integrations)
                    $handler->report(
                        new HandledTaskException($e, $context)
                    );
                } else {
                    $handler->report($e);
                }
            }
        } catch (Throwable) {
            // Never let error reporting crash the job
        }
    }

    // =========================================================================
    // Signal handling (T027)
    // =========================================================================

    private function registerSignalHandlers(): void
    {
        if (! extension_loaded('pcntl')) {
            return;
        }

        pcntl_async_signals(true);

        $handler = function () {
            $this->shouldStop = true;
        };

        pcntl_signal(SIGTERM, $handler);
        pcntl_signal(SIGINT, $handler);
    }

    // =========================================================================
    // Callback invocation
    // =========================================================================

    private function invokeCallbacks(Task $task, string $event): void
    {
        foreach ($task::getCallbacks($event) as $callback) {
            try {
                if ($callback instanceof \Closure) {
                    $callback($task);
                } elseif (is_string($callback) && class_exists($callback)) {
                    (new $callback)($task);
                }
            } catch (Throwable) {
                // Suppress callback exceptions per T093
            }
        }
    }

    // =========================================================================
    // Event dispatching
    // =========================================================================

    private function dispatchEvent(Run $run, string $event): void
    {
        $eventObj = match ($event) {
            'succeeded' => new TaskSucceeded(
                task_name: $run->task_name,
                arguments: $run->arguments,
                metadata: $run->metadata,
                job_id: $run->job_id,
                run_id: $run->id,
                time_running: $run->time_running,
                started_at: $run->started_at,
                ended_at: $run->ended_at,
            ),
            'paused' => new TaskPaused(
                task_name: $run->task_name,
                arguments: $run->arguments,
                metadata: $run->metadata,
                job_id: $run->job_id,
                run_id: $run->id,
                time_running: $run->time_running,
                started_at: $run->started_at,
            ),
            'cancelled' => new TaskCancelled(
                task_name: $run->task_name,
                arguments: $run->arguments,
                metadata: $run->metadata,
                job_id: $run->job_id,
                run_id: $run->id,
                time_running: $run->time_running,
                started_at: $run->started_at,
                ended_at: $run->ended_at,
            ),
            'interrupted' => new TaskInterrupted(
                task_name: $run->task_name,
                arguments: $run->arguments,
                metadata: $run->metadata,
                job_id: $run->job_id,
                run_id: $run->id,
            ),
            'errored' => new TaskErrored(
                task_name: $run->task_name,
                arguments: $run->arguments,
                metadata: $run->metadata,
                job_id: $run->job_id,
                run_id: $run->id,
                error: [
                    'class' => $run->error_class ?? '',
                    'message' => $run->error_message ?? '',
                    'backtrace' => $run->backtrace ?? [],
                ],
            ),
            default => null,
        };

        if ($eventObj !== null) {
            event($eventObj);
        }
    }
}

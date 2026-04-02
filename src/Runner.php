<?php

namespace Melassy\LaravelMaintenanceTasks;

use Closure;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Melassy\LaravelMaintenanceTasks\Events\TaskEnqueued;
use Melassy\LaravelMaintenanceTasks\Exceptions\EnqueuingException;
use Melassy\LaravelMaintenanceTasks\Exceptions\TaskNotFoundException;
use Melassy\LaravelMaintenanceTasks\Models\Run;
use Throwable;

class Runner
{
    /**
     * Create and enqueue a new maintenance task run.
     *
     * @param string $name FQCN of the task class
     * @param array|null $csvFile ['io' => resource|string, 'filename' => string]
     * @param array $arguments Task parameter values keyed by property name
     * @param array|null $metadata Arbitrary JSON-serializable data
     * @param Closure|null $beforeEnqueue Called with Run before dispatching the job
     *
     * @throws TaskNotFoundException
     * @throws ValidationException
     * @throws EnqueuingException
     * @throws BindingResolutionException
     */
    public static function run(
        string $name,
        ?array $csvFile = null,
        array $arguments = [],
        ?array $metadata = null,
        ?Closure $beforeEnqueue = null,
    ): Run {
        // 1. Validate task class
        if (! class_exists($name) || ! is_subclass_of($name, Task::class)) {
            throw new TaskNotFoundException($name);
        }

        // 2. Validate argument keys match #[TaskParameter] attribute names
        $validParameterNames = $name::taskParameterNames();
        $unknownKeys = array_diff(array_keys($arguments), $validParameterNames);
        if (! empty($unknownKeys)) {
            throw ValidationException::withMessages([
                'arguments' => 'Unknown task parameters: '.implode(', ', $unknownKeys),
            ]);
        }

        // 3. Validate argument values against task's rules()
        $taskInstance = app()->make($name);
        $rules = $taskInstance->rules();

        if (! empty($rules)) {
            $validator = Validator::make($arguments, $rules);
            if ($validator->fails()) {
                throw new ValidationException($validator);
            }
        }

        // 3b. Validate CSV file presence (T117)
        if ($taskInstance->isCsvCollection() && $csvFile === null) {
            throw ValidationException::withMessages([
                'csv_file' => 'A CSV file is required for this task.',
            ]);
        }

        if (! $taskInstance->isCsvCollection() && $csvFile !== null) {
            throw ValidationException::withMessages([
                'csv_file' => 'This task does not accept a CSV file.',
            ]);
        }

        // 4. Create Run record
        $run = new Run([
            'task_name' => $name,
            'status' => 'enqueued',
            'arguments' => ! empty($arguments) ? $arguments : null,
            'metadata' => $metadata,
        ]);

        // 5. Configure JSON cursor if enabled
        if (LaravelMaintenanceTasks::serializeCursorsAsJson()) {
            $run->configureJsonCursor();
        }

        // 6. Store CSV file if provided
        if ($csvFile !== null) {
            self::storeCsvFile($run, $csvFile, $name);
        }

        $run->save();

        // 7. Resolve job class and set job UUID before enqueue
        $jobClass = LaravelMaintenanceTasks::jobClass();
        $job = new $jobClass($run->id);

        // Generate and store job UUID before dispatch
        if (method_exists($job, 'getJobId')) {
            $run->job_id = $job->getJobId();
        } else {
            $run->job_id = (string) Str::uuid();
        }

        // 8. Call beforeEnqueue if provided
        if ($beforeEnqueue !== null) {
            $beforeEnqueue($run);
        }

        $run->save();

        // 9. Dispatch job
        try {
            dispatch($job);
        } catch (Throwable $e) {
            throw new EnqueuingException(
                "Failed to enqueue job for task '{$name}': ".$e->getMessage(),
                $e
            );
        }

        // 10. Dispatch TaskEnqueued event (T092)
        event(new TaskEnqueued(
            task_name: $run->task_name,
            arguments: $run->arguments,
            metadata: $run->metadata,
        ));

        return $run;
    }

    /**
     * Resume a paused or errored run.
     *
     * @throws \InvalidArgumentException
     * @throws EnqueuingException
     */
    public static function resume(Run $run): Run
    {
        if (! in_array($run->status, ['paused', 'errored'], true)) {
            throw new \InvalidArgumentException(
                "Cannot resume run #{$run->id} with status '{$run->status}'. Must be paused or errored."
            );
        }

        $run->status = 'enqueued';
        $run->save();

        $jobClass = LaravelMaintenanceTasks::jobClass();

        try {
            dispatch(new $jobClass($run->id));
        } catch (Throwable $e) {
            // Rollback status
            $run->status = 'paused'; // best effort
            try {
                $run->save();
            } catch (Throwable) {
            }

            throw new EnqueuingException(
                "Failed to re-enqueue job for run #{$run->id}: ".$e->getMessage(),
                $e
            );
        }

        return $run;
    }

    private static function storeCsvFile(Run $run, array $csvFile, string $taskName): void
    {
        $io = $csvFile['io'] ?? null;
        $filename = $csvFile['filename'] ?? null;

        if ($io === null) {
            return;
        }

        // Generate storage filename: {ISO8601_timestamp}_{task_name_snake_case}.csv
        $timestamp = now()->toIso8601String();
        $snakeTask = Str::snake(class_basename($taskName));
        $storageName = "{$timestamp}_{$snakeTask}.csv";

        $disk = LaravelMaintenanceTasks::storageDisk();

        if (is_resource($io)) {
            // Stream resource
            Storage::disk($disk)->put($storageName, $io);
        } elseif (is_string($io)) {
            // File path or string content
            if (is_file($io)) {
                Storage::disk($disk)->put($storageName, fopen($io, 'r'));
            } else {
                Storage::disk($disk)->put($storageName, $io);
            }
        }

        // Store path in run metadata
        $meta = $run->metadata ?? [];
        $meta['csv_file_path'] = $storageName;
        $run->metadata = $meta;
    }
}

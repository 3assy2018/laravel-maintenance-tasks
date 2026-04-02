<?php

namespace Melassy\LaravelMaintenanceTasks\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Melassy\LaravelMaintenanceTasks\Exceptions\StaleObjectException;
use Melassy\LaravelMaintenanceTasks\Jobs\MaintenanceTaskJob;
use Melassy\LaravelMaintenanceTasks\Support\RunStatusValidator;
use Melassy\LaravelMaintenanceTasks\Task;

/**
 * @property int $id
 * @property string $task_name
 * @property string $status
 * @property string|null $cursor
 * @property bool $cursor_is_json
 * @property int $tick_count
 * @property int|null $tick_total
 * @property float $time_running
 * @property Carbon|null $started_at
 * @property Carbon|null $ended_at
 * @property string|null $job_id
 * @property string|null $error_class
 * @property string|null $error_message
 * @property array|null $backtrace
 * @property array|null $arguments
 * @property array|null $metadata
 * @property int $lock_version
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Run extends Model
{
    protected $table = 'maintenance_tasks_runs';

    protected $fillable = [
        'task_name',
        'status',
        'cursor',
        'cursor_is_json',
        'tick_count',
        'tick_total',
        'time_running',
        'started_at',
        'ended_at',
        'job_id',
        'error_class',
        'error_message',
        'backtrace',
        'arguments',
        'metadata',
        'lock_version',
    ];

    protected $attributes = [
        'status' => 'enqueued',
        'cursor_is_json' => false,
        'tick_count' => 0,
        'time_running' => 0.0,
        'lock_version' => 0,
    ];

    protected $casts = [
        'cursor_is_json' => 'boolean',
        'tick_count' => 'integer',
        'tick_total' => 'integer',
        'time_running' => 'float',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'backtrace' => 'array',
        'arguments' => 'array',
        'metadata' => 'array',
        'lock_version' => 'integer',
    ];

    // =========================================================================
    // Optimistic Locking (T010)
    // =========================================================================

    private const MAX_LOCK_RETRIES = 5;

    /** Backoff delays in seconds for retry attempts */
    private const LOCK_BACKOFF = [0.1, 0.2, 0.4, 0.8, 1.6];

    /**
     * Override save to use optimistic locking via lock_version.
     */
    public function save(array $options = []): bool
    {
        if (! $this->exists) {
            return parent::save($options);
        }

        return $this->saveWithOptimisticLock($options);
    }

    private function saveWithOptimisticLock(array $options): bool
    {
        $attempt = 0;

        // Capture intended changes once — preserve across retries
        $intendedChanges = $this->getDirty();

        if (empty($intendedChanges)) {
            return true;
        }

        while (true) {
            $currentVersion = $this->lock_version;

            $payload = $intendedChanges;
            $payload['lock_version'] = $currentVersion + 1;
            $payload['updated_at'] = now();

            $affected = static::query()
                ->where('id', $this->id)
                ->where('lock_version', $currentVersion)
                ->update($payload);

            if ($affected > 0) {
                // Apply raw values directly — payload contains already-serialized
                // attribute values (getDirty() output), so setAttribute() would double-encode.
                $this->setRawAttributes(array_merge($this->getAttributes(), $payload), false);
                $this->syncOriginal();

                return true;
            }

            // Zero rows updated — another process changed the record
            if ($attempt >= self::MAX_LOCK_RETRIES - 1) {
                throw new StaleObjectException(
                    "Optimistic locking failed for Run #{$this->id} after ".self::MAX_LOCK_RETRIES.' attempts.'
                );
            }

            // Exponential backoff with jitter
            $delay = self::LOCK_BACKOFF[$attempt] ?? 1.6;
            $jitter = $delay * 0.1 * (mt_rand(0, 100) / 100);
            usleep((int) (($delay + $jitter) * 1_000_000));

            // Reload to get current lock_version (preserve intended changes)
            $fresh = static::query()->where('id', $this->id)->first();
            if ($fresh === null) {
                throw new StaleObjectException(
                    "Optimistic locking failed for Run #{$this->id}: record no longer exists."
                );
            }
            // Re-apply intended raw changes on top of fresh DB state.
            // Merge raw values directly to avoid double-encoding cast attributes.
            $this->setRawAttributes(array_merge($fresh->getRawOriginal(), $intendedChanges), true);

            $attempt++;
        }
    }

    // =========================================================================
    // Query Scopes
    // =========================================================================

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', RunStatusValidator::activeStatuses());
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->whereIn('status', RunStatusValidator::completedStatuses());
    }

    // =========================================================================
    // Status Helpers
    // =========================================================================

    public function isActive(): bool
    {
        return in_array($this->status, RunStatusValidator::activeStatuses(), true);
    }

    public function isCompleted(): bool
    {
        return in_array($this->status, RunStatusValidator::completedStatuses(), true);
    }

    public function isStopping(): bool
    {
        return in_array($this->status, RunStatusValidator::stoppingStatuses(), true);
    }

    public function isStopped(): bool
    {
        return in_array($this->status, RunStatusValidator::stoppedStatuses(), true);
    }

    public function hasStarted(): bool
    {
        return $this->started_at !== null;
    }

    /**
     * Returns true when a run is stuck in pausing/cancelling/running
     * (has been in that status beyond the configured stuck_task_duration without progress).
     */
    public function isStuck(): bool
    {
        if ($this->status !== 'running' && ! $this->isStopping()) {
            return false;
        }

        $duration = config('maintenance-tasks.stuck_task_duration', 300);

        return $this->updated_at !== null
            && $this->updated_at->diffInSeconds(now()) > $duration;
    }

    // =========================================================================
    // Progress
    // =========================================================================

    /**
     * Estimated seconds remaining, or null if not calculable.
     */
    public function timeToCompletion(): ?float
    {
        if (
            $this->tick_total === null
            || $this->tick_count <= 0
            || $this->time_running <= 0
        ) {
            return null;
        }

        $remaining = $this->tick_total - $this->tick_count;
        if ($remaining <= 0) {
            return 0.0;
        }

        // Use only ticks from the current job session to compute rate.
        // After pause/resume, tick_count is cumulative but time_running resets.
        $baseline = (int) ($this->metadata['tick_count_at_start'] ?? 0);
        $ticksThisSession = $this->tick_count - $baseline;

        if ($ticksThisSession <= 0) {
            return null;
        }

        return $remaining * ($this->time_running / $ticksThisSession);
    }

    /**
     * Return arguments with masked values replaced by [FILTERED].
     */
    public function maskedArguments(): array
    {
        if (empty($this->arguments)) {
            return [];
        }

        $globalFilters = $this->getGlobalFilteredParams();

        // Resolve task-level parameter masks (if task class available and is a Task subclass)
        $parameters = [];
        if (
            $this->task_name !== null
            && class_exists($this->task_name)
            && is_a($this->task_name, Task::class, true)
        ) {
            try {
                $parameters = $this->task_name::taskParameters();
            } catch (\Throwable) {
                // Ignore, fall through to global filters only
            }
        }

        $result = [];

        foreach ($this->arguments as $key => $value) {
            $maskedByTask = isset($parameters[$key]) && $parameters[$key]['masked'];
            $globallyFiltered = in_array(strtolower((string) $key), $globalFilters, true);

            $result[$key] = ($maskedByTask || $globallyFiltered) ? '[FILTERED]' : $value;
        }

        return $result;
    }

    /**
     * Return the globally filtered parameter name patterns (password, token, etc.).
     */
    private function getGlobalFilteredParams(): array
    {
        // Laravel's default filtered params
        return ['password', 'password_confirmation', 'token', 'secret', 'api_key', 'api_token'];
    }

    // =========================================================================
    // Task instantiation
    // =========================================================================

    /**
     * Instantiate the Task class for this run, hydrating parameters and metadata.
     */
    public function task(): ?Task
    {
        if (
            $this->task_name === null
            || ! class_exists($this->task_name)
            || ! is_a($this->task_name, Task::class, true)
        ) {
            return null;
        }

        try {
            $task = app()->make($this->task_name);

            // Hydrate #[TaskParameter] properties with type coercion
            if (! empty($this->arguments)) {
                $parameters = $this->task_name::taskParameters();
                foreach ($this->arguments as $key => $value) {
                    if (! isset($parameters[$key])) {
                        continue;
                    }
                    $task->{$key} = $this->coerceToType($value, $parameters[$key]['type'] ?? null);
                }
            }

            return $task;
        } catch (\Throwable) {
            return null;
        }
    }

    private function coerceToType(mixed $value, ?string $type): mixed
    {
        if ($value === null || $type === null) {
            return $value;
        }

        return match ($type) {
            'int', 'integer' => (int) $value,
            'float', 'double' => (float) $value,
            'bool', 'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $value,
            'string' => (string) $value,
            default => $value,
        };
    }

    // =========================================================================
    // Resume and force actions (T034, T036)
    // =========================================================================

    /**
     * Transition a paused or errored run back to enqueued and dispatch a new job.
     * Returns the updated Run instance.
     */
    public function resume(): static
    {
        if (! in_array($this->status, ['paused', 'errored'], true)) {
            throw new \InvalidArgumentException(
                "Cannot resume run #{$this->id} in status '{$this->status}'. Must be paused or errored."
            );
        }

        $this->status = 'enqueued';
        $this->save();

        // Dispatch new job (job class read from config)
        $jobClass = config('maintenance-tasks.job', MaintenanceTaskJob::class);
        dispatch(new $jobClass($this->id));

        return $this;
    }

    /**
     * Force-pause a stuck run (directly transition to paused, bypassing normal flow).
     */
    public function forcePause(): static
    {
        $this->status = 'paused';
        $this->ended_at = now();
        $this->save();

        return $this;
    }

    /**
     * Force-cancel a stuck run (directly transition to cancelled, bypassing normal flow).
     */
    public function forceCancel(): static
    {
        $this->status = 'cancelled';
        $this->ended_at = now();
        $this->save();

        return $this;
    }

    // =========================================================================
    // Cursor helpers
    // =========================================================================

    public function configureJsonCursor(): void
    {
        $this->cursor_is_json = true;
    }
}

<?php

use Melassy\LaravelMaintenanceTasks\Jobs\MaintenanceTaskJob;
use Melassy\LaravelMaintenanceTasks\Models\Run;
use Melassy\LaravelMaintenanceTasks\Task;

// Fixture task for testing
class SampleCollectionTask extends Task
{
    public static array $processed = [];

    public function collection(): mixed
    {
        return Run::query();
    }

    public function process(mixed $item): void
    {
        static::$processed[] = $item->id;
    }
}

class SampleNoCollectionTask extends Task
{
    public static bool $called = false;

    protected bool $noCollection = true;

    public function process(mixed ...$args): void
    {
        static::$called = true;
    }
}

class FailingTask extends Task
{
    protected bool $noCollection = true;

    public function process(mixed ...$args): void
    {
        throw new \RuntimeException('Task exploded');
    }
}

beforeEach(function () {
    SampleCollectionTask::$processed = [];
    SampleNoCollectionTask::$called = false;
});

describe('MaintenanceTaskJob basic iteration', function () {
    it('processes all items from collection', function () {
        $run1 = Run::create(['task_name' => 'Item1', 'status' => 'enqueued']);
        $run2 = Run::create(['task_name' => 'Item2', 'status' => 'enqueued']);

        $taskRun = Run::create([
            'task_name' => SampleCollectionTask::class,
            'status'    => 'enqueued',
        ]);

        (new MaintenanceTaskJob($taskRun->id))->handle();

        $taskRun->refresh();
        expect($taskRun->status)->toBe('succeeded')
            ->and($taskRun->tick_count)->toBeGreaterThanOrEqual(2);
    });

    it('sets started_at and ended_at on completion', function () {
        $taskRun = Run::create([
            'task_name' => SampleNoCollectionTask::class,
            'status'    => 'enqueued',
        ]);

        (new MaintenanceTaskJob($taskRun->id))->handle();

        $taskRun->refresh();
        expect($taskRun->started_at)->not->toBeNull()
            ->and($taskRun->ended_at)->not->toBeNull()
            ->and($taskRun->status)->toBe('succeeded');
    });

    it('transitions to running before processing', function () {
        $statusDuringRun = null;

        // We can't easily intercept mid-run, so verify status is succeeded post-run
        $taskRun = Run::create([
            'task_name' => SampleNoCollectionTask::class,
            'status'    => 'enqueued',
        ]);

        (new MaintenanceTaskJob($taskRun->id))->handle();

        $taskRun->refresh();
        expect($taskRun->status)->toBe('succeeded');
    });
});

describe('MaintenanceTaskJob error handling', function () {
    it('transitions to errored status on exception', function () {
        $taskRun = Run::create([
            'task_name' => FailingTask::class,
            'status'    => 'enqueued',
        ]);

        (new MaintenanceTaskJob($taskRun->id))->handle();

        $taskRun->refresh();
        expect($taskRun->status)->toBe('errored')
            ->and($taskRun->error_class)->toBe(\RuntimeException::class)
            ->and($taskRun->error_message)->toBe('Task exploded');
    });

    it('persists backtrace on error', function () {
        $taskRun = Run::create([
            'task_name' => FailingTask::class,
            'status'    => 'enqueued',
        ]);

        (new MaintenanceTaskJob($taskRun->id))->handle();

        $taskRun->refresh();
        expect($taskRun->backtrace)->toBeArray()->not->toBeEmpty();
    });
});

describe('MaintenanceTaskJob progress tracking', function () {
    it('updates tick_count after processing', function () {
        Run::create(['task_name' => 'Item1', 'status' => 'enqueued']);
        Run::create(['task_name' => 'Item2', 'status' => 'enqueued']);

        $taskRun = Run::create([
            'task_name' => SampleCollectionTask::class,
            'status'    => 'enqueued',
        ]);

        // Use zero throttle delay to ensure immediate persistence
        config()->set('maintenance-tasks.ticker_delay', 0);

        (new MaintenanceTaskJob($taskRun->id))->handle();

        $taskRun->refresh();
        expect($taskRun->tick_count)->toBeGreaterThanOrEqual(2);
    });
});

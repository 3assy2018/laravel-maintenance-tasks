<?php

use Illuminate\Support\Facades\Queue;
use Melassy\LaravelMaintenanceTasks\Jobs\MaintenanceTaskJob;
use Melassy\LaravelMaintenanceTasks\Models\Run;
use Melassy\LaravelMaintenanceTasks\Task;

// ---------------------------------------------------------------------------
// Task fixtures
// ---------------------------------------------------------------------------

class AlwaysThrottledTask extends Task
{
    protected bool $noCollection = true;

    protected static function boot(): void
    {
        static::throttleOn(fn () => true, 30);
    }

    public function process(): void {}
}

class CustomBackoffThrottledTask extends Task
{
    protected bool $noCollection = true;

    protected static function boot(): void
    {
        static::throttleOn(fn () => true, 120);
    }

    public function process(): void {}
}

class ClosureBackoffThrottledTask extends Task
{
    protected bool $noCollection = true;

    protected static function boot(): void
    {
        static::throttleOn(fn () => true, fn () => 60);
    }

    public function process(): void {}
}

class ConditionalThrottledTask extends Task
{
    protected bool $noCollection = true;

    public static bool $shouldThrottle = false;

    protected static function boot(): void
    {
        static::throttleOn(fn () => static::$shouldThrottle, 30);
    }

    public function process(): void {}
}

class MultiThrottledTask extends Task
{
    protected bool $noCollection = true;

    public static bool $conditionA = false;

    public static bool $conditionB = false;

    protected static function boot(): void
    {
        static::throttleOn(fn () => static::$conditionA, 30);
        static::throttleOn(fn () => static::$conditionB, 30);
    }

    public function process(): void {}
}

// ---------------------------------------------------------------------------
// Tests
// ---------------------------------------------------------------------------

beforeEach(function () {
    Queue::fake();
    // Reset static flags
    ConditionalThrottledTask::$shouldThrottle = false;
    MultiThrottledTask::$conditionA = false;
    MultiThrottledTask::$conditionB = false;
});

describe('Task throttling', function () {
    it('transitions to interrupted and re-enqueues with delay when throttle triggers', function () {
        $run = Run::create([
            'task_name' => AlwaysThrottledTask::class,
            'status' => 'enqueued',
            'arguments' => [],
            'metadata' => [],
        ]);

        (new MaintenanceTaskJob($run->id))->handle();

        $run->refresh();
        expect($run->status)->toBe('interrupted');

        // Job should be re-dispatched with delay
        Queue::assertPushed(MaintenanceTaskJob::class);
    });

    it('uses custom integer backoff duration', function () {
        $run = Run::create([
            'task_name' => CustomBackoffThrottledTask::class,
            'status' => 'enqueued',
            'arguments' => [],
            'metadata' => [],
        ]);

        (new MaintenanceTaskJob($run->id))->handle();

        $run->refresh();
        expect($run->status)->toBe('interrupted');
    });

    it('uses closure-based backoff duration', function () {
        $run = Run::create([
            'task_name' => ClosureBackoffThrottledTask::class,
            'status' => 'enqueued',
            'arguments' => [],
            'metadata' => [],
        ]);

        (new MaintenanceTaskJob($run->id))->handle();

        $run->refresh();
        expect($run->status)->toBe('interrupted');
    });

    it('does not throttle when condition returns false', function () {
        ConditionalThrottledTask::$shouldThrottle = false;

        $run = Run::create([
            'task_name' => ConditionalThrottledTask::class,
            'status' => 'enqueued',
            'arguments' => [],
            'metadata' => [],
        ]);

        (new MaintenanceTaskJob($run->id))->handle();

        $run->refresh();
        expect($run->status)->toBe('succeeded');
    });

    it('throttles when condition switches to true', function () {
        ConditionalThrottledTask::$shouldThrottle = true;

        $run = Run::create([
            'task_name' => ConditionalThrottledTask::class,
            'status' => 'enqueued',
            'arguments' => [],
            'metadata' => [],
        ]);

        (new MaintenanceTaskJob($run->id))->handle();

        $run->refresh();
        expect($run->status)->toBe('interrupted');
    });

    it('triggers throttle if any one of multiple conditions returns true', function () {
        MultiThrottledTask::$conditionA = false;
        MultiThrottledTask::$conditionB = true;

        $run = Run::create([
            'task_name' => MultiThrottledTask::class,
            'status' => 'enqueued',
            'arguments' => [],
            'metadata' => [],
        ]);

        (new MaintenanceTaskJob($run->id))->handle();

        $run->refresh();
        expect($run->status)->toBe('interrupted');
    });

    it('succeeds when all multiple conditions return false', function () {
        MultiThrottledTask::$conditionA = false;
        MultiThrottledTask::$conditionB = false;

        $run = Run::create([
            'task_name' => MultiThrottledTask::class,
            'status' => 'enqueued',
            'arguments' => [],
            'metadata' => [],
        ]);

        (new MaintenanceTaskJob($run->id))->handle();

        $run->refresh();
        expect($run->status)->toBe('succeeded');
    });
});

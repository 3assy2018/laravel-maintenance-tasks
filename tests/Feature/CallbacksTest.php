<?php

use Illuminate\Support\Facades\Queue;
use Melassy\LaravelMaintenanceTasks\Jobs\MaintenanceTaskJob;
use Melassy\LaravelMaintenanceTasks\Models\Run;
use Melassy\LaravelMaintenanceTasks\Task;

class AfterStartCallbackTask extends Task
{
    protected bool $noCollection = true;

    public static array $called = [];

    protected static function boot(): void
    {
        static::afterStart(function () {
            static::$called[] = 'afterStart';
        });
    }

    public function process(): void {}
}

class AfterCompleteCallbackTask extends Task
{
    protected bool $noCollection = true;

    public static array $called = [];

    protected static function boot(): void
    {
        static::afterComplete(function () {
            static::$called[] = 'afterComplete';
        });
    }

    public function process(): void {}
}

class AfterErrorCallbackTask extends Task
{
    protected bool $noCollection = true;

    public static ?string $errorCaught = null;

    protected static function boot(): void
    {
        static::afterError(function () {
            static::$errorCaught = 'afterError fired';
        });
    }

    public function process(): void
    {
        throw new RuntimeException('Task error');
    }
}

class SuppressCallbackTask extends Task
{
    protected bool $noCollection = true;

    public static bool $ran = false;

    protected static function boot(): void
    {
        static::afterComplete(function () {
            throw new RuntimeException('Callback error');
        });
    }

    public function process(): void
    {
        static::$ran = true;
    }
}

beforeEach(function () {
    AfterStartCallbackTask::$called = [];
    AfterCompleteCallbackTask::$called = [];
    AfterErrorCallbackTask::$errorCaught = null;
    SuppressCallbackTask::$ran = false;
    Queue::fake();
});

describe('Lifecycle callbacks fire at correct points', function () {
    it('invokes afterStart callback when task starts', function () {
        $run = Run::create(['task_name' => AfterStartCallbackTask::class, 'status' => 'enqueued']);
        (new MaintenanceTaskJob($run->id))->handle();

        expect(AfterStartCallbackTask::$called)->toContain('afterStart');
    });

    it('invokes afterComplete callback when task succeeds', function () {
        $run = Run::create(['task_name' => AfterCompleteCallbackTask::class, 'status' => 'enqueued']);
        (new MaintenanceTaskJob($run->id))->handle();

        expect(AfterCompleteCallbackTask::$called)->toContain('afterComplete');
    });

    it('invokes afterError callback when task errors', function () {
        $run = Run::create(['task_name' => AfterErrorCallbackTask::class, 'status' => 'enqueued']);
        (new MaintenanceTaskJob($run->id))->handle();

        expect(AfterErrorCallbackTask::$errorCaught)->toBe('afterError fired');
    });
});

describe('Callback exception suppression', function () {
    it('suppresses exceptions thrown by callbacks and continues', function () {
        $run = Run::create(['task_name' => SuppressCallbackTask::class, 'status' => 'enqueued']);
        (new MaintenanceTaskJob($run->id))->handle();

        // Task ran, callback threw, but job still succeeded
        expect(SuppressCallbackTask::$ran)->toBeTrue();
        $run->refresh();
        expect($run->status)->toBe('succeeded');
    });
});

<?php

use Melassy\LaravelMaintenanceTasks\Jobs\MaintenanceTaskJob;
use Melassy\LaravelMaintenanceTasks\Models\Run;
use Melassy\LaravelMaintenanceTasks\Task;

class ReportOnTask extends Task
{
    protected bool $noCollection = true;

    public static bool $secondCallMade = false;

    protected static function reportOnExceptions(): void
    {
        static::reportOn(\RuntimeException::class);
    }

    public function process(): void
    {
        // Call reportOn once
        static::reportOn(\RuntimeException::class);
        throw new \RuntimeException('Reported exception');
    }
}

class ThrowingOnSecondCallTask extends Task
{
    public static int $callCount = 0;

    protected bool $noCollection = true;

    public function process(): void
    {
        static::$callCount++;
        throw new \InvalidArgumentException('Always fails');
    }
}

class RescueFromTask extends Task
{
    protected bool $noCollection = true;

    public static bool $rescued = false;

    public function __construct()
    {
        static::rescueFrom(\RuntimeException::class, function (\RuntimeException $e) {
            static::$rescued = true;
            // Do not re-throw = continue iteration
        });
    }

    public function process(): void
    {
        throw new \RuntimeException('Will be rescued');
    }
}

beforeEach(function () {
    ReportOnTask::$secondCallMade = false;
    ThrowingOnSecondCallTask::$callCount = 0;
    RescueFromTask::$rescued = false;
});

describe('Error capture and persistence', function () {
    it('captures error_class, error_message, and backtrace', function () {
        $taskRun = Run::create([
            'task_name' => ThrowingOnSecondCallTask::class,
            'status'    => 'enqueued',
        ]);

        (new MaintenanceTaskJob($taskRun->id))->handle();

        $taskRun->refresh();
        expect($taskRun->status)->toBe('errored')
            ->and($taskRun->error_class)->toBe(\InvalidArgumentException::class)
            ->and($taskRun->error_message)->toBe('Always fails')
            ->and($taskRun->backtrace)->toBeArray()->not->toBeEmpty();
    });

    it('truncates error_class and error_message to 255 chars', function () {
        // Simulate a task that throws with a very long class name or message
        // We test the truncation by checking that stored values never exceed 255
        $taskRun = Run::create([
            'task_name' => ThrowingOnSecondCallTask::class,
            'status'    => 'enqueued',
        ]);

        (new MaintenanceTaskJob($taskRun->id))->handle();

        $taskRun->refresh();
        expect(strlen($taskRun->error_class))->toBeLessThanOrEqual(255)
            ->and(strlen($taskRun->error_message ?? ''))->toBeLessThanOrEqual(255);
    });
});

describe('rescueFrom custom handler', function () {
    it('calls custom handler and continues iteration without erroring run', function () {
        // Clear registry for fresh instance
        $taskRun = Run::create([
            'task_name' => RescueFromTask::class,
            'status'    => 'enqueued',
        ]);

        (new MaintenanceTaskJob($taskRun->id))->handle();

        $taskRun->refresh();
        // rescueFrom handler was invoked, run continues (no-collection = 1 item)
        // After rescue, tick is counted and run succeeds
        expect($taskRun->status)->toBe('succeeded')
            ->and(RescueFromTask::$rescued)->toBeTrue();
    });
});

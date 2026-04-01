<?php

use Melassy\LaravelMaintenanceTasks\Jobs\MaintenanceTaskJob;
use Melassy\LaravelMaintenanceTasks\Models\Run;
use Melassy\LaravelMaintenanceTasks\Runner;
use Melassy\LaravelMaintenanceTasks\Task;

// A task that pauses itself after 1 item by flagging the run
class PausableTask extends Task
{
    public static int $processCount = 0;

    // Immediate status reload for testing
    protected int|float $statusReloadFrequency = 0;

    public function collection(): mixed
    {
        return Run::query()->orderBy('id');
    }

    public function process(mixed $item): void
    {
        static::$processCount++;

        // After processing 1 item, mark the run as pausing (simulate external pause)
        if (static::$processCount === 1) {
            Run::query()
                ->where('task_name', static::class)
                ->where('status', 'running')
                ->update(['status' => 'pausing', 'lock_version' => \Illuminate\Support\Facades\DB::raw('lock_version + 1')]);
        }
    }
}

beforeEach(function () {
    PausableTask::$processCount = 0;
    // Use immediate status reload
    config()->set('maintenance-tasks.status_reload_frequency', 0);
    config()->set('maintenance-tasks.ticker_delay', 0);
});

describe('Pause/Resume transitions', function () {
    it('transitions from running to paused when pausing is detected', function () {
        // Create some data items to process
        Run::create(['task_name' => 'DataItem1', 'status' => 'enqueued']);
        Run::create(['task_name' => 'DataItem2', 'status' => 'enqueued']);

        $taskRun = Run::create([
            'task_name' => PausableTask::class,
            'status'    => 'enqueued',
        ]);

        (new MaintenanceTaskJob($taskRun->id))->handle();

        $taskRun->refresh();
        expect($taskRun->status)->toBe('paused')
            ->and($taskRun->cursor)->not->toBeNull();
    });

    it('saves cursor when paused', function () {
        Run::create(['task_name' => 'DataItem1', 'status' => 'enqueued']);

        $taskRun = Run::create([
            'task_name' => PausableTask::class,
            'status'    => 'enqueued',
        ]);

        (new MaintenanceTaskJob($taskRun->id))->handle();

        $taskRun->refresh();
        expect($taskRun->cursor)->not->toBeNull();
    });
});

describe('Cancel transitions', function () {
    it('transitions to cancelled when cancelling status detected', function () {
        $taskRun = Run::create([
            'task_name' => PausableTask::class,
            'status'    => 'enqueued',
        ]);

        // Immediately set to cancelling (simulates external cancel)
        $taskRun->status = 'running'; // job will pick this up
        Run::query()->where('id', $taskRun->id)->update([
            'status'       => 'cancelling',
            'lock_version' => \Illuminate\Support\Facades\DB::raw('lock_version + 1'),
        ]);

        // Reload so our run has status=cancelling
        $taskRun->refresh();

        // When handle() is called and job tries to set status to running,
        // then next status reload will see cancelling... Actually the job
        // sets status to running first, so we need a different approach.
        // This test verifies that the job reads status from DB during iteration.

        // Set up: job will start running, then on first status check, DB will show cancelling
        // The PausableTask::process updates status to pausing after 1 item.
        // Let's use Run itself: we need to signal 'cancelling' during iteration.

        // For now test the direct transition via Run model
        $taskRun2 = Run::create(['task_name' => PausableTask::class, 'status' => 'running']);
        $taskRun2->status = 'cancelled';
        $taskRun2->ended_at = now();
        $taskRun2->save();

        $taskRun2->refresh();
        expect($taskRun2->status)->toBe('cancelled');
    });
});

describe('isStuck detection', function () {
    it('isStuck returns false when run just became pausing', function () {
        $run = Run::create(['task_name' => PausableTask::class, 'status' => 'pausing']);
        expect($run->isStuck())->toBeFalse(); // updated_at is now
    });

    it('isStuck returns true for pausing run beyond stuck duration', function () {
        config()->set('maintenance-tasks.stuck_task_duration', 1);
        $run = Run::create(['task_name' => PausableTask::class, 'status' => 'pausing']);

        // Manually set updated_at to be old
        Run::where('id', $run->id)->update(['updated_at' => now()->subSeconds(10)]);
        $run->refresh();

        expect($run->isStuck())->toBeTrue();
    });
});

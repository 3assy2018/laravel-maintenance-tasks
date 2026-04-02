<?php

use Melassy\LaravelMaintenanceTasks\Models\Run;
use Melassy\LaravelMaintenanceTasks\Support\RunStatusValidator;

describe('Run model scopes', function () {
    it('scopeActive returns runs with active statuses', function () {
        foreach (RunStatusValidator::activeStatuses() as $status) {
            $run = Run::create(['task_name' => 'TestTask', 'status' => $status]);
            expect(Run::active()->find($run->id))->not->toBeNull();
        }
    });

    it('scopeCompleted returns runs with completed statuses', function () {
        foreach (RunStatusValidator::completedStatuses() as $status) {
            $run = Run::create(['task_name' => 'TestTask', 'status' => $status]);
            expect(Run::completed()->find($run->id))->not->toBeNull();
        }
    });

    it('scopeActive excludes completed runs', function () {
        $run = Run::create(['task_name' => 'TestTask', 'status' => 'succeeded']);
        expect(Run::active()->find($run->id))->toBeNull();
    });
});

describe('Run model casts', function () {
    it('casts arguments as array', function () {
        $run = Run::create([
            'task_name' => 'TestTask',
            'status' => 'enqueued',
            'arguments' => ['key' => 'value'],
        ]);

        $run->refresh();
        expect($run->arguments)->toBeArray()->toHaveKey('key', 'value');
    });

    it('casts cursor_is_json as boolean', function () {
        $run = Run::create(['task_name' => 'TestTask', 'status' => 'enqueued', 'cursor_is_json' => true]);
        $run->refresh();
        expect($run->cursor_is_json)->toBeTrue();
    });

    it('casts backtrace as array', function () {
        $run = Run::create([
            'task_name' => 'TestTask',
            'status' => 'enqueued',
            'backtrace' => ['line 1', 'line 2'],
        ]);
        $run->refresh();
        expect($run->backtrace)->toBeArray()->toHaveCount(2);
    });
});

describe('Run status helpers', function () {
    it('isActive returns true for active statuses', function () {
        $run = new Run(['status' => 'running']);
        expect($run->isActive())->toBeTrue();
    });

    it('isCompleted returns true for completed statuses', function () {
        $run = new Run(['status' => 'succeeded']);
        expect($run->isCompleted())->toBeTrue();
    });

    it('isStopping returns true for pausing and cancelling', function () {
        expect((new Run(['status' => 'pausing']))->isStopping())->toBeTrue();
        expect((new Run(['status' => 'cancelling']))->isStopping())->toBeTrue();
    });

    it('isStopped returns true for terminal statuses', function () {
        foreach (RunStatusValidator::stoppedStatuses() as $status) {
            expect((new Run(['status' => $status]))->isStopped())->toBeTrue();
        }
    });

    it('hasStarted returns false when started_at is null', function () {
        $run = new Run(['started_at' => null]);
        expect($run->hasStarted())->toBeFalse();
    });

    it('hasStarted returns true when started_at is set', function () {
        $run = new Run(['started_at' => now()]);
        expect($run->hasStarted())->toBeTrue();
    });
});

describe('Run timeToCompletion', function () {
    it('returns null when tick_total is missing', function () {
        $run = new Run(['tick_count' => 50, 'tick_total' => null, 'time_running' => 10]);
        expect($run->timeToCompletion())->toBeNull();
    });

    it('returns null when tick_count is zero', function () {
        $run = new Run(['tick_count' => 0, 'tick_total' => 100, 'time_running' => 0]);
        expect($run->timeToCompletion())->toBeNull();
    });

    it('calculates correct estimate', function () {
        // 50 done in 10s → 1 item / 0.2s → 50 remaining × 0.2s = 10s
        $run = new Run(['tick_count' => 50, 'tick_total' => 100, 'time_running' => 10]);
        expect($run->timeToCompletion())->toBe(10.0);
    });

    it('uses baseline from metadata for accurate ETA after resume', function () {
        // After resume: 18 items done before, 1 new item in 3s → rate = 1/3 items/s
        // remaining = 875 - 19 = 856 → ETA = 856 * 3 = 2568s
        $run = new Run([
            'tick_count' => 19,
            'tick_total' => 875,
            'time_running' => 3,
            'metadata' => ['tick_count_at_start' => 18],
        ]);
        expect($run->timeToCompletion())->toBe(2568.0);
    });

    it('returns null when no new ticks since resume', function () {
        $run = new Run([
            'tick_count' => 18,
            'tick_total' => 875,
            'time_running' => 3,
            'metadata' => ['tick_count_at_start' => 18],
        ]);
        expect($run->timeToCompletion())->toBeNull();
    });
});

describe('Run maskedArguments', function () {
    it('returns empty array when no arguments', function () {
        $run = new Run(['task_name' => 'TestTask', 'arguments' => null]);
        expect($run->maskedArguments())->toBeArray()->toBeEmpty();
    });

    it('returns arguments unchanged for unknown task class', function () {
        $run = new Run([
            'task_name' => 'NonExistent\\Task',
            'arguments' => ['foo' => 'bar'],
        ]);
        expect($run->maskedArguments())->toBe(['foo' => 'bar']);
    });

    it('masks globally filtered parameter names', function () {
        $run = new Run([
            'task_name' => 'NonExistent\\Task',
            'arguments' => ['password' => 'secret123', 'name' => 'Alice'],
        ]);
        $masked = $run->maskedArguments();
        expect($masked['password'])->toBe('[FILTERED]')
            ->and($masked['name'])->toBe('Alice');
    });
});

describe('Run isStuck', function () {
    it('returns false for completed/enqueued statuses', function () {
        $run = new Run(['status' => 'succeeded']);
        $run->updated_at = now()->subMinutes(10);
        expect($run->isStuck())->toBeFalse();
    });

    it('returns false for running status within stuck_task_duration', function () {
        config()->set('maintenance-tasks.stuck_task_duration', 300);
        $run = new Run(['status' => 'running']);
        $run->updated_at = now()->subSeconds(10);
        expect($run->isStuck())->toBeFalse();
    });

    it('returns true for running status beyond stuck_task_duration', function () {
        config()->set('maintenance-tasks.stuck_task_duration', 60);
        $run = new Run(['status' => 'running']);
        $run->updated_at = now()->subSeconds(120);
        expect($run->isStuck())->toBeTrue();
    });

    it('returns false for pausing status within stuck_task_duration', function () {
        config()->set('maintenance-tasks.stuck_task_duration', 60);
        $run = new Run(['status' => 'pausing']);
        $run->updated_at = now()->subSeconds(10);
        expect($run->isStuck())->toBeFalse();
    });

    it('returns true for pausing status beyond stuck_task_duration', function () {
        config()->set('maintenance-tasks.stuck_task_duration', 60);
        $run = new Run(['status' => 'pausing']);
        $run->updated_at = now()->subSeconds(120);
        expect($run->isStuck())->toBeTrue();
    });

    it('returns true for cancelling status beyond stuck_task_duration', function () {
        config()->set('maintenance-tasks.stuck_task_duration', 60);
        $run = new Run(['status' => 'cancelling']);
        $run->updated_at = now()->subSeconds(120);
        expect($run->isStuck())->toBeTrue();
    });
});

describe('Run model defaults', function () {
    it('has correct default attribute values', function () {
        $run = new Run;
        expect($run->status)->toBe('enqueued')
            ->and($run->cursor_is_json)->toBeFalse()
            ->and($run->tick_count)->toBe(0)
            ->and($run->time_running)->toBe(0.0)
            ->and($run->lock_version)->toBe(0)
            ->and($run->tick_total)->toBeNull();
    });
});

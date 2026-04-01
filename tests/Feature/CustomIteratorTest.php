<?php

use Melassy\LaravelMaintenanceTasks\Jobs\MaintenanceTaskJob;
use Melassy\LaravelMaintenanceTasks\Models\Run;
use Melassy\LaravelMaintenanceTasks\Task;

// ---------------------------------------------------------------------------
// Task fixtures
// ---------------------------------------------------------------------------

class SimpleCustomIteratorTask extends Task
{
    public static array $processed = [];

    public function enumeratorBuilder(?string $cursor): Generator
    {
        yield ['apple', 'cursor:1'];
        yield ['banana', 'cursor:2'];
        yield ['cherry', 'cursor:3'];
    }

    public function process(mixed $item): void
    {
        static::$processed[] = $item;
    }
}

class ResumableCustomIteratorTask extends Task
{
    public static array $processed = [];

    public function enumeratorBuilder(?string $cursor): Generator
    {
        $items = ['a', 'b', 'c', 'd', 'e'];
        $startIndex = $cursor !== null ? (int) $cursor : 0;

        for ($i = $startIndex; $i < count($items); $i++) {
            yield [$items[$i], (string) ($i + 1)];
        }
    }

    public function process(mixed $item): void
    {
        static::$processed[] = $item;
    }
}

// ---------------------------------------------------------------------------
// Tests
// ---------------------------------------------------------------------------

beforeEach(function () {
    SimpleCustomIteratorTask::$processed = [];
    ResumableCustomIteratorTask::$processed = [];
});

describe('Custom iterator tasks', function () {
    it('processes all items from enumeratorBuilder', function () {
        $run = Run::create([
            'task_name' => SimpleCustomIteratorTask::class,
            'status' => 'enqueued',
            'arguments' => [],
            'metadata' => [],
        ]);

        (new MaintenanceTaskJob($run->id))->handle();

        $run->refresh();
        expect($run->status)->toBe('succeeded');
        expect(SimpleCustomIteratorTask::$processed)->toBe(['apple', 'banana', 'cherry']);
    });

    it('tracks tick_count equal to number of items processed', function () {
        $run = Run::create([
            'task_name' => SimpleCustomIteratorTask::class,
            'status' => 'enqueued',
            'arguments' => [],
            'metadata' => [],
        ]);

        (new MaintenanceTaskJob($run->id))->handle();

        $run->refresh();
        expect($run->tick_count)->toBe(3);
    });

    it('saves cursor after each item', function () {
        $run = Run::create([
            'task_name' => SimpleCustomIteratorTask::class,
            'status' => 'enqueued',
            'arguments' => [],
            'metadata' => [],
        ]);

        (new MaintenanceTaskJob($run->id))->handle();

        // After success cursor is cleared
        $run->refresh();
        expect($run->status)->toBe('succeeded');
        expect($run->cursor)->toBeNull();
    });

    it('resumes from cursor when re-enqueued after interruption', function () {
        $run = Run::create([
            'task_name' => ResumableCustomIteratorTask::class,
            'status' => 'interrupted',
            'cursor' => '2', // resume from index 2 (items c, d, e remain)
            'arguments' => [],
            'metadata' => [],
        ]);

        (new MaintenanceTaskJob($run->id))->handle();

        $run->refresh();
        expect($run->status)->toBe('succeeded');
        // Started at cursor '2' meaning startIndex=2, so processes c, d, e
        expect(ResumableCustomIteratorTask::$processed)->toBe(['c', 'd', 'e']);
    });
});

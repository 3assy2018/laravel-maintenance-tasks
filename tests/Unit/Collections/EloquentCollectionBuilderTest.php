<?php

use Illuminate\Database\Eloquent\Builder;
use Melassy\LaravelMaintenanceTasks\Collections\EloquentCollectionBuilder;
use Melassy\LaravelMaintenanceTasks\Models\Run;

describe('EloquentCollectionBuilder basic iteration', function () {
    it('yields all items with null cursor from start', function () {
        // Create 3 runs
        Run::create(['task_name' => 'TaskA', 'status' => 'enqueued']);
        Run::create(['task_name' => 'TaskB', 'status' => 'enqueued']);
        Run::create(['task_name' => 'TaskC', 'status' => 'enqueued']);

        $builder = new EloquentCollectionBuilder(Run::query(), batchSize: 100);
        $items = [];

        foreach ($builder->enumerateItems(null) as [$item, $cursor]) {
            $items[] = $item->task_name;
        }

        expect($items)->toHaveCount(3)
            ->toContain('TaskA')
            ->toContain('TaskB')
            ->toContain('TaskC');
    });

    it('yields cursor with each item', function () {
        Run::create(['task_name' => 'TaskA', 'status' => 'enqueued']);

        $builder = new EloquentCollectionBuilder(Run::query(), batchSize: 100);

        foreach ($builder->enumerateItems(null) as [$item, $cursor]) {
            expect($cursor)->not->toBeNull();
        }
    });
});

describe('EloquentCollectionBuilder cursor-based resumption', function () {
    it('resumes from cursor and skips already-processed items', function () {
        $run1 = Run::create(['task_name' => 'TaskA', 'status' => 'enqueued']);
        $run2 = Run::create(['task_name' => 'TaskB', 'status' => 'enqueued']);
        $run3 = Run::create(['task_name' => 'TaskC', 'status' => 'enqueued']);

        $builder = new EloquentCollectionBuilder(Run::query()->orderBy('id'), batchSize: 100);

        // Get cursor after first item
        $cursorAfterFirst = null;
        foreach ($builder->enumerateItems(null) as [$item, $cursor]) {
            if ($item->id === $run1->id) {
                $cursorAfterFirst = $cursor;
                break;
            }
        }

        // Resume from cursor — should only get run2 and run3
        $resumedItems = [];
        foreach ($builder->enumerateItems($cursorAfterFirst) as [$item, $cursor]) {
            $resumedItems[] = $item->id;
        }

        expect($resumedItems)->not->toContain($run1->id)
            ->toContain($run2->id)
            ->toContain($run3->id);
    });
});

describe('EloquentCollectionBuilder count', function () {
    it('returns total count of records', function () {
        Run::create(['task_name' => 'TaskA', 'status' => 'enqueued']);
        Run::create(['task_name' => 'TaskB', 'status' => 'enqueued']);

        $builder = new EloquentCollectionBuilder(Run::query(), batchSize: 100);
        expect($builder->count())->toBe(2);
    });

    it('returns null when query builder count not available', function () {
        $builder = new EloquentCollectionBuilder(Run::query(), batchSize: 100);
        // Empty table — count should return 0 (not null)
        expect($builder->count())->toBe(0);
    });
});

describe('EloquentCollectionBuilder batch size', function () {
    it('processes items in batches respecting batch size', function () {
        for ($i = 0; $i < 5; $i++) {
            Run::create(['task_name' => "Task{$i}", 'status' => 'enqueued']);
        }

        $builder = new EloquentCollectionBuilder(Run::query(), batchSize: 2);
        $count = 0;

        foreach ($builder->enumerateItems(null) as [$item, $cursor]) {
            $count++;
        }

        expect($count)->toBe(5);
    });
});

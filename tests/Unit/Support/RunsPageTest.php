<?php

use Melassy\LaravelMaintenanceTasks\Models\Run;
use Melassy\LaravelMaintenanceTasks\Support\RunsPage;

describe('RunsPage cursor pagination', function () {
    it('returns empty page for task with no completed runs', function () {
        $page = RunsPage::forTask('App\\Tasks\\NoRuns');
        expect($page->records)->toBeEmpty()
            ->and($page->isLast())->toBeTrue();
    });

    it('returns first page of up to 20 runs newest first', function () {
        // Create 25 completed runs
        $taskName = 'App\\Tasks\\PagedTask';
        for ($i = 0; $i < 25; $i++) {
            Run::create(['task_name' => $taskName, 'status' => 'succeeded']);
        }

        $page = RunsPage::forTask($taskName);

        expect($page->records->count())->toBe(20)
            ->and($page->isLast())->toBeFalse()
            ->and($page->nextCursor)->not->toBeNull();

        // Newest first — first record has highest ID
        expect($page->records->first()->id)->toBeGreaterThan($page->records->last()->id);
    });

    it('returns last page when fewer than 20 runs remain', function () {
        $taskName = 'App\\Tasks\\SmallTask';
        for ($i = 0; $i < 5; $i++) {
            Run::create(['task_name' => $taskName, 'status' => 'errored']);
        }

        $page = RunsPage::forTask($taskName);
        expect($page->records->count())->toBe(5)
            ->and($page->isLast())->toBeTrue();
    });

    it('fetches next page using cursor', function () {
        $taskName = 'App\\Tasks\\CursorTask';
        $ids = [];
        for ($i = 0; $i < 25; $i++) {
            $ids[] = Run::create(['task_name' => $taskName, 'status' => 'succeeded'])->id;
        }

        $firstPage  = RunsPage::forTask($taskName);
        $secondPage = RunsPage::forTask($taskName, $firstPage->nextCursor);

        expect($secondPage->records->count())->toBe(5)
            ->and($secondPage->isLast())->toBeTrue();

        // Second page IDs should all be less than first page minimum
        $firstMin = $firstPage->records->min('id');
        $secondMax = $secondPage->records->max('id');
        expect($secondMax)->toBeLessThan($firstMin);
    });

    it('is_last returns true when exactly 20 runs', function () {
        $taskName = 'App\\Tasks\\Exactly20Task';
        for ($i = 0; $i < 20; $i++) {
            Run::create(['task_name' => $taskName, 'status' => 'succeeded']);
        }

        $page = RunsPage::forTask($taskName);
        expect($page->records->count())->toBe(20)
            ->and($page->isLast())->toBeTrue();
    });
});

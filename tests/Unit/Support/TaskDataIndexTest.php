<?php

use Melassy\LaravelMaintenanceTasks\Models\Run;
use Melassy\LaravelMaintenanceTasks\Support\TaskDataIndex;

describe('TaskDataIndex category assignment', function () {
    it('assigns new category when no run', function () {
        $item = new TaskDataIndex('App\\Tasks\\FooTask', null);
        expect($item->category)->toBe('new');
    });

    it('assigns active category when run is running', function () {
        $run = new Run;
        $run->status = 'running';
        $item = new TaskDataIndex('App\\Tasks\\FooTask', $run);
        expect($item->category)->toBe('active');
    });

    it('assigns active category when run is enqueued', function () {
        $run = new Run;
        $run->status = 'enqueued';
        expect((new TaskDataIndex('Foo', $run))->category)->toBe('active');
    });

    it('assigns active category when run is paused', function () {
        $run = new Run;
        $run->status = 'paused';
        expect((new TaskDataIndex('Foo', $run))->category)->toBe('active');
    });

    it('assigns completed category when run succeeded', function () {
        $run = new Run;
        $run->status = 'succeeded';
        expect((new TaskDataIndex('Foo', $run))->category)->toBe('completed');
    });

    it('assigns completed category when run errored', function () {
        $run = new Run;
        $run->status = 'errored';
        expect((new TaskDataIndex('Foo', $run))->category)->toBe('completed');
    });

    it('assigns completed category when run cancelled', function () {
        $run = new Run;
        $run->status = 'cancelled';
        expect((new TaskDataIndex('Foo', $run))->category)->toBe('completed');
    });

    it('returns short display name', function () {
        $item = new TaskDataIndex('App\\Tasks\\Maintenance\\ImportUsers', null);
        expect($item->displayName())->toBe('ImportUsers');
    });
});

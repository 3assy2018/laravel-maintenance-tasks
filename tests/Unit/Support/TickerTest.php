<?php

use Melassy\LaravelMaintenanceTasks\Models\Run;
use Melassy\LaravelMaintenanceTasks\Support\Ticker;

describe('Ticker throttled persistence', function () {
    it('increments ticksRecorded on each tick', function () {
        $run = Run::create(['task_name' => 'TestTask', 'status' => 'running']);
        $ticker = new Ticker($run, throttleDuration: 1.0);

        $ticker->tick();
        $ticker->tick();
        $ticker->tick();

        expect($ticker->getTicksRecorded())->toBe(3);
    });

    it('does not persist to DB immediately on tick when within throttle duration', function () {
        $run = Run::create(['task_name' => 'TestTask', 'status' => 'running']);
        $originalCount = $run->tick_count;

        $ticker = new Ticker($run, throttleDuration: 99999.0); // Very long throttle
        $ticker->tick();
        $ticker->tick();

        $run->refresh();
        expect($run->tick_count)->toBe($originalCount); // Not persisted yet
    });

    it('persists to DB when throttle duration elapsed', function () {
        $run = Run::create(['task_name' => 'TestTask', 'status' => 'running']);

        $ticker = new Ticker($run, throttleDuration: 0.0); // Immediate persistence
        $ticker->tick();
        $ticker->tick();

        $run->refresh();
        expect($run->tick_count)->toBeGreaterThan(0);
    });

    it('flush forces persistence regardless of throttle', function () {
        $run = Run::create(['task_name' => 'TestTask', 'status' => 'running']);

        $ticker = new Ticker($run, throttleDuration: 99999.0);
        $ticker->tick();
        $ticker->tick();
        $ticker->tick();

        $ticker->flush();

        $run->refresh();
        expect($run->tick_count)->toBe(3);
    });
});

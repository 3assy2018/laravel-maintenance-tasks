<?php

use Melassy\LaravelMaintenanceTasks\Models\Run;

describe('Run isStuck detection', function () {
    it('is not stuck for pausing within stuck_task_duration', function () {
        config()->set('maintenance-tasks.stuck_task_duration', 300);
        $run = Run::create(['task_name' => 'TestTask', 'status' => 'pausing']);
        expect($run->isStuck())->toBeFalse();
    });

    it('is stuck for pausing beyond stuck_task_duration', function () {
        config()->set('maintenance-tasks.stuck_task_duration', 1);
        $run = Run::create(['task_name' => 'TestTask', 'status' => 'pausing']);
        Run::where('id', $run->id)->update(['updated_at' => now()->subSeconds(10)]);
        $run->refresh();
        expect($run->isStuck())->toBeTrue();
    });

    it('is stuck for cancelling beyond stuck_task_duration', function () {
        config()->set('maintenance-tasks.stuck_task_duration', 1);
        $run = Run::create(['task_name' => 'TestTask', 'status' => 'cancelling']);
        Run::where('id', $run->id)->update(['updated_at' => now()->subSeconds(10)]);
        $run->refresh();
        expect($run->isStuck())->toBeTrue();
    });

    it('is stuck for running status beyond stuck_task_duration', function () {
        config()->set('maintenance-tasks.stuck_task_duration', 1);
        $run = Run::create(['task_name' => 'TestTask', 'status' => 'running']);
        Run::where('id', $run->id)->update(['updated_at' => now()->subSeconds(10)]);
        $run->refresh();
        expect($run->isStuck())->toBeTrue();
    });

    it('is not stuck for running status within stuck_task_duration', function () {
        config()->set('maintenance-tasks.stuck_task_duration', 300);
        $run = Run::create(['task_name' => 'TestTask', 'status' => 'running']);
        expect($run->isStuck())->toBeFalse();
    });

    it('is not stuck for completed status', function () {
        $run = Run::create(['task_name' => 'TestTask', 'status' => 'succeeded']);
        Run::where('id', $run->id)->update(['updated_at' => now()->subMinutes(60)]);
        $run->refresh();
        expect($run->isStuck())->toBeFalse();
    });
});

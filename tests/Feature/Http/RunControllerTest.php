<?php

use Illuminate\Support\Facades\Queue;
use Melassy\LaravelMaintenanceTasks\Jobs\MaintenanceTaskJob;
use Melassy\LaravelMaintenanceTasks\Models\Run;
use Melassy\LaravelMaintenanceTasks\Task;

class RunControllerTestTask extends Task
{
    protected bool $noCollection = true;
    public function process(): void {}
}

beforeEach(function () {
    Queue::fake();
});

describe('RunController store', function () {
    it('creates a run and redirects to task show page', function () {
        $response = $this->post(
            route('maintenance-tasks.runs.store', RunControllerTestTask::class)
        );

        $response->assertRedirect(route('maintenance-tasks.show', RunControllerTestTask::class));

        $this->assertDatabaseHas('maintenance_tasks_runs', [
            'task_name' => RunControllerTestTask::class,
            'status'    => 'enqueued',
        ]);

        Queue::assertPushed(MaintenanceTaskJob::class);
    });

    it('returns 404 for unknown task class', function () {
        $this->post(route('maintenance-tasks.runs.store', 'NonExistent\\Task'))
            ->assertStatus(404);
    });
});

describe('RunController pause', function () {
    it('transitions running run to pausing and redirects', function () {
        $run = Run::create([
            'task_name' => RunControllerTestTask::class,
            'status'    => 'running',
        ]);

        $this->post(route('maintenance-tasks.runs.pause', [RunControllerTestTask::class, $run->id]))
            ->assertRedirect(route('maintenance-tasks.show', RunControllerTestTask::class));

        $run->refresh();
        expect($run->status)->toBe('pausing');
    });
});

describe('RunController cancel', function () {
    it('transitions running run to cancelling and redirects', function () {
        $run = Run::create([
            'task_name' => RunControllerTestTask::class,
            'status'    => 'running',
        ]);

        $this->post(route('maintenance-tasks.runs.cancel', [RunControllerTestTask::class, $run->id]))
            ->assertRedirect(route('maintenance-tasks.show', RunControllerTestTask::class));

        $run->refresh();
        expect($run->status)->toBe('cancelling');
    });
});

describe('RunController resume', function () {
    it('resumes a paused run and redirects', function () {
        $run = Run::create([
            'task_name' => RunControllerTestTask::class,
            'status'    => 'paused',
        ]);

        $this->post(route('maintenance-tasks.runs.resume', [RunControllerTestTask::class, $run->id]))
            ->assertRedirect(route('maintenance-tasks.show', RunControllerTestTask::class));

        $run->refresh();
        expect($run->status)->toBe('enqueued');
        Queue::assertPushed(MaintenanceTaskJob::class);
    });
});

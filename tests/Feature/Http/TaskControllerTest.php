<?php

use Illuminate\Support\Facades\Queue;
use Melassy\LaravelMaintenanceTasks\Models\Run;
use Melassy\LaravelMaintenanceTasks\Task;
use Melassy\LaravelMaintenanceTasks\Support\TaskDiscovery;

class ControllerTestTask extends Task
{
    protected bool $noCollection = true;
    public function process(): void {}
}

beforeEach(function () {
    Queue::fake();
});

describe('TaskController index', function () {
    it('returns 200 for index route', function () {
        $this->get(route('maintenance-tasks.index'))
            ->assertStatus(200);
    });

    it('renders index view', function () {
        $this->get(route('maintenance-tasks.index'))
            ->assertViewIs('maintenance-tasks::tasks.index');
    });

    it('passes grouped tasks to view', function () {
        $this->get(route('maintenance-tasks.index'))
            ->assertViewHas('grouped');
    });
});

describe('TaskController show', function () {
    it('returns 200 when task has runs', function () {
        Run::create([
            'task_name' => ControllerTestTask::class,
            'status'    => 'succeeded',
        ]);

        $this->get(route('maintenance-tasks.show', ControllerTestTask::class))
            ->assertStatus(200);
    });

    it('returns 200 for known task class even with no runs', function () {
        $this->get(route('maintenance-tasks.show', ControllerTestTask::class))
            ->assertStatus(200);
    });

    it('renders show view', function () {
        $this->get(route('maintenance-tasks.show', ControllerTestTask::class))
            ->assertViewIs('maintenance-tasks::tasks.show');
    });

    it('passes task data to view', function () {
        $this->get(route('maintenance-tasks.show', ControllerTestTask::class))
            ->assertViewHas('task');
    });

    it('returns 404 for completely unknown class with no runs', function () {
        $this->get(route('maintenance-tasks.show', 'NonExistent\\Task'))
            ->assertStatus(404);
    });
});

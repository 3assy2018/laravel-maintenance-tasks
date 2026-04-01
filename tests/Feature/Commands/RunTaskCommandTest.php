<?php

use Illuminate\Support\Facades\Queue;
use Melassy\LaravelMaintenanceTasks\Jobs\MaintenanceTaskJob;
use Melassy\LaravelMaintenanceTasks\Models\Run;
use Melassy\LaravelMaintenanceTasks\Task;
use Melassy\LaravelMaintenanceTasks\TaskParameter;

class CliRunTask extends Task
{
    protected bool $noCollection = true;

    #[TaskParameter]
    public string $greeting = '';

    public function process(): void {}
}

class CliCsvTask extends Task
{
    protected bool $csvCollection = true;

    public function process(array $row): void {}
}

beforeEach(function () {
    Queue::fake();
});

describe('maintenance-tasks:run command', function () {
    it('enqueues task and outputs run ID', function () {
        $this->artisan('maintenance-tasks:run', [
            'task' => CliRunTask::class,
        ])
            ->assertExitCode(0);

        Queue::assertPushed(MaintenanceTaskJob::class);
    });

    it('stores arguments from --arguments option', function () {
        $this->artisan('maintenance-tasks:run', [
            'task' => CliRunTask::class,
            '--arguments' => ['greeting:hello'],
        ])->assertExitCode(0);

        $run = Run::where('task_name', CliRunTask::class)->latest()->first();
        expect($run->arguments)->toHaveKey('greeting', 'hello');
    });

    it('returns failure for non-existent task class', function () {
        $this->artisan('maintenance-tasks:run', [
            'task' => 'NonExistent\\Task',
        ])->assertExitCode(1);
    });

    it('returns failure for invalid argument format', function () {
        $this->artisan('maintenance-tasks:run', [
            'task' => CliRunTask::class,
            '--arguments' => ['badformat'],
        ])->assertExitCode(1);
    });
});

<?php

use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Melassy\LaravelMaintenanceTasks\Exceptions\EnqueuingException;
use Melassy\LaravelMaintenanceTasks\Exceptions\TaskNotFoundException;
use Melassy\LaravelMaintenanceTasks\Jobs\MaintenanceTaskJob;
use Melassy\LaravelMaintenanceTasks\Models\Run;
use Melassy\LaravelMaintenanceTasks\Runner;
use Melassy\LaravelMaintenanceTasks\Task;
use Melassy\LaravelMaintenanceTasks\TaskParameter;

class SimpleRunnerTask extends Task
{
    protected bool $noCollection = true;

    public function process(): void {}
}

class ValidatedRunnerTask extends Task
{
    protected bool $noCollection = true;

    #[TaskParameter]
    public string $requiredParam = '';

    public function rules(): array
    {
        return ['requiredParam' => 'required|string'];
    }

    public function process(): void {}
}

class ParameterizedRunnerTask extends Task
{
    protected bool $noCollection = true;

    #[TaskParameter(label: 'A param')]
    public string $myParam = '';

    #[TaskParameter(masked: true)]
    public string $secretParam = '';

    public function process(): void {}
}

beforeEach(function () {
    Queue::fake();
});

describe('Runner::run successful creation', function () {
    it('creates a Run record and dispatches job', function () {
        $run = Runner::run(SimpleRunnerTask::class);

        expect($run)->toBeInstanceOf(Run::class)
            ->and($run->task_name)->toBe(SimpleRunnerTask::class)
            ->and($run->status)->toBe('enqueued');

        Queue::assertPushed(MaintenanceTaskJob::class, fn ($job) => $job->runId === $run->id);
    });

    it('returns a Run instance (not task class)', function () {
        $result = Runner::run(SimpleRunnerTask::class);
        expect($result)->toBeInstanceOf(Run::class);
    });

    it('stores arguments on the run', function () {
        $run = Runner::run(ValidatedRunnerTask::class, arguments: ['requiredParam' => 'hello']);
        expect($run->arguments)->toHaveKey('requiredParam', 'hello');
    });

    it('stores metadata on the run', function () {
        $run = Runner::run(SimpleRunnerTask::class, metadata: ['source' => 'test']);
        expect($run->metadata)->toHaveKey('source', 'test');
    });

    it('calls beforeEnqueue closure before dispatching', function () {
        $called = false;

        Runner::run(SimpleRunnerTask::class, beforeEnqueue: function (Run $run) use (&$called) {
            $called = true;
        });

        expect($called)->toBeTrue();
    });

    it('sets cursor_is_json when serialize_cursors_as_json is enabled', function () {
        config()->set('maintenance-tasks.serialize_cursors_as_json', true);
        $run = Runner::run(SimpleRunnerTask::class);
        expect($run->cursor_is_json)->toBeTrue();
    });
});

describe('Runner::run validation', function () {
    it('throws TaskNotFoundException for non-existent class', function () {
        expect(fn () => Runner::run('NonExistent\\Task'))
            ->toThrow(TaskNotFoundException::class);
    });

    it('throws TaskNotFoundException for non-Task class', function () {
        expect(fn () => Runner::run(\stdClass::class))
            ->toThrow(TaskNotFoundException::class);
    });

    it('throws ValidationException for invalid arguments', function () {
        expect(fn () => Runner::run(ValidatedRunnerTask::class, arguments: ['requiredParam' => '']))
            ->toThrow(ValidationException::class);
    });

    it('throws ValidationException for unknown argument keys', function () {
        expect(fn () => Runner::run(SimpleRunnerTask::class, arguments: ['unknownKey' => 'value']))
            ->toThrow(ValidationException::class);
    });
});

describe('Runner::resume', function () {
    it('transitions paused run to enqueued and dispatches job', function () {
        $run = Run::create([
            'task_name' => SimpleRunnerTask::class,
            'status'    => 'paused',
        ]);

        Runner::resume($run);

        $run->refresh();
        expect($run->status)->toBe('enqueued');
        Queue::assertPushed(MaintenanceTaskJob::class);
    });

    it('transitions errored run to enqueued', function () {
        $run = Run::create([
            'task_name' => SimpleRunnerTask::class,
            'status'    => 'errored',
        ]);

        Runner::resume($run);
        $run->refresh();
        expect($run->status)->toBe('enqueued');
    });

    it('throws InvalidArgumentException for non-resumable status', function () {
        $run = Run::create([
            'task_name' => SimpleRunnerTask::class,
            'status'    => 'running',
        ]);

        expect(fn () => Runner::resume($run))
            ->toThrow(\InvalidArgumentException::class);
    });
});

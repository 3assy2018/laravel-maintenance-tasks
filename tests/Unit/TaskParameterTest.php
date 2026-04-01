<?php

use Melassy\LaravelMaintenanceTasks\Task;
use Melassy\LaravelMaintenanceTasks\TaskParameter;

class FullParameterTask extends Task
{
    protected bool $noCollection = true;

    #[TaskParameter]
    public string $requiredString;

    #[TaskParameter(label: 'Custom Label')]
    public string $labelledParam = '';

    #[TaskParameter(masked: true)]
    public string $secretToken = '';

    public bool $notAParameter = false; // no attribute

    protected int $collectionBatchSize = 500; // internal config, no attribute

    public function process(): void {}
}

describe('TaskParameter attribute extraction', function () {
    it('finds all properties with TaskParameter attribute', function () {
        $params = FullParameterTask::taskParameters();

        expect($params)->toHaveKey('requiredString')
            ->toHaveKey('labelledParam')
            ->toHaveKey('secretToken')
            ->not->toHaveKey('notAParameter')
            ->not->toHaveKey('collectionBatchSize');
    });

    it('extracts label from attribute', function () {
        $params = FullParameterTask::taskParameters();
        expect($params['labelledParam']['label'])->toBe('Custom Label');
    });

    it('returns null label when not set', function () {
        $params = FullParameterTask::taskParameters();
        expect($params['requiredString']['label'])->toBeNull();
    });

    it('detects masked parameters', function () {
        $params = FullParameterTask::taskParameters();
        expect($params['secretToken']['masked'])->toBeTrue();
        expect($params['requiredString']['masked'])->toBeFalse();
    });

    it('returns parameter names list', function () {
        $names = FullParameterTask::taskParameterNames();
        expect($names)->toContain('requiredString')
            ->toContain('labelledParam')
            ->toContain('secretToken')
            ->not->toContain('notAParameter');
    });

    it('detects parameter types', function () {
        $params = FullParameterTask::taskParameters();
        expect($params['requiredString']['type'])->toBe('string');
    });

    it('detects default values', function () {
        $params = FullParameterTask::taskParameters();
        expect($params['labelledParam']['hasDefault'])->toBeTrue()
            ->and($params['labelledParam']['default'])->toBe('');
    });
});

describe('TaskParameter hydration in task process', function () {
    it('taskParameterNames returns only parameter names', function () {
        $names = FullParameterTask::taskParameterNames();
        expect(count($names))->toBe(3);
    });
});

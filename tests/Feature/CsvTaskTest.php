<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Melassy\LaravelMaintenanceTasks\Jobs\MaintenanceTaskJob;
use Melassy\LaravelMaintenanceTasks\Models\Run;
use Melassy\LaravelMaintenanceTasks\Runner;
use Melassy\LaravelMaintenanceTasks\Task;

class CsvTestTask extends Task
{
    protected bool $csvCollection = true;

    public static array $processedRows = [];

    public function process(array $row): void
    {
        static::$processedRows[] = $row;
    }
}

class BatchCsvTestTask extends Task
{
    protected bool $csvCollection = true;
    protected int $csvBatchSize   = 2;

    public static array $processedBatches = [];

    public function process(array $rows): void
    {
        static::$processedBatches[] = $rows;
    }
}

class NonCsvTask extends Task
{
    protected bool $noCollection = true;
    public function process(): void {}
}

beforeEach(function () {
    CsvTestTask::$processedRows = [];
    BatchCsvTestTask::$processedBatches = [];
    Storage::fake('local');
    Queue::fake();
});

describe('CSV file storage on run creation', function () {
    it('stores uploaded CSV file and records path in metadata', function () {
        $csvContent = "name,age\nAlice,30\nBob,25\n";
        $run = Runner::run(CsvTestTask::class, csvFile: [
            'io' => $csvContent,
            'filename' => 'test.csv',
        ]);

        expect($run->metadata)->toHaveKey('csv_file_path');
        $path = $run->metadata['csv_file_path'];
        expect(Storage::disk('local')->exists($path))->toBeTrue();
    });
});

describe('CSV task validation (T117)', function () {
    it('throws ValidationException when CSV task has no CSV file', function () {
        expect(fn () => Runner::run(CsvTestTask::class))
            ->toThrow(ValidationException::class);
    });

    it('throws ValidationException when non-CSV task receives a CSV file', function () {
        expect(fn () => Runner::run(NonCsvTask::class, csvFile: [
            'io' => "a,b\n1,2\n",
            'filename' => 'file.csv',
        ]))->toThrow(ValidationException::class);
    });
});

describe('End-to-end CSV processing', function () {
    it('processes each CSV row via process($row)', function () {
        $csvContent = "name,age\nAlice,30\nBob,25\n";
        $run = Runner::run(CsvTestTask::class, csvFile: [
            'io' => $csvContent,
            'filename' => 'test.csv',
        ]);

        Queue::assertPushed(MaintenanceTaskJob::class);

        // Run the job directly
        (new MaintenanceTaskJob($run->id))->handle();

        expect(CsvTestTask::$processedRows)->toHaveCount(2)
            ->and(CsvTestTask::$processedRows[0])->toBe(['name' => 'Alice', 'age' => '30'])
            ->and(CsvTestTask::$processedRows[1])->toBe(['name' => 'Bob', 'age' => '25']);

        $run->refresh();
        expect($run->status)->toBe('succeeded')
            ->and($run->tick_count)->toBe(2);
    });

    it('processes CSV in batches when csvBatchSize > 1', function () {
        $csvContent = "id\n1\n2\n3\n4\n5\n";
        $run = Runner::run(BatchCsvTestTask::class, csvFile: [
            'io' => $csvContent,
            'filename' => 'batch.csv',
        ]);

        (new MaintenanceTaskJob($run->id))->handle();

        expect(BatchCsvTestTask::$processedBatches)->toHaveCount(3); // 2+2+1
        $run->refresh();
        expect($run->status)->toBe('succeeded');
    });
});

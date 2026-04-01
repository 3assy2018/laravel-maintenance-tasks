<?php

beforeEach(function () {
    // Use a simple namespace so generated files land in app_path('Tasks/')
    config()->set('maintenance-tasks.tasks_namespace', 'App\\Tasks');
});

afterEach(function () {
    // Clean up any generated files
    $paths = [
        app_path('Tasks/TestGeneratedTask.php'),
        app_path('Tasks/TestCsvTask.php'),
        app_path('Tasks/TestNoCollectionTask.php'),
        app_path('Tasks/Sub/TestSubTask.php'),
        base_path('tests/Feature/TestGeneratedTaskTest.php'),
        base_path('tests/Feature/TestCsvTaskTest.php'),
        base_path('tests/Feature/TestNoCollectionTaskTest.php'),
        base_path('tests/Feature/TestSubTaskTest.php'),
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            @unlink($path);
        }
    }
    // Remove created sub-directories
    @rmdir(app_path('Tasks/Sub'));
    @rmdir(app_path('Tasks'));
});

describe('maintenance-tasks:make-task command', function () {
    it('generates a default collection task file', function () {
        $this->artisan('make:maintenance-task', ['name' => 'TestGeneratedTask'])
            ->assertExitCode(0);

        $file = app_path('Tasks/TestGeneratedTask.php');
        expect(file_exists($file))->toBeTrue();

        $content = file_get_contents($file);
        expect($content)
            ->toContain('class TestGeneratedTask extends Task')
            ->toContain('public function collection()')
            ->toContain('public function process(mixed $item)')
            ->not->toContain('csvCollection')
            ->not->toContain('noCollection');
    });

    it('generates a CSV task with --csv option', function () {
        $this->artisan('make:maintenance-task', [
            'name' => 'TestCsvTask',
            '--csv' => true,
        ])->assertExitCode(0);

        $file = app_path('Tasks/TestCsvTask.php');
        expect(file_exists($file))->toBeTrue();

        $content = file_get_contents($file);
        expect($content)
            ->toContain('class TestCsvTask extends Task')
            ->toContain('protected bool $csvCollection = true')
            ->toContain('public function process(array $row)');
    });

    it('generates a no-collection task with --no-collection option', function () {
        $this->artisan('make:maintenance-task', [
            'name' => 'TestNoCollectionTask',
            '--no-collection' => true,
        ])->assertExitCode(0);

        $file = app_path('Tasks/TestNoCollectionTask.php');
        expect(file_exists($file))->toBeTrue();

        $content = file_get_contents($file);
        expect($content)
            ->toContain('class TestNoCollectionTask extends Task')
            ->toContain('protected bool $noCollection = true')
            ->toContain('public function process(): void');
    });

    it('rejects --csv and --no-collection used together', function () {
        $this->artisan('make:maintenance-task', [
            'name' => 'TestConflicting',
            '--csv' => true,
            '--no-collection' => true,
        ])->assertExitCode(1);
    });

    it('generates a companion test file alongside the task', function () {
        $this->artisan('make:maintenance-task', ['name' => 'TestGeneratedTask'])
            ->assertExitCode(0);

        $testFile = base_path('tests/Feature/TestGeneratedTaskTest.php');
        expect(file_exists($testFile))->toBeTrue();

        $content = file_get_contents($testFile);
        expect($content)
            ->toContain('TestGeneratedTask')
            ->toContain("it('TestGeneratedTask can be instantiated'");
    });

    it('supports sub-namespace via slash notation', function () {
        $this->artisan('make:maintenance-task', ['name' => 'Sub/TestSubTask'])
            ->assertExitCode(0);

        $file = app_path('Tasks/Sub/TestSubTask.php');
        expect(file_exists($file))->toBeTrue();

        $content = file_get_contents($file);
        expect($content)->toContain('namespace App\\Tasks\\Sub');
    });

    it('returns failure if file already exists', function () {
        $this->artisan('make:maintenance-task', ['name' => 'TestGeneratedTask'])
            ->assertExitCode(0);

        // Run again — file exists
        $this->artisan('make:maintenance-task', ['name' => 'TestGeneratedTask'])
            ->assertExitCode(1);
    });
});

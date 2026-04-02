<?php

namespace Melassy\LaravelMaintenanceTasks\Commands;

use Illuminate\Console\Command;

class MakeTaskCommand extends Command
{
    protected $signature = 'make:maintenance-task
                            {name : The name of the task class (e.g. ProcessUsers or Users/CleanStale)}
                            {--csv : Generate a CSV processing task}
                            {--no-collection : Generate a single-execution (no-collection) task}
                            {--force : Overwrite existing files}';

    protected $description = 'Generate a new maintenance task class';

    public function handle(): int
    {
        if ($this->option('csv') && $this->option('no-collection')) {
            $this->error('Options --csv and --no-collection are mutually exclusive.');

            return self::FAILURE;
        }

        $name = str_replace('\\', '/', $this->argument('name'));
        $parts = explode('/', ltrim($name, '/'));
        $className = array_pop($parts);
        $subNamespace = implode('\\', $parts);

        $baseNamespace = config('maintenance-tasks.tasks_namespace', 'App\\Tasks');
        $namespace = $subNamespace !== '' ? "{$baseNamespace}\\{$subNamespace}" : $baseNamespace;

        $directory = $this->namespaceToPath($namespace);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $stubName = match (true) {
            $this->option('csv') => 'task-csv.stub',
            $this->option('no-collection') => 'task-no-collection.stub',
            default => 'task.stub',
        };

        $taskContent = $this->renderStub($stubName, $namespace, $className);

        $taskFile = $directory.'/'.$className.'.php';
        if (file_exists($taskFile) && ! $this->option('force')) {
            $this->error("File already exists: {$taskFile}. Use --force to overwrite.");

            return self::FAILURE;
        }

        file_put_contents($taskFile, $taskContent);
        $this->info("Created: {$taskFile}");

        // Generate companion test file
        $testContent = $this->renderStub('test.stub', $namespace, $className);
        $testDir = base_path('tests/Feature');

        if (! is_dir($testDir)) {
            mkdir($testDir, 0755, true);
        }

        $testFile = $testDir.'/'.$className.'Test.php';
        if (file_exists($testFile) && ! $this->option('force')) {
            $this->warn("Test file already exists (skipped): {$testFile}");
        } else {
            file_put_contents($testFile, $testContent);
            $this->info("Created: {$testFile}");
        }

        return self::SUCCESS;
    }

    private function renderStub(string $stubName, string $namespace, string $class): string
    {
        $stubPath = __DIR__.'/../../stubs/'.$stubName;
        $stub = file_get_contents($stubPath);

        if ($stub === false) {
            throw new \RuntimeException("Stub file not found: {$stubPath}");
        }

        return str_replace(
            ['{{ namespace }}', '{{ class }}'],
            [$namespace, $class],
            $stub
        );
    }

    private function namespaceToPath(string $namespace): string
    {
        $appNamespace = rtrim(app()->getNamespace(), '\\');

        if (str_starts_with($namespace, $appNamespace.'\\')) {
            $relative = substr($namespace, strlen($appNamespace) + 1);

            return app_path(str_replace('\\', '/', $relative));
        }

        return base_path(str_replace('\\', '/', $namespace));
    }
}

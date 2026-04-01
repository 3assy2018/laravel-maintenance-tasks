<?php

namespace Melassy\LaravelMaintenanceTasks\Commands;

use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use Melassy\LaravelMaintenanceTasks\Exceptions\EnqueuingException;
use Melassy\LaravelMaintenanceTasks\Exceptions\TaskNotFoundException;
use Melassy\LaravelMaintenanceTasks\Runner;

class RunTaskCommand extends Command
{
    protected $signature = 'maintenance-tasks:run
                            {task : The fully-qualified task class name}
                            {--csv= : Path to CSV file (use "-" for stdin)}
                            {--arguments=* : Task arguments as key:value pairs (e.g. --arguments=batchSize:500)}';

    protected $description = 'Enqueue a maintenance task for execution';

    public function handle(): int
    {
        $taskClass = $this->argument('task');

        // Parse arguments
        $arguments = [];
        foreach ($this->option('arguments') as $pair) {
            if (str_contains($pair, ':')) {
                [$key, $value] = explode(':', $pair, 2);
                $arguments[trim($key)] = trim($value);
            } else {
                $this->error("Invalid argument format '{$pair}'. Use key:value.");

                return self::FAILURE;
            }
        }

        // Handle CSV file
        $csvFile = null;
        $csvOption = $this->option('csv');
        if ($csvOption !== null) {
            if ($csvOption === '-') {
                // Read from stdin
                $stream = fopen('php://stdin', 'r');
                $csvFile = ['io' => $stream, 'filename' => 'stdin.csv'];
            } elseif (is_file($csvOption)) {
                $stream = fopen($csvOption, 'r');
                if ($stream === false) {
                    $this->error("Cannot open CSV file: {$csvOption}");

                    return self::FAILURE;
                }
                $csvFile = ['io' => $stream, 'filename' => basename($csvOption)];
            } else {
                $this->error("CSV file not found: {$csvOption}");

                return self::FAILURE;
            }
        }

        try {
            $run = Runner::run(
                name: $taskClass,
                csvFile: $csvFile,
                arguments: $arguments,
            );

            $this->info("Task enqueued successfully. Run ID: {$run->id}");

            return self::SUCCESS;
        } catch (TaskNotFoundException $e) {
            $this->error("Task not found: {$taskClass}");

            return self::FAILURE;
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $errors) {
                foreach ($errors as $error) {
                    $this->error("{$field}: {$error}");
                }
            }

            return self::FAILURE;
        } catch (EnqueuingException $e) {
            $this->error("Failed to enqueue task: {$e->getMessage()}");

            return self::FAILURE;
        }
    }
}

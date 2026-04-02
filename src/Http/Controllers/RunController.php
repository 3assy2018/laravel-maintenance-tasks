<?php

namespace Melassy\LaravelMaintenanceTasks\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Melassy\LaravelMaintenanceTasks\Exceptions\EnqueuingException;
use Melassy\LaravelMaintenanceTasks\Exceptions\TaskNotFoundException;
use Melassy\LaravelMaintenanceTasks\LaravelMaintenanceTasks;
use Melassy\LaravelMaintenanceTasks\Models\Run;
use Melassy\LaravelMaintenanceTasks\Runner;
use Melassy\LaravelMaintenanceTasks\Support\RunStatusValidator;
use Melassy\LaravelMaintenanceTasks\Task;

class RunController extends Controller
{
    public function store(Request $request, string $taskName): RedirectResponse
    {
        try {
            // Collect task parameter arguments from request
            $arguments = [];
            if (class_exists($taskName) && is_subclass_of($taskName, Task::class)) {
                $paramNames = $taskName::taskParameterNames();
                foreach ($paramNames as $param) {
                    if ($request->has($param)) {
                        $arguments[$param] = $request->input($param);
                    }
                }
            }

            // Build metadata via config callback
            $metadata = null;
            $metadataCb = config('maintenance-tasks.metadata');
            if ($metadataCb instanceof \Closure) {
                $metadata = $metadataCb($request);
            }

            // Handle CSV file upload
            $csvFile = null;
            if ($request->hasFile('csv_file')) {
                $uploaded = $request->file('csv_file');
                $csvFile = [
                    'io' => fopen($uploaded->getRealPath(), 'r'),
                    'filename' => $uploaded->getClientOriginalName(),
                ];
            }

            $run = Runner::run(
                name: $taskName,
                csvFile: $csvFile,
                arguments: $arguments,
                metadata: $metadata,
            );

            return redirect()
                ->route('maintenance-tasks.show', $taskName)
                ->with('success', "Task {$run->id} enqueued successfully.");

        } catch (TaskNotFoundException $e) {
            abort(404);
        } catch (ValidationException $e) {
            return redirect()
                ->route('maintenance-tasks.show', $taskName)
                ->withErrors($e->errors())
                ->withInput();
        } catch (QueryException $e) {
            return redirect()
                ->route('maintenance-tasks.show', $taskName)
                ->with('alert', 'Database error: '.$e->getMessage());
        } catch (EnqueuingException $e) {
            return redirect()
                ->route('maintenance-tasks.show', $taskName)
                ->with('alert', 'Failed to enqueue task: '.$e->getMessage());
        }
    }

    public function pause(Request $request, string $taskName, int $id): RedirectResponse
    {
        $run = $this->findRun($taskName, $id);

        try {
            RunStatusValidator::assertValidTransition($run->status, 'pausing');
            $run->status = 'pausing';
            $run->save();
        } catch (\InvalidArgumentException) {
            // If already paused or pausing, allow force-pause if stuck
            if ($run->isStuck()) {
                $run->forcePause();
            }
        }

        return redirect()->route('maintenance-tasks.show', $taskName)
            ->with('success', 'Task is being paused.');
    }

    public function cancel(Request $request, string $taskName, int $id): RedirectResponse
    {
        $run = $this->findRun($taskName, $id);

        // Force-cancel immediately if the run is stuck (no active worker)
        if ($run->isStuck()) {
            $run->forceCancel();

            return redirect()->route('maintenance-tasks.show', $taskName)
                ->with('success', 'Task force-cancelled.');
        }

        try {
            RunStatusValidator::assertValidTransition($run->status, 'cancelling');
            $run->status = 'cancelling';
            $run->save();
        } catch (\InvalidArgumentException) {
            // Ignore — already in a terminal or non-cancellable state
        }

        return redirect()->route('maintenance-tasks.show', $taskName)
            ->with('success', 'Task is being cancelled.');
    }

    public function resume(Request $request, string $taskName, int $id): RedirectResponse
    {
        $run = $this->findRun($taskName, $id);

        try {
            Runner::resume($run);
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('maintenance-tasks.show', $taskName)
                ->with('alert', $e->getMessage());
        } catch (EnqueuingException $e) {
            return redirect()->route('maintenance-tasks.show', $taskName)
                ->with('alert', 'Failed to resume task: '.$e->getMessage());
        }

        return redirect()->route('maintenance-tasks.show', $taskName)
            ->with('success', 'Task resumed.');
    }

    public function csvDownload(Request $request, string $taskName, int $id)
    {
        $run = $this->findRun($taskName, $id);
        $path = $run->metadata['csv_file_path'] ?? null;

        if ($path === null) {
            abort(404);
        }

        $disk = LaravelMaintenanceTasks::storageDisk();

        if (! Storage::disk($disk)->exists($path)) {
            abort(404);
        }

        return Storage::disk($disk)->download($path, basename($path));
    }

    private function findRun(string $taskName, int $id): Run
    {
        return Run::where('id', $id)
            ->where('task_name', $taskName)
            ->firstOrFail();
    }
}

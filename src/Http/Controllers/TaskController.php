<?php

namespace Melassy\LaravelMaintenanceTasks\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Melassy\LaravelMaintenanceTasks\Exceptions\TaskNotFoundException;
use Melassy\LaravelMaintenanceTasks\LaravelMaintenanceTasks;
use Melassy\LaravelMaintenanceTasks\Models\Run;
use Melassy\LaravelMaintenanceTasks\Support\RunStatusValidator;
use Melassy\LaravelMaintenanceTasks\Support\TaskDataIndex;
use Melassy\LaravelMaintenanceTasks\Support\TaskDataShow;
use Melassy\LaravelMaintenanceTasks\Support\TaskDiscovery;

class TaskController extends Controller
{
    public function index()
    {
        $taskClasses = TaskDiscovery::allTasks();

        // Fetch the latest run for each task class in one query
        $latestRunIds = Run::selectRaw('MAX(id) as id')
            ->whereIn('task_name', $taskClasses)
            ->groupBy('task_name')
            ->pluck('id');

        $latestRuns = Run::whereIn('id', $latestRunIds)
            ->get()
            ->keyBy('task_name');

        // Also fetch any active run per task (might differ from latest)
        $activeRunIds = Run::selectRaw('MAX(id) as id')
            ->whereIn('task_name', $taskClasses)
            ->whereIn('status', RunStatusValidator::activeStatuses())
            ->groupBy('task_name')
            ->pluck('id', 'task_name');

        $activeRuns = Run::whereIn('id', $activeRunIds->values())
            ->get()
            ->keyBy('task_name');

        $tasks = collect($taskClasses)->map(function (string $class) use ($latestRuns, $activeRuns) {
            // Prefer active run to show as relatedRun, fall back to latest
            $relatedRun = $activeRuns->get($class) ?? $latestRuns->get($class);
            return new TaskDataIndex($class, $relatedRun);
        });

        $grouped = [
            'active'    => $tasks->where('category', 'active')->sortBy('name')->values(),
            'new'       => $tasks->where('category', 'new')->sortBy('name')->values(),
            'completed' => $tasks->where('category', 'completed')->sortBy('name')->values(),
        ];

        return view('maintenance-tasks::tasks.index', compact('grouped'));
    }

    public function show(Request $request, string $taskName)
    {
        $cursor = $request->query('cursor') ? (int) $request->query('cursor') : null;

        $data = TaskDataShow::forTask($taskName, $cursor);

        if ($data === null) {
            abort(404);
        }

        // If task class doesn't exist and there are no runs either, 404
        if ($data->deleted && $data->activeRuns->isEmpty() && $data->runsPage->records->isEmpty()) {
            abort(404);
        }

        return view('maintenance-tasks::tasks.show', ['task' => $data]);
    }
}

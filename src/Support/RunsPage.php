<?php

namespace Melassy\LaravelMaintenanceTasks\Support;

use Illuminate\Support\Collection;
use Melassy\LaravelMaintenanceTasks\Models\Run;

class RunsPage
{
    public const RUNS_PER_PAGE = 20;

    /** @param Collection<int, Run> $records */
    public function __construct(
        public readonly Collection $records,
        public readonly ?int $cursor,
        public readonly ?int $nextCursor,
    ) {}

    public function isLast(): bool
    {
        return $this->nextCursor === null;
    }

    /**
     * Fetch a page of runs for a given task, ordered newest first.
     *
     * @param  int|null  $cursor  The run ID to paginate from (exclusive upper bound)
     */
    public static function forTask(string $taskName, ?int $cursor = null): self
    {
        $query = Run::where('task_name', $taskName)
            ->whereIn('status', RunStatusValidator::completedStatuses())
            ->orderByDesc('id');

        if ($cursor !== null) {
            $query->where('id', '<', $cursor);
        }

        // Fetch one extra to detect next page
        $rows = $query->limit(self::RUNS_PER_PAGE + 1)->get();

        $hasMore = $rows->count() > self::RUNS_PER_PAGE;
        $records = $hasMore ? $rows->take(self::RUNS_PER_PAGE) : $rows;

        $nextCursor = $hasMore ? $records->last()?->id : null;

        return new self(
            records: $records,
            cursor: $cursor,
            nextCursor: $nextCursor,
        );
    }
}

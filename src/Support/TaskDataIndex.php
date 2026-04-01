<?php

namespace Melassy\LaravelMaintenanceTasks\Support;

use Melassy\LaravelMaintenanceTasks\Models\Run;

class TaskDataIndex
{
    public readonly string $category;

    public function __construct(
        public readonly string $name,
        public readonly ?Run $relatedRun,
    ) {
        $this->category = $this->resolveCategory();
    }

    private function resolveCategory(): string
    {
        if ($this->relatedRun === null) {
            return 'new';
        }

        if (in_array($this->relatedRun->status, RunStatusValidator::activeStatuses(), true)) {
            return 'active';
        }

        return 'completed';
    }

    /** Short display name (class basename). */
    public function displayName(): string
    {
        return class_basename($this->name);
    }
}

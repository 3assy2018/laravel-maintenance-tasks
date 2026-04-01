<?php

namespace Melassy\LaravelMaintenanceTasks\Support;

use Illuminate\Support\Facades\DB;
use Melassy\LaravelMaintenanceTasks\Models\Run;

class Ticker
{
    private int $ticksRecorded = 0;

    private float $lastPersistedAt;

    private float $jobStartedAt;

    public function __construct(
        private readonly Run $run,
        private readonly float $throttleDuration,
    ) {
        $this->lastPersistedAt = microtime(true);
        $this->jobStartedAt = microtime(true);
    }

    /**
     * Record one tick. Persists to DB if throttle duration has elapsed.
     */
    public function tick(): void
    {
        $this->ticksRecorded++;

        if ($this->shouldPersist()) {
            $this->persist();
        }
    }

    /**
     * Force-persist current tick count and time_running to the database.
     * Uses atomic increment to avoid read-modify-write races.
     */
    public function flush(): void
    {
        $this->persist();
    }

    public function getTicksRecorded(): int
    {
        return $this->ticksRecorded;
    }

    private function shouldPersist(): bool
    {
        return (microtime(true) - $this->lastPersistedAt) >= $this->throttleDuration;
    }

    private function persist(): void
    {
        if ($this->ticksRecorded === 0) {
            return;
        }

        $elapsed = microtime(true) - $this->jobStartedAt;

        // Atomic increment: UPDATE ... SET tick_count = tick_count + ?, time_running = ?
        // This avoids read-modify-write race with concurrent status updates.
        // We also increment lock_version atomically to keep optimistic locking in sync.
        DB::table($this->run->getTable())
            ->where('id', $this->run->id)
            ->update([
                'tick_count'   => DB::raw("tick_count + {$this->ticksRecorded}"),
                'time_running' => $elapsed,
                'lock_version' => DB::raw('lock_version + 1'),
                'updated_at'   => now(),
            ]);

        // Keep our local Run model in sync
        $this->run->tick_count += $this->ticksRecorded;
        $this->run->time_running = $elapsed;
        $this->run->lock_version += 1;
        $this->run->syncOriginal();

        $this->ticksRecorded = 0;
        $this->lastPersistedAt = microtime(true);
    }
}

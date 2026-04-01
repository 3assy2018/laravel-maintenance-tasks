<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

describe('maintenance-tasks:install command', function () {
    it('runs to completion outputting success message', function () {
        // Drop the table so artisan migrate can re-create it cleanly
        Schema::dropIfExists('maintenance_tasks_runs');

        $this->artisan('maintenance-tasks:install')
            ->expectsOutput('Maintenance Tasks installed successfully.')
            ->assertExitCode(0);
    });

    it('the migration table exists after TestCase setup', function () {
        // TestCase runs the migration directly; here we verify the table is present
        expect(Schema::hasTable('maintenance_tasks_runs'))->toBeTrue();
    });

    it('has the required columns', function () {
        $columns = Schema::getColumnListing('maintenance_tasks_runs');
        expect($columns)->toContain('id')
            ->toContain('task_name')
            ->toContain('status')
            ->toContain('cursor')
            ->toContain('cursor_is_json')
            ->toContain('tick_count')
            ->toContain('tick_total')
            ->toContain('time_running')
            ->toContain('started_at')
            ->toContain('ended_at')
            ->toContain('job_id')
            ->toContain('error_class')
            ->toContain('error_message')
            ->toContain('backtrace')
            ->toContain('arguments')
            ->toContain('metadata')
            ->toContain('lock_version');
    });
});

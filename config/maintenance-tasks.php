<?php

use Illuminate\Routing\Controller;

return [

    /*
    |--------------------------------------------------------------------------
    | Task Discovery Namespace
    |--------------------------------------------------------------------------
    | The namespace (and corresponding PSR-4 directory) where task classes live.
    */
    'tasks_namespace' => 'App\\Tasks\\Maintenance',

    /*
    |--------------------------------------------------------------------------
    | Queue Job Class
    |--------------------------------------------------------------------------
    | The job class used to execute maintenance tasks.
    */
    'job' => 'Melassy\\LaravelMaintenanceTasks\\Jobs\\MaintenanceTaskJob',

    /*
    |--------------------------------------------------------------------------
    | Parent Controller
    |--------------------------------------------------------------------------
    | Base controller class that web controllers extend.
    */
    'parent_controller' => Controller::class,

    /*
    |--------------------------------------------------------------------------
    | Route Path Prefix
    |--------------------------------------------------------------------------
    */
    'path' => 'maintenance-tasks',

    /*
    |--------------------------------------------------------------------------
    | Route Middleware
    |--------------------------------------------------------------------------
    */
    'middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Route Domain
    |--------------------------------------------------------------------------
    | Optional domain constraint for the routes. Null means no constraint.
    */
    'domain' => null,

    /*
    |--------------------------------------------------------------------------
    | Ticker Delay
    |--------------------------------------------------------------------------
    | Minimum seconds between progress writes to the database.
    */
    'ticker_delay' => 1,

    /*
    |--------------------------------------------------------------------------
    | Stuck Task Duration
    |--------------------------------------------------------------------------
    | Seconds after which a pausing/cancelling run is considered stuck.
    */
    'stuck_task_duration' => 300,

    /*
    |--------------------------------------------------------------------------
    | Status Reload Frequency
    |--------------------------------------------------------------------------
    | How often (in seconds) the job checks the database for pause/cancel.
    */
    'status_reload_frequency' => 1,

    /*
    |--------------------------------------------------------------------------
    | Max Job Runtime
    |--------------------------------------------------------------------------
    | Maximum seconds a job may run before re-enqueuing to avoid queue timeouts.
    */
    'max_job_runtime' => 300,

    /*
    |--------------------------------------------------------------------------
    | Storage Disk
    |--------------------------------------------------------------------------
    | The Laravel Storage disk for CSV file uploads. Null = default disk.
    */
    'storage_disk' => null,

    /*
    |--------------------------------------------------------------------------
    | Backtrace Cleaner
    |--------------------------------------------------------------------------
    | Class name or Closure to filter backtrace lines before persisting.
    */
    'backtrace_cleaner' => null,

    /*
    |--------------------------------------------------------------------------
    | Report Errors As Handled
    |--------------------------------------------------------------------------
    | When true, exceptions are reported as "handled" to the host exception handler.
    */
    'report_errors_as_handled' => true,

    /*
    |--------------------------------------------------------------------------
    | Serialize Cursors As JSON
    |--------------------------------------------------------------------------
    | When true, cursors are JSON-encoded and cursor_is_json is set to true.
    */
    'serialize_cursors_as_json' => false,

    /*
    |--------------------------------------------------------------------------
    | Metadata Callback
    |--------------------------------------------------------------------------
    | Optional Closure evaluated in controller context to attach metadata to runs.
    */
    'metadata' => null,

];

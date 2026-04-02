# Laravel Maintenance Tasks

[![Latest Version on Packagist](https://img.shields.io/packagist/v/melassy/laravel-maintenance-tasks.svg?style=flat-square)](https://packagist.org/packages/melassy/laravel-maintenance-tasks)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/melassy/laravel-maintenance-tasks/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/melassy/laravel-maintenance-tasks/actions?query=workflow%3Arun-tests+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/melassy/laravel-maintenance-tasks.svg?style=flat-square)](https://packagist.org/packages/melassy/laravel-maintenance-tasks)

A PHP/Laravel port of Shopify's [maintenance_tasks](https://github.com/Shopify/maintenance_tasks) Ruby on Rails gem.

Run long-running data migrations and maintenance operations safely on production — with pause, resume, cancel, progress tracking, and a built-in web UI.

---

## Features

- **Web UI** — Dashboard listing all tasks by status (active / new / completed), detail pages with real-time progress auto-refresh
- **5 collection strategies** — Eloquent queries, CSV file uploads, batched CSV, no-collection (single execution), custom generators
- **Pause / Resume / Cancel** — Signal the job mid-run; cursor is preserved so work resumes exactly where it left off
- **Task parameters** — Declare typed inputs with `#[TaskParameter]`, rendered as form fields in the UI, validated via `rules()`
- **Lifecycle callbacks** — `afterStart`, `afterPause`, `afterInterrupt`, `afterCancel`, `afterComplete`, `afterError`
- **Events** — `TaskEnqueued`, `TaskSucceeded`, `TaskPaused`, `TaskCancelled`, `TaskInterrupted`, `TaskErrored`
- **Throttling** — `throttleOn()` pauses iteration and re-enqueues with backoff when a condition is true
- **Error handling** — `reportOn()` and `rescueFrom()` for per-exception handling; full backtrace persisted
- **Artisan commands** — `maintenance-tasks:install`, `maintenance-tasks:list`, `maintenance-tasks:run`, `make:maintenance-task`
- **Code generation** — Scaffold task classes and companion test files from stubs

---

## Installation

```bash
composer require melassy/laravel-maintenance-tasks
php artisan maintenance-tasks:install
```

The install command publishes the config file, migration, and runs the migration automatically.

---

## Creating a Task

```bash
php artisan make:maintenance-task UpdateUserEmails
```

Edit the generated `app/Tasks/Maintenance/UpdateUserEmails.php`:

```php
namespace App\Tasks\Maintenance;

use App\Models\User;
use Melassy\LaravelMaintenanceTasks\Task;
use Melassy\LaravelMaintenanceTasks\TaskParameter;

class UpdateUserEmails extends Task
{
    #[TaskParameter(label: 'Domain suffix')]
    public string $domain = 'example.com';

    public function collection(): mixed
    {
        return User::query();
    }

    public function process(mixed $user): void
    {
        $user->update(['email' => str_replace('@old.com', "@{$this->domain}", $user->email)]);
    }
}
```

---

## Running Tasks

**Web UI**: visit `/maintenance-tasks` in your browser.

**CLI**:
```bash
php artisan maintenance-tasks:run "App\Tasks\Maintenance\UpdateUserEmails" --arguments=domain:new.com
```

**Programmatic**:
```php
use Melassy\LaravelMaintenanceTasks\Runner;

$run = Runner::run(
    name: UpdateUserEmails::class,
    arguments: ['domain' => 'new.com'],
);
```

---

## Collection Strategies

### Eloquent (default)
Return a query builder from `collection()`:
```php
public function collection(): mixed
{
    return User::where('active', true)->orderBy('id');
}

public function process(mixed $user): void { /* ... */ }
```

### CSV
```bash
php artisan make:maintenance-task ImportOrders --csv
```
```php
protected bool $csvCollection = true;

public function process(array $row): void
{
    Order::create(['ref' => $row['reference'], 'total' => $row['total']]);
}
```
Upload via CLI: `maintenance-tasks:run ImportOrders --csv=orders.csv`

### No-Collection
```bash
php artisan make:maintenance-task RebuildSearchIndex --no-collection
```
```php
protected bool $noCollection = true;

public function process(): void
{
    Artisan::call('search:reindex');
}
```

### Custom Generator
```php
public function enumeratorBuilder(?string $cursor): Generator
{
    $offset = $cursor ? (int) $cursor : 0;
    $batch  = DB::table('events')->offset($offset)->limit(500)->get();

    foreach ($batch as $i => $row) {
        yield [$row, (string) ($offset + $i + 1)];
    }
}
```

---

## Task Parameters

Declare typed inputs using the `#[TaskParameter]` attribute. Parameters are rendered as form fields in the web UI, validated before enqueuing, and injected into the task instance at runtime.

```php
use Melassy\LaravelMaintenanceTasks\TaskParameter;

class NotifyUsers extends Task
{
    #[TaskParameter(label: 'Email Domain')]
    public string $domain = 'example.com';

    #[TaskParameter(label: 'Dry Run?')]
    public bool $dryRun = false;

    #[TaskParameter(label: 'Max Batch Size')]
    public int $batchSize = 100;

    #[TaskParameter(label: 'API Secret', masked: true)]
    public string $apiSecret = '';

    public function collection(): mixed
    {
        return User::query();
    }

    public function process(mixed $user): void
    {
        if (! $this->dryRun) {
            // $this->domain, $this->batchSize, $this->apiSecret are available here
        }
    }
}
```

### Parameter Types → UI Inputs

| PHP type | UI input rendered |
|----------|-------------------|
| `string` | `<textarea>` |
| `int` / `float` | `<input type="number">` |
| `bool` | `<input type="checkbox">` |
| Validated with `in:a,b,c` rule | `<select>` dropdown |

### Parameter Validation

Use `rules()` to add Laravel validation rules for your parameters:

```php
public function rules(): array
{
    return [
        'domain'    => 'required|string',
        'batchSize' => 'required|integer|min:1|max:10000',
    ];
}
```

### Masked Parameters

Mark a parameter as `masked: true` to hide its value in the UI and logs (shown as `[FILTERED]`). Parameters named `password`, `token`, `secret`, `api_key`, or `api_token` are automatically masked regardless of the attribute setting.

### Running with Parameters

**Web UI**: fill in the form fields on the task detail page.

**CLI**:
```bash
php artisan maintenance-tasks:run "App\Tasks\Maintenance\NotifyUsers" \
    --arguments=domain:new.com \
    --arguments=batchSize:500 \
    --arguments=dryRun:true
```

**Programmatic**:
```php
Runner::run(
    name: NotifyUsers::class,
    arguments: ['domain' => 'new.com', 'batchSize' => 500, 'dryRun' => false],
);
```

---

## Error Handling

### reportOn — continue-on-error for specific exceptions

Log and skip specific exceptions without halting the entire task:

```php
protected static function boot(): void
{
    static::reportOn(SomeTransientException::class);
}
```

The exception is reported to Laravel's exception handler and the current item's tick is counted, then iteration continues with the next item.

### rescueFrom — custom exception handler

Handle specific exceptions inline and decide whether to continue:

```php
protected static function boot(): void
{
    static::rescueFrom(
        ApiRateLimitException::class,
        function (ApiRateLimitException $e): void {
            sleep(1); // back off briefly, then continue
        }
    );
}
```

### Errored runs

When an unhandled exception occurs, the run transitions to `errored` status with the exception class, message, and cleaned backtrace stored on the `Run` record. Errored runs can be **resumed** from the web UI or CLI, continuing from the cursor position where the error occurred.

---

## Throttling

Pause iteration when a condition is met and re-enqueue after a backoff:

```php
protected static function boot(): void
{
    static::throttleOn(fn () => Cache::get('db_overloaded'), backoff: 60);
}
```

---

## Lifecycle Callbacks

```php
protected static function boot(): void
{
    static::afterComplete(fn () => Notification::send(...));
    static::afterError(fn () => Log::error('task failed'));
}
```

---

## Events

Listen to task lifecycle events in a standard Laravel event listener:

```php
use Melassy\LaravelMaintenanceTasks\Events\TaskSucceeded;

class HandleTaskSucceeded
{
    public function handle(TaskSucceeded $event): void
    {
        Log::info("Task {$event->task_name} completed in {$event->time_running}s");
    }
}
```

Available events: `TaskEnqueued`, `TaskSucceeded`, `TaskPaused`, `TaskCancelled`, `TaskInterrupted`, `TaskErrored`.

---

## Advanced Options

### Progress total (`count()`)

Override `count()` to provide the total number of items upfront (enables the progress bar and ETA):

```php
public function count(): ?int
{
    return User::where('active', true)->count();
}
```

### Custom cursor columns (`cursorColumns()`)

By default, Eloquent tasks paginate by primary key. Override `cursorColumns()` to paginate by different columns:

```php
public function cursorColumns(): array
{
    return ['created_at', 'id']; // keyset pagination on created_at + id
}
```

### Batch size

Control how many records are loaded per DB query:

```php
protected int $collectionBatchSize = 100; // default: 100
```

For CSV tasks:
```php
protected int $csvBatchSize = 1; // 1 = row-by-row; >1 = batched (process receives array of rows)
```

---

## Configuration

After installation, edit `config/maintenance-tasks.php`:

```php
return [
    // Namespace where task classes live (PSR-4 mapped directory)
    'tasks_namespace' => 'App\\Tasks\\Maintenance',

    // URL prefix for the web UI
    'path' => 'maintenance-tasks',

    // Middleware applied to all web UI routes
    'middleware' => ['web', 'auth'],

    // Optional domain constraint for multi-tenant setups
    'domain' => null,

    // Minimum seconds between DB progress writes
    'ticker_delay' => 1,

    // Seconds before a pausing/cancelling run is considered stuck
    'stuck_task_duration' => 300,

    // Max seconds a single job execution may run before re-enqueuing
    'max_job_runtime' => 300,

    // Storage disk for CSV file uploads (null = default disk)
    'storage_disk' => null,

    // Attach metadata to every run (receives the HTTP Request)
    'metadata' => fn ($request) => ['user_id' => $request->user()?->id],
];
```

---

## Artisan Commands

| Command | Description |
|---------|-------------|
| `maintenance-tasks:install` | Publish config + migration and run migration |
| `maintenance-tasks:list` | List all discovered task classes |
| `maintenance-tasks:run {task}` | Enqueue a task (supports `--csv=` and `--arguments=key:value`) |
| `make:maintenance-task {name}` | Generate a task class (`--csv`, `--no-collection`) |

---

## Testing

```bash
composer test
```

---

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for recent changes.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- [mhassan](https://github.com/3assy2018)
- Inspired by [Shopify/maintenance_tasks](https://github.com/Shopify/maintenance_tasks)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.

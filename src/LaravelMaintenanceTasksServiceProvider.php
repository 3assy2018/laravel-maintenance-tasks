<?php

namespace Melassy\LaravelMaintenanceTasks;

use Illuminate\Support\Facades\Route;
use Melassy\LaravelMaintenanceTasks\Commands\InstallCommand;
use Melassy\LaravelMaintenanceTasks\Commands\ListTasksCommand;
use Melassy\LaravelMaintenanceTasks\Commands\MakeTaskCommand;
use Melassy\LaravelMaintenanceTasks\Commands\RunTaskCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class LaravelMaintenanceTasksServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-maintenance-tasks')
            ->hasConfigFile('maintenance-tasks')
            ->hasViews('maintenance-tasks')
            ->hasMigration('create_maintenance_tasks_table')
            ->hasCommands([
                InstallCommand::class,
                ListTasksCommand::class,
                RunTaskCommand::class,
                MakeTaskCommand::class,
            ]);
    }

    public function bootingPackage(): void
    {
        // Register routes with configurable prefix, middleware, and domain
        $routeOptions = [
            'prefix'     => LaravelMaintenanceTasks::path(),
            'middleware' => LaravelMaintenanceTasks::middleware(),
        ];

        $domain = LaravelMaintenanceTasks::domain();
        if ($domain !== null) {
            $routeOptions['domain'] = $domain;
        }

        Route::group($routeOptions, function () {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        });
    }
}

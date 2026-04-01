<?php

namespace Melassy\LaravelMaintenanceTasks;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Melassy\LaravelMaintenanceTasks\Commands\LaravelMaintenanceTasksCommand;

class LaravelMaintenanceTasksServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        /*
         * This class is a Package Service Provider
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('laravel-maintenance-tasks')
            ->hasConfigFile()
            ->hasViews()
            ->hasMigration('create_laravel_maintenance_tasks_table')
            ->hasCommand(LaravelMaintenanceTasksCommand::class);
    }
}

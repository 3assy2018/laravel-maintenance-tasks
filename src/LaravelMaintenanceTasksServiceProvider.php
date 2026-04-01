<?php

namespace Melassy\LaravelMaintenanceTasks;

use Melassy\LaravelMaintenanceTasks\Commands\InstallCommand;
use Melassy\LaravelMaintenanceTasks\Commands\LaravelMaintenanceTasksCommand;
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
            ->hasRoute('web')
            ->hasCommands([
                InstallCommand::class,
            ]);
    }
}

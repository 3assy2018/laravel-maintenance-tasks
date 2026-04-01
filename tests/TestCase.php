<?php

namespace Melassy\LaravelMaintenanceTasks\Tests;

use Illuminate\Database\Eloquent\Factories\Factory;
use Orchestra\Testbench\TestCase as Orchestra;
use Melassy\LaravelMaintenanceTasks\LaravelMaintenanceTasksServiceProvider;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Factory::guessFactoryNamesUsing(
            fn (string $modelName) => 'Melassy\\LaravelMaintenanceTasks\\Database\\Factories\\'.class_basename($modelName).'Factory'
        );
    }

    protected function getPackageProviders($app): array
    {
        return [
            LaravelMaintenanceTasksServiceProvider::class,
        ];
    }

    protected function defineDatabaseMigrations(): void
    {
        // Manually run the package migration stub (has .php.stub extension for publishing)
        $migration = include __DIR__.'/../database/migrations/create_maintenance_tasks_table.php.stub';
        $migration->up();
    }

    public function getEnvironmentSetUp($app): void
    {
        config()->set('database.default', 'testing');
        config()->set('database.connections.testing', [
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);

        // App key required by web middleware (session encryption)
        config()->set('app.key', 'base64:'.base64_encode(str_repeat('A', 32)));
    }
}

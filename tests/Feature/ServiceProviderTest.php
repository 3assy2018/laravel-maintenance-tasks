<?php

use Illuminate\Support\Facades\Route;

describe('ServiceProvider registration', function () {
    it('loads the maintenance-tasks config', function () {
        expect(config('maintenance-tasks.path'))->toBe('maintenance-tasks')
            ->and(config('maintenance-tasks.middleware'))->toBe(['web'])
            ->and(config('maintenance-tasks.job'))->toBeString();
    });

    it('registers the maintenance-tasks routes', function () {
        $routes = collect(Route::getRoutes())->map(fn ($r) => $r->getName())->filter()->values()->all();

        expect($routes)->toContain('maintenance-tasks.index')
            ->toContain('maintenance-tasks.show')
            ->toContain('maintenance-tasks.runs.store')
            ->toContain('maintenance-tasks.runs.pause')
            ->toContain('maintenance-tasks.runs.cancel')
            ->toContain('maintenance-tasks.runs.resume');
    });

    it('applies configured prefix to routes', function () {
        $indexRoute = Route::getRoutes()->getByName('maintenance-tasks.index');
        expect($indexRoute)->not->toBeNull();

        $prefix = config('maintenance-tasks.path', 'maintenance-tasks');
        expect($indexRoute->getPrefix())->toBe($prefix);
    });

    it('applies configured middleware to routes', function () {
        $indexRoute = Route::getRoutes()->getByName('maintenance-tasks.index');
        $configured = config('maintenance-tasks.middleware', ['web']);

        foreach ($configured as $mw) {
            expect($indexRoute->gatherMiddleware())->toContain($mw);
        }
    });

    it('registers artisan commands', function () {
        $commands = array_keys(Artisan::all());

        expect($commands)->toContain('maintenance-tasks:install')
            ->toContain('maintenance-tasks:list')
            ->toContain('maintenance-tasks:run')
            ->toContain('maintenance-tasks:make-task');
    });

    it('loads views under maintenance-tasks namespace', function () {
        // The view factory can resolve the namespace once views exist
        // For now, verify the namespace is registered by checking the view finder
        $finder = app('view')->getFinder();
        $hints  = $finder->getHints();

        expect($hints)->toHaveKey('maintenance-tasks');
    });
});

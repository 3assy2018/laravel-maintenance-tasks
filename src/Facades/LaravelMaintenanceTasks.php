<?php

namespace Melassy\LaravelMaintenanceTasks\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \Melassy\LaravelMaintenanceTasks\LaravelMaintenanceTasks
 */
class LaravelMaintenanceTasks extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Melassy\LaravelMaintenanceTasks\LaravelMaintenanceTasks::class;
    }
}

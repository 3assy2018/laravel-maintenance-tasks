<?php

use Illuminate\Support\Facades\Route;
use Melassy\LaravelMaintenanceTasks\Http\Controllers\RunController;
use Melassy\LaravelMaintenanceTasks\Http\Controllers\TaskController;

// Routes will be registered by the ServiceProvider with the configured prefix,
// middleware, and domain. This file defines the route actions only.

Route::get('/', [TaskController::class, 'index'])->name('maintenance-tasks.index');
Route::get('/{taskName}', [TaskController::class, 'show'])->name('maintenance-tasks.show');
Route::post('/{taskName}/runs', [RunController::class, 'store'])->name('maintenance-tasks.runs.store');
Route::post('/{taskName}/runs/{id}/pause', [RunController::class, 'pause'])->name('maintenance-tasks.runs.pause');
Route::post('/{taskName}/runs/{id}/cancel', [RunController::class, 'cancel'])->name('maintenance-tasks.runs.cancel');
Route::post('/{taskName}/runs/{id}/resume', [RunController::class, 'resume'])->name('maintenance-tasks.runs.resume');
Route::get('/{taskName}/runs/{id}/csv', [RunController::class, 'csvDownload'])->name('maintenance-tasks.runs.csv');
// Redirect: GET /runs back to task show page (matches gem behavior)
Route::get('/{taskName}/runs', fn ($taskName) => redirect()->route('maintenance-tasks.show', $taskName));

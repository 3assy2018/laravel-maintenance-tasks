<?php

describe('maintenance-tasks:list command', function () {
    it('outputs no tasks message when no tasks discovered', function () {
        // In test env, tasks_namespace points to non-existent dir — no tasks discovered
        config()->set('maintenance-tasks.tasks_namespace', 'App\\Tasks\\Nonexistent');

        $this->artisan('maintenance-tasks:list')
            ->expectsOutput('No maintenance tasks found.')
            ->assertExitCode(0);
    });

    it('exits with success code', function () {
        $this->artisan('maintenance-tasks:list')
            ->assertExitCode(0);
    });
});

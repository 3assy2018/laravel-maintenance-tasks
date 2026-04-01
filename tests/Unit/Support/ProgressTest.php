<?php

use Melassy\LaravelMaintenanceTasks\Support\Progress;

describe('Progress calculations', function () {
    it('is estimatable when tick_total is set and tick_count <= tick_total', function () {
        $progress = new Progress(tickCount: 50, tickTotal: 100);
        expect($progress->estimatable)->toBeTrue();
    });

    it('is not estimatable when tick_total is null', function () {
        $progress = new Progress(tickCount: 50, tickTotal: null);
        expect($progress->estimatable)->toBeFalse();
    });

    it('is not estimatable when tick_count > tick_total', function () {
        $progress = new Progress(tickCount: 150, tickTotal: 100);
        expect($progress->estimatable)->toBeFalse();
    });

    it('calculates percentage correctly', function () {
        $progress = new Progress(tickCount: 25, tickTotal: 100);
        expect($progress->percentage)->toBe(25.0);
    });

    it('returns null percentage when not estimatable', function () {
        $progress = new Progress(tickCount: 50, tickTotal: null);
        expect($progress->percentage)->toBeNull();
    });

    it('returns correct value when estimatable', function () {
        $progress = new Progress(tickCount: 50, tickTotal: 100);
        expect($progress->value)->toBe(50);
    });

    it('returns tick_count as value when not estimatable', function () {
        $progress = new Progress(tickCount: 50, tickTotal: null);
        expect($progress->value)->toBe(50);
    });

    it('returns tick_total as max when estimatable', function () {
        $progress = new Progress(tickCount: 50, tickTotal: 100);
        expect($progress->max)->toBe(100);
    });

    it('returns tick_count as max when not estimatable', function () {
        $progress = new Progress(tickCount: 50, tickTotal: null);
        expect($progress->max)->toBe(50);
    });

    it('detects overTotal', function () {
        $progress = new Progress(tickCount: 150, tickTotal: 100);
        expect($progress->overTotal)->toBeTrue();
    });

    it('is not overTotal when count equals total', function () {
        $progress = new Progress(tickCount: 100, tickTotal: 100);
        expect($progress->overTotal)->toBeFalse();
    });
});

describe('Progress text formatting', function () {
    it('formats text with count and total when estimatable', function () {
        $progress = new Progress(tickCount: 342, tickTotal: 1000);
        expect($progress->text)->toContain('342')
            ->toContain('1,000')
            ->toContain('34');
    });

    it('formats text with just count when not estimatable', function () {
        $progress = new Progress(tickCount: 50, tickTotal: null);
        expect($progress->text)->toContain('50');
    });
});

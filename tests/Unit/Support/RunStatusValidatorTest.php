<?php

use Melassy\LaravelMaintenanceTasks\Support\RunStatusValidator;

describe('RunStatusValidator valid transitions', function () {
    it('allows enqueued → running', function () {
        expect(RunStatusValidator::isValidTransition('enqueued', 'running'))->toBeTrue();
    });

    it('allows running → succeeded', function () {
        expect(RunStatusValidator::isValidTransition('running', 'succeeded'))->toBeTrue();
    });

    it('allows running → pausing', function () {
        expect(RunStatusValidator::isValidTransition('running', 'pausing'))->toBeTrue();
    });

    it('allows pausing → paused', function () {
        expect(RunStatusValidator::isValidTransition('pausing', 'paused'))->toBeTrue();
    });

    it('allows paused → enqueued (resume)', function () {
        expect(RunStatusValidator::isValidTransition('paused', 'enqueued'))->toBeTrue();
    });

    it('allows errored → enqueued (resume)', function () {
        expect(RunStatusValidator::isValidTransition('errored', 'enqueued'))->toBeTrue();
    });

    it('allows running → interrupted', function () {
        expect(RunStatusValidator::isValidTransition('running', 'interrupted'))->toBeTrue();
    });

    it('allows interrupted → running', function () {
        expect(RunStatusValidator::isValidTransition('interrupted', 'running'))->toBeTrue();
    });
});

describe('RunStatusValidator invalid transitions', function () {
    it('rejects enqueued → succeeded', function () {
        expect(RunStatusValidator::isValidTransition('enqueued', 'succeeded'))->toBeFalse();
    });

    it('rejects succeeded → running', function () {
        expect(RunStatusValidator::isValidTransition('succeeded', 'running'))->toBeFalse();
    });

    it('rejects cancelled → enqueued', function () {
        expect(RunStatusValidator::isValidTransition('cancelled', 'enqueued'))->toBeFalse();
    });
});

describe('RunStatusValidator assertValidTransition', function () {
    it('throws on invalid transition', function () {
        expect(fn () => RunStatusValidator::assertValidTransition('succeeded', 'running'))
            ->toThrow(\InvalidArgumentException::class);
    });

    it('does not throw on valid transition', function () {
        // Should complete without throwing
        RunStatusValidator::assertValidTransition('enqueued', 'running');
        expect(true)->toBeTrue();
    });
});

describe('RunStatusValidator status sets', function () {
    it('returns correct active statuses', function () {
        $active = RunStatusValidator::activeStatuses();
        expect($active)->toContain('enqueued')
            ->toContain('running')
            ->toContain('paused')
            ->toContain('interrupted')
            ->not->toContain('succeeded');
    });

    it('returns correct completed statuses', function () {
        $completed = RunStatusValidator::completedStatuses();
        expect($completed)->toContain('succeeded')
            ->toContain('errored')
            ->toContain('cancelled');
    });

    it('returns correct stopping statuses', function () {
        $stopping = RunStatusValidator::stoppingStatuses();
        expect($stopping)->toContain('pausing')
            ->toContain('cancelling')
            ->not->toContain('running');
    });

    it('returns correct stopped statuses', function () {
        $stopped = RunStatusValidator::stoppedStatuses();
        expect($stopped)->toContain('paused')
            ->toContain('cancelled')
            ->toContain('errored')
            ->toContain('succeeded')
            ->toContain('interrupted');
    });
});

describe('RunStatusValidator isValid', function () {
    it('returns true for valid statuses', function () {
        foreach (RunStatusValidator::STATUSES as $status) {
            expect(RunStatusValidator::isValid($status))->toBeTrue("Expected '{$status}' to be valid");
        }
    });

    it('returns false for invalid status', function () {
        expect(RunStatusValidator::isValid('unknown'))->toBeFalse();
        expect(RunStatusValidator::isValid(''))->toBeFalse();
        expect(RunStatusValidator::isValid('RUNNING'))->toBeFalse(); // case-sensitive
    });
});

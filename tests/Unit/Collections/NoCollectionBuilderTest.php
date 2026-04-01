<?php

use Melassy\LaravelMaintenanceTasks\Collections\NoCollectionBuilder;

describe('NoCollectionBuilder', function () {
    it('yields a single null item with null cursor', function () {
        $builder = new NoCollectionBuilder;

        $items = iterator_to_array($builder->enumerateItems(null));

        expect($items)->toHaveCount(1);
        expect($items[0])->toBe([null, null]);
    });

    it('yields a single item regardless of cursor value', function () {
        $builder = new NoCollectionBuilder;

        $items = iterator_to_array($builder->enumerateItems('some-cursor'));

        expect($items)->toHaveCount(1);
        expect($items[0][0])->toBeNull();
    });

    it('reports count of 1', function () {
        $builder = new NoCollectionBuilder;

        expect($builder->count())->toBe(1);
    });

    it('calls process exactly once when iterated', function () {
        $builder = new NoCollectionBuilder;
        $callCount = 0;

        foreach ($builder->enumerateItems(null) as [$item, $cursor]) {
            $callCount++;
            expect($item)->toBeNull();
        }

        expect($callCount)->toBe(1);
    });
});

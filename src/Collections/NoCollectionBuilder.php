<?php

namespace Melassy\LaravelMaintenanceTasks\Collections;

use Generator;

class NoCollectionBuilder implements CollectionStrategy
{
    /**
     * Yields a single null item with null cursor.
     * Used for single-execution tasks (no iteration).
     */
    public function enumerateItems(?string $cursor): Generator
    {
        yield [null, null];
    }

    public function count(): ?int
    {
        return 1;
    }
}

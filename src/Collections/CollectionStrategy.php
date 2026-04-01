<?php

namespace Melassy\LaravelMaintenanceTasks\Collections;

use Generator;

interface CollectionStrategy
{
    /**
     * Enumerate items starting from the given cursor.
     * Yields [$item, $cursor] pairs.
     */
    public function enumerateItems(?string $cursor): Generator;

    /**
     * Return total count of items, or null if not known.
     */
    public function count(): ?int;
}

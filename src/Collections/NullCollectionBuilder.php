<?php

namespace Melassy\LaravelMaintenanceTasks\Collections;

use Generator;
use LogicException;

class NullCollectionBuilder implements CollectionStrategy
{
    public function enumerateItems(?string $cursor): Generator
    {
        if (false) {
            yield; // satisfies Generator return type; never executed
        }

        throw new LogicException(
            'This task has no collection defined. Override collection() in your task class, '.
            'or set $csvCollection = true or $noCollection = true.'
        );
    }

    public function count(): ?int
    {
        return null;
    }
}

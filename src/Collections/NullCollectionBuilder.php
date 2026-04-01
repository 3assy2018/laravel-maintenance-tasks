<?php

namespace Melassy\LaravelMaintenanceTasks\Collections;

use Generator;
use LogicException;

class NullCollectionBuilder implements CollectionStrategy
{
    public function enumerateItems(?string $cursor): Generator
    {
        throw new LogicException(
            'This task has no collection defined. Override collection() in your task class, '.
            'or set $csvCollection = true or $noCollection = true.'
        );

        yield; // make this a Generator
    }

    public function count(): ?int
    {
        return null;
    }
}

<?php

namespace Melassy\LaravelMaintenanceTasks\Collections;

use Generator;

/**
 * Batches rows from a CSV stream into arrays of configurable size.
 * Cursor tracks the 1-based index of the last row in the last completed batch.
 */
class BatchCsvCollectionBuilder implements CollectionStrategy
{
    public function __construct(
        private readonly CsvCollectionBuilder $inner,
        private readonly int $batchSize,
    ) {}

    public function enumerateItems(?string $cursor): Generator
    {
        $batch         = [];
        $lastRowIndex  = null;

        foreach ($this->inner->enumerateItems($cursor) as [$row, $rowIndex]) {
            $batch[]      = $row;
            $lastRowIndex = $rowIndex;

            if (count($batch) >= $this->batchSize) {
                yield [$batch, $lastRowIndex];
                $batch = [];
            }
        }

        // Yield remaining rows as final partial batch
        if (! empty($batch)) {
            yield [$batch, $lastRowIndex];
        }
    }

    public function count(): ?int
    {
        $total = $this->inner->count();
        if ($total === null) {
            return null;
        }

        return (int) ceil($total / $this->batchSize);
    }
}

<?php

use Melassy\LaravelMaintenanceTasks\Collections\BatchCsvCollectionBuilder;
use Melassy\LaravelMaintenanceTasks\Collections\CsvCollectionBuilder;

function makeBatchStream(string $content): mixed
{
    $stream = fopen('php://memory', 'r+');
    fwrite($stream, $content);
    rewind($stream);
    return $stream;
}

describe('BatchCsvCollectionBuilder batched delivery', function () {
    it('batches rows into arrays of the configured size', function () {
        $csv    = "id\n1\n2\n3\n4\n5\n";
        $stream = makeBatchStream($csv);

        $builder = new BatchCsvCollectionBuilder(
            new CsvCollectionBuilder($stream),
            batchSize: 2
        );

        $batches = iterator_to_array($builder->enumerateItems(null), false);

        expect($batches)->toHaveCount(3)
            ->and($batches[0][0])->toHaveCount(2)
            ->and($batches[1][0])->toHaveCount(2)
            ->and($batches[2][0])->toHaveCount(1); // last partial batch
    });

    it('cursor tracks last row index of each batch', function () {
        $csv    = "n\na\nb\nc\nd\n";
        $stream = makeBatchStream($csv);

        $builder = new BatchCsvCollectionBuilder(
            new CsvCollectionBuilder($stream),
            batchSize: 2
        );

        $batches = iterator_to_array($builder->enumerateItems(null), false);

        // Batch 1 ends at row 2, batch 2 ends at row 4
        expect($batches[0][1])->toBe('2')
            ->and($batches[1][1])->toBe('4');
    });

    it('returns batch count based on total rows / batch size', function () {
        $csv    = "x\n1\n2\n3\n4\n5\n";
        $stream = makeBatchStream($csv);

        $builder = new BatchCsvCollectionBuilder(
            new CsvCollectionBuilder($stream),
            batchSize: 2
        );

        expect($builder->count())->toBe(3); // ceil(5/2)
    });

    it('handles batch size of 1 (one row per batch)', function () {
        $csv    = "v\nA\nB\n";
        $stream = makeBatchStream($csv);

        $builder = new BatchCsvCollectionBuilder(
            new CsvCollectionBuilder($stream),
            batchSize: 1
        );

        $batches = iterator_to_array($builder->enumerateItems(null), false);
        expect($batches)->toHaveCount(2)
            ->and($batches[0][0])->toHaveCount(1);
    });

    it('handles empty CSV', function () {
        $csv    = "header\n";
        $stream = makeBatchStream($csv);

        $builder = new BatchCsvCollectionBuilder(
            new CsvCollectionBuilder($stream),
            batchSize: 5
        );

        $batches = iterator_to_array($builder->enumerateItems(null), false);
        expect($batches)->toBeEmpty();
    });
});

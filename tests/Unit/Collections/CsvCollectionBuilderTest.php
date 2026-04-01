<?php

use Melassy\LaravelMaintenanceTasks\Collections\CsvCollectionBuilder;

function makeCsvStream(string $content): mixed
{
    $stream = fopen('php://memory', 'r+');
    fwrite($stream, $content);
    rewind($stream);
    return $stream;
}

describe('CsvCollectionBuilder row iteration', function () {
    it('yields all rows as associative arrays', function () {
        $csv    = "name,age\nAlice,30\nBob,25\n";
        $stream = makeCsvStream($csv);

        $builder = new CsvCollectionBuilder($stream);
        $results = iterator_to_array($builder->enumerateItems(null), false);

        expect($results)->toHaveCount(2)
            ->and($results[0][0])->toBe(['name' => 'Alice', 'age' => '30'])
            ->and($results[1][0])->toBe(['name' => 'Bob', 'age' => '25']);
    });

    it('yields 1-based row index as cursor', function () {
        $csv    = "a,b\nx,1\ny,2\nz,3\n";
        $stream = makeCsvStream($csv);

        $builder = new CsvCollectionBuilder($stream);
        $cursors = array_column(iterator_to_array($builder->enumerateItems(null), false), 1);

        expect($cursors)->toBe(['1', '2', '3']);
    });

    it('resumes from cursor (skips already-processed rows)', function () {
        $csv    = "col\nrow1\nrow2\nrow3\n";
        $stream = makeCsvStream($csv);

        $builder = new CsvCollectionBuilder($stream);
        $results = iterator_to_array($builder->enumerateItems('2'), false);

        // Should only yield row3 (cursor=2 means rows 1 and 2 already processed)
        expect($results)->toHaveCount(1)
            ->and($results[0][0])->toBe(['col' => 'row3'])
            ->and($results[0][1])->toBe('3');
    });

    it('returns row count excluding header', function () {
        $csv    = "h1,h2\na,b\nc,d\ne,f\n";
        $stream = makeCsvStream($csv);

        $builder = new CsvCollectionBuilder($stream);
        expect($builder->count())->toBe(3);
    });

    it('handles empty CSV (header only)', function () {
        $csv    = "name,age\n";
        $stream = makeCsvStream($csv);

        $builder = new CsvCollectionBuilder($stream);
        $results = iterator_to_array($builder->enumerateItems(null), false);

        expect($results)->toBeEmpty();
    });

    it('respects custom separator option', function () {
        $csv    = "a;b\n1;2\n";
        $stream = makeCsvStream($csv);

        $builder = new CsvCollectionBuilder($stream, ['separator' => ';']);
        $results = iterator_to_array($builder->enumerateItems(null), false);

        expect($results[0][0])->toBe(['a' => '1', 'b' => '2']);
    });
});

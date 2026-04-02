<?php

namespace Melassy\LaravelMaintenanceTasks\Collections;

use Generator;

/**
 * Iterates over a CSV resource stream row by row.
 * Cursor tracks the 1-based row index (header row = 0, first data row = 1).
 */
class CsvCollectionBuilder implements CollectionStrategy
{
    /**
     * @param  resource  $stream  An open CSV resource stream
     * @param  array  $options  fgetcsv options: separator, enclosure, escape
     */
    public function __construct(
        private readonly mixed $stream,
        private readonly array $options = [],
    ) {}

    public function enumerateItems(?string $cursor): Generator
    {
        $separator = $this->options['separator'] ?? ',';
        $enclosure = $this->options['enclosure'] ?? '"';
        $escape = $this->options['escape'] ?? '\\';

        // Rewind to beginning
        if (is_resource($this->stream)) {
            rewind($this->stream);
        }

        // Read and discard header row (row 0)
        $header = fgetcsv($this->stream, 0, $separator, $enclosure, $escape);
        if ($header === false) {
            return;
        }

        // Skip to cursor position (cursor = last processed row index, 1-based)
        $skipTo = $cursor !== null ? (int) $cursor : 0;
        $rowIndex = 0;

        while (($row = fgetcsv($this->stream, 0, $separator, $enclosure, $escape)) !== false) {
            $rowIndex++;

            if ($rowIndex <= $skipTo) {
                continue;
            }

            // Map row to associative array using header names
            // array_combine() throws ValueError in PHP 8 on length mismatch
            try {
                $associative = array_combine($header, $row);
            } catch (\ValueError) {
                // Column count mismatch — yield raw indexed array
                $associative = $row;
            }

            yield [$associative, (string) $rowIndex];
        }
    }

    public function count(): ?int
    {
        if (! is_resource($this->stream)) {
            return null;
        }

        rewind($this->stream);

        $count = 0;
        // Skip header
        fgetcsv($this->stream);

        while (fgetcsv($this->stream) !== false) {
            $count++;
        }

        rewind($this->stream);

        return $count;
    }
}

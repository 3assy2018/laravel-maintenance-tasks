<?php

namespace Melassy\LaravelMaintenanceTasks\Collections;

use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentCollectionBuilder implements CollectionStrategy
{
    private Builder $query;

    private int $batchSize;

    /** @var list<string> */
    private array $cursorColumns;

    public function __construct(
        Builder $query,
        int $batchSize = 100,
        ?array $cursorColumns = null,
    ) {
        $this->query = $query;
        $this->batchSize = $batchSize;
        $this->cursorColumns = $cursorColumns ?? $this->detectCursorColumns($query);
    }

    /**
     * Auto-detect cursor columns from the query's ORDER BY clauses.
     * Always appends the primary key for stable tie-breaking.
     * Falls back to primary key only if no ORDER BY is present or orders use raw expressions.
     */
    private function detectCursorColumns(Builder $query): array
    {
        $pk = $query->getModel()->getKeyName();
        $orders = $query->getQuery()->orders ?? [];
        $cols = [];

        foreach ($orders as $order) {
            // Skip raw expressions — cannot be used as cursor columns
            if (! isset($order['column']) || ! is_string($order['column'])) {
                continue;
            }
            // Strip table prefix (e.g. "manufacturers.title" → "title")
            $col = $order['column'];
            if (str_contains($col, '.')) {
                $col = substr($col, strrpos($col, '.') + 1);
            }
            $cols[] = $col;
        }

        // Always include PK as tie-breaker for stable pagination
        if (! in_array($pk, $cols, true)) {
            $cols[] = $pk;
        }

        return $cols ?: [$pk];
    }

    /**
     * Enumerate items using keyset pagination.
     * Yields [$item, $cursor] pairs where $cursor is the serialized keyset value.
     */
    public function enumerateItems(?string $cursor): Generator
    {
        $cursorValues = $this->decodeCursor($cursor);

        while (true) {
            $batch = $this->fetchBatch($cursorValues);

            if ($batch->isEmpty()) {
                return;
            }

            foreach ($batch as $item) {
                $newCursor = $this->encodeCursor($item);
                yield [$item, $newCursor];
                $cursorValues = $this->extractCursorValues($item);
            }

            // If the batch size is less than requested, we've reached the end
            if ($batch->count() < $this->batchSize) {
                return;
            }
        }
    }

    public function count(): ?int
    {
        return (int) $this->query->clone()->count();
    }

    private function fetchBatch(?array $cursorValues): Collection
    {
        // reorder() clears existing ORDER BY so cursor column ordering is canonical
        $query = $this->query->clone()->reorder();

        // Apply keyset pagination: WHERE (col1, col2) > (val1, val2)
        if (! empty($cursorValues)) {
            $query = $this->applyKeysetCondition($query, $cursorValues);
        }

        // Apply cursor column ordering
        foreach ($this->cursorColumns as $column) {
            $query->orderBy($column);
        }

        return $query->limit($this->batchSize)->get();
    }

    /**
     * Apply keyset WHERE clause: WHERE col > cursor_val (simple single-column case)
     * or WHERE (col1, col2) > (val1, val2) for composite cursors.
     */
    private function applyKeysetCondition(Builder $query, array $cursorValues): Builder
    {
        if (count($this->cursorColumns) === 1) {
            $col = $this->cursorColumns[0];
            $val = $cursorValues[0] ?? null;

            if ($val !== null) {
                $query->where($col, '>', $val);
            }
        } else {
            // Multi-column keyset: WHERE (col1 > val1) OR (col1 = val1 AND col2 > val2)
            $query->where(function ($q) use ($cursorValues) {
                for ($i = 0; $i < count($this->cursorColumns); $i++) {
                    $q->orWhere(function ($orQ) use ($cursorValues, $i) {
                        // All previous columns equal
                        for ($j = 0; $j < $i; $j++) {
                            $orQ->where($this->cursorColumns[$j], '=', $cursorValues[$j] ?? null);
                        }
                        // Current column greater
                        $orQ->where($this->cursorColumns[$i], '>', $cursorValues[$i] ?? null);
                    });
                }
            });
        }

        return $query;
    }

    private function encodeCursor($item): string
    {
        $values = $this->extractCursorValues($item);

        return count($values) === 1
            ? (string) $values[0]
            : json_encode($values);
    }

    private function decodeCursor(?string $cursor): ?array
    {
        if ($cursor === null) {
            return null;
        }

        if (count($this->cursorColumns) === 1) {
            return [$cursor];
        }

        $decoded = json_decode($cursor, true);

        return is_array($decoded) ? $decoded : [$cursor];
    }

    private function extractCursorValues($item): array
    {
        return array_map(fn ($col) => $item->{$col}, $this->cursorColumns);
    }
}

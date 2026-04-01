<?php

namespace Melassy\LaravelMaintenanceTasks\Support;

use Melassy\LaravelMaintenanceTasks\Models\Run;

class Progress
{
    public readonly bool $estimatable;

    public readonly bool $overTotal;

    public readonly ?float $percentage;

    public readonly ?int $value;

    public readonly ?int $max;

    public readonly string $text;

    public function __construct(
        public readonly int $tickCount,
        public readonly ?int $tickTotal,
    ) {
        $this->estimatable = $tickTotal !== null && $tickTotal > 0 && $tickCount <= $tickTotal;
        $this->overTotal = $tickTotal !== null && $tickCount > $tickTotal;

        if ($this->estimatable) {
            $this->percentage = ($tickCount / $tickTotal) * 100;
            $this->value = $tickCount;
            $this->max = $tickTotal;
        } else {
            $this->percentage = null;
            $this->value = $tickCount;
            $this->max = $tickCount;
        }

        $this->text = $this->formatText();
    }

    public static function fromRun(Run $run): self
    {
        return new self(
            tickCount: $run->tick_count,
            tickTotal: $run->tick_total,
        );
    }

    private function formatText(): string
    {
        if ($this->estimatable && $this->tickTotal !== null) {
            $countFormatted = number_format($this->tickCount);
            $totalFormatted = number_format($this->tickTotal);
            $pct = number_format($this->percentage ?? 0, 0);

            return "{$countFormatted} / {$totalFormatted} ({$pct}%)";
        }

        return number_format($this->tickCount).' processed';
    }
}

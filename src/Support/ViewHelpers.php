<?php

namespace Melassy\LaravelMaintenanceTasks\Support;

use Carbon\Carbon;
use Illuminate\Validation\Rules\In;
use Melassy\LaravelMaintenanceTasks\Task;

class ViewHelpers
{
    /**
     * Return a human-readable duration string (e.g. "1 hour 23 minutes").
     */
    public static function timeRunningInWords(float $seconds): string
    {
        if ($seconds < 1) {
            return 'less than a second';
        }

        $total   = (int) round($seconds);
        $hours   = intdiv($total, 3600);
        $minutes = intdiv($total % 3600, 60);
        $secs    = $total % 60;

        $parts = [];

        if ($hours > 0) {
            $parts[] = $hours.' '.($hours === 1 ? 'hour' : 'hours');
        }

        if ($minutes > 0) {
            $parts[] = $minutes.' '.($minutes === 1 ? 'minute' : 'minutes');
        }

        if ($secs > 0 && $hours === 0) {
            $parts[] = $secs.' '.($secs === 1 ? 'second' : 'seconds');
        }

        return implode(' ', $parts) ?: 'less than a second';
    }

    /**
     * Return an HTML <time> element with relative timestamp and ISO 8601 title.
     */
    public static function timeAgo(Carbon $datetime): string
    {
        $iso  = e($datetime->toIso8601String());
        $text = e($datetime->diffForHumans());

        return "<time datetime=\"{$iso}\" title=\"{$iso}\">{$text}</time>";
    }

    /**
     * Format a backtrace array as an HTML string.
     */
    public static function formatBacktrace(array $backtrace): string
    {
        $lines = array_map(function (array|string $frame) {
            if (is_string($frame)) {
                return '<span>'.e($frame).'</span>';
            }

            $file = $frame['file'] ?? '(unknown)';
            $line = isset($frame['line']) ? ':'.$frame['line'] : '';
            $fn   = isset($frame['function']) ? ' in '.$frame['function'] : '';
            $cls  = isset($frame['class']) ? $frame['class'].($frame['type'] ?? '::') : '';

            return '<span>'.e($file.$line).' &mdash; '.e($cls.$fn).'</span>';
        }, $backtrace);

        return implode('<br>', $lines);
    }

    /**
     * Resolve inclusion values for a parameter from the task's validation rules.
     * Returns a list of options for a <select> element, or null if not an inclusion rule.
     *
     * @return list<string>|null
     */
    public static function resolveInclusionValues(Task $task, string $parameterName): ?array
    {
        $rules = $task->rules()[$parameterName] ?? null;
        if ($rules === null) {
            return null;
        }

        // Normalize rules to array
        if (is_string($rules)) {
            $rules = explode('|', $rules);
        }

        foreach ($rules as $rule) {
            if ($rule instanceof In) {
                // Laravel Rule::in() object
                $reflection = new \ReflectionClass($rule);
                // Try to get values via toString or internal property
                if (method_exists($rule, '__toString')) {
                    $str  = (string) $rule;
                    $vals = static::parseInRuleString($str);
                    if ($vals !== null) {
                        return $vals;
                    }
                }
                // Reflection fallback
                try {
                    $prop = $reflection->getProperty('values');
                    $prop->setAccessible(true);
                    return array_values(array_map('strval', $prop->getValue($rule)));
                } catch (\Throwable) {}
            }

            if (is_string($rule) && str_starts_with($rule, 'in:')) {
                return explode(',', substr($rule, 3));
            }
        }

        return null;
    }

    /**
     * Check if a parameter has a `required` validation rule.
     */
    public static function attributeRequired(Task $task, string $parameterName): bool
    {
        $rules = $task->rules()[$parameterName] ?? null;
        if ($rules === null) {
            return false;
        }

        if (is_string($rules)) {
            $rules = explode('|', $rules);
        }

        foreach ($rules as $rule) {
            if ($rule === 'required') {
                return true;
            }
        }

        return false;
    }

    private static function parseInRuleString(string $str): ?array
    {
        // "in:a,b,c" format
        if (str_starts_with($str, 'in:')) {
            return explode(',', substr($str, 3));
        }

        return null;
    }
}

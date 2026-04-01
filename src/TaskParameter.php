<?php

namespace Melassy\LaravelMaintenanceTasks;

use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY)]
class TaskParameter
{
    public function __construct(
        public readonly ?string $label = null,
        public readonly bool $masked = false,
    ) {}
}

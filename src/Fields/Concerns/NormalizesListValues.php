<?php

namespace Aerni\LivewireForms\Fields\Concerns;

trait NormalizesListValues
{
    protected function normalizeValue(mixed $value): mixed
    {
        return $this->normalizeListValue($value);
    }

    protected function normalizeListValue(mixed $value): mixed
    {
        return is_array($value) ? array_values($value) : ($value ?? []);
    }
}

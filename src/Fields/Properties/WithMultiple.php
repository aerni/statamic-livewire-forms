<?php

namespace Aerni\LivewireForms\Fields\Properties;

use Aerni\LivewireForms\Fields\Concerns\NormalizesListValues;

trait WithMultiple
{
    use NormalizesListValues;

    protected function multipleProperty(?bool $multiple = null): bool
    {
        return $multiple ?? (bool) $this->field->get('multiple');
    }

    protected function normalizeValue(mixed $value): mixed
    {
        return $this->multiple ? $this->normalizeListValue($value) : $value;
    }
}

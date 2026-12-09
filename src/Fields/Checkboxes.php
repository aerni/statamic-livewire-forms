<?php

namespace Aerni\LivewireForms\Fields;

use Aerni\LivewireForms\Fields\Concerns\NormalizesListValues;
use Aerni\LivewireForms\Fields\Properties\WithInline;
use Aerni\LivewireForms\Fields\Properties\WithOptions;

class Checkboxes extends Field
{
    use NormalizesListValues;
    use WithInline;
    use WithOptions;

    protected string $view = 'checkboxes';

    protected function defaultProperty(mixed $default = null): array
    {
        return collect($this->options)
            ->only($default ?? $this->field->defaultValue() ?? [])
            ->keys()
            ->toArray();
    }
}

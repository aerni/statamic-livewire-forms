<?php

namespace Aerni\LivewireForms\Fields;

use Aerni\LivewireForms\Fields\Properties\WithAutocomplete;
use Statamic\Facades\Dictionary;

class Currency extends Field
{
    use WithAutocomplete;

    protected string $view = 'currency';

    protected function decimalPlacesProperty(): int
    {
        return Dictionary::find('currencies')->get($this->currency_code)->extra()['decimals'];
    }

    protected function stepProperty(): float
    {
        return 1 / (10 ** $this->decimal_places);
    }

    protected function inputModeProperty(): string
    {
        return $this->decimal_places === 0 ? 'numeric' : 'decimal';
    }

    protected function placeholderProperty(): string
    {
        return number_format(0, $this->decimal_places, '.', '');
    }

    protected function rulesProperty(string|array|null $rules = null): array
    {
        $rules = parent::rulesProperty($rules);
        $decimals = $this->decimal_places;

        $rules[$this->key][] = $decimals === 0 ? 'decimal:0' : "decimal:0,{$decimals}";

        return $rules;
    }
}

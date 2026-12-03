<?php

namespace Aerni\LivewireForms\Fields;

use Statamic\Rules\TimeFieldtype;

class TimePicker extends Field
{
    protected string $view = 'time_picker';

    protected function inputTypeProperty(): string
    {
        return 'time';
    }

    /**
     * Statamic's TimeFieldtype rule object can't be serialized by Livewire,
     * which is why we swap it out for the equivalent string-based rule.
     */
    protected function rulesProperty(string|array|null $rules = null): array
    {
        return collect(parent::rulesProperty($rules))
            ->map(fn ($rules) => collect($rules)
                ->map(fn ($rule) => $rule instanceof TimeFieldtype ? 'date_format:H:i' : $rule)
                ->all())
            ->all();
    }
}

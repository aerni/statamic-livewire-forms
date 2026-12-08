<?php

namespace Aerni\LivewireForms\Fields;

use Aerni\LivewireForms\Fields\Concerns\HandlesProperties;
use Aerni\LivewireForms\Fields\Concerns\WithDefaultProperties;
use Aerni\LivewireForms\Form\Section;
use Illuminate\Contracts\Support\Arrayable;
use Livewire\Livewire;
use Statamic\Fields\Field as FormField;
use Statamic\Support\Traits\FluentlyGetsAndSets;

abstract class Field implements Arrayable
{
    use FluentlyGetsAndSets;
    use HandlesProperties;
    use WithDefaultProperties;

    protected mixed $value = null;

    public function __construct(protected FormField $field)
    {
        //
    }

    public static function make(FormField $field): self
    {
        return new static($field);
    }

    public function validationAttributes(): array
    {
        return [$this->key => $this->display];
    }

    public function value(mixed $value = null): mixed
    {
        return $this->fluentlyGetOrSet('value')
            ->getter(fn ($value) => $this->normalizeValue($value ?? $this->default))
            ->args(func_get_args());
    }

    public function resetValue(): self
    {
        $this->value = $this->default;

        return $this;
    }

    public function path(): string
    {
        return implode('.', $this->field->handlePath());
    }

    public function toArray(): array
    {
        return [
            'handle' => $this->field->handle(),
            'sectionNumber' => $this->sectionNumber(),
            'config' => $this->field->config(),
            'properties' => $this->properties(),
            'value' => $this->value(),
        ];
    }

    protected function hiddenProperty(): bool
    {
        return $this->type === 'hidden' || $this->field->get('hidden');
    }

    protected function sectionNumber(): ?int
    {
        return Livewire::current()->sections
            ->firstWhere(fn (Section $section) => in_array($this->handle, $section->fields, true))
            ?->number(); // Nullable because the honeypot is added outside the blueprint, so it has no section number.
    }

    protected function normalizeValue(mixed $value): mixed
    {
        return $value;
    }
}

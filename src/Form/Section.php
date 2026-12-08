<?php

namespace Aerni\LivewireForms\Form;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Statamic\Fields\Section as BlueprintSection;

class Section
{
    public function __construct(
        protected int $number,
        public array $fields,
        public ?string $display,
        public ?string $instructions,
    ) {}

    public static function fromBlueprintSection(BlueprintSection $section, int $number): self
    {
        return new self(
            number: $number,
            fields: $section->fields()->all()->keys()->all(),
            display: $section->display(),
            instructions: $section->instructions(),
        );
    }

    public function number(): int
    {
        return $this->number;
    }

    public function handle(): string
    {
        return Str::snake($this->display ?? $this->number);
    }

    public function id(): string
    {
        return Livewire::current()->getId().'-section-'.$this->number;
    }

    public function display(): ?string
    {
        return __($this->display);
    }

    public function instructions(): ?string
    {
        return __($this->instructions);
    }

    public function fields(): Collection
    {
        return Livewire::current()->fields
            ->intersectByKeys(array_flip($this->fields))
            ->filter(fn ($field) => $field->type !== 'hidden' && ! $field->hidden);
    }
}

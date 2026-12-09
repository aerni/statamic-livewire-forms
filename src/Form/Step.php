<?php

namespace Aerni\LivewireForms\Form;

use Aerni\LivewireForms\Enums\StepStatus;
use Aerni\LivewireForms\Fields\Field;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Statamic\Fields\Tab;

class Step
{
    public StepStatus $status = StepStatus::Next;

    public function __construct(
        protected int $number,
        protected Collection $sections,
        protected ?string $display,
        protected ?string $instructions,
    ) {}

    public static function fromPage(Tab $page, int $number, Collection $sections): self
    {
        return new self(
            number: $number,
            sections: $sections,
            display: $page->display(),
            instructions: $page->instructions(),
        );
    }

    public static function fromSection(Section $section): self
    {
        return new self(
            number: $section->number(),
            sections: collect([$section]),
            display: $section->display,
            instructions: null,
        );
    }

    public function number(): int
    {
        return $this->number;
    }

    public function id(): string
    {
        return Livewire::current()->getId().'-step-'.$this->number;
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
        return $this->sections
            ->map(fn (Section $section) => $section->fields())
            ->collapseWithKeys();
    }

    public function sections(): Collection
    {
        return $this->sections;
    }

    public function isPrevious(): bool
    {
        return $this->status === StepStatus::Previous;
    }

    public function isCurrent(): bool
    {
        return $this->status === StepStatus::Current;
    }

    public function isNext(): bool
    {
        return $this->status === StepStatus::Next;
    }

    public function isInvisible(): bool
    {
        return $this->status === StepStatus::Invisible;
    }

    public function show(): string
    {
        return "showStep({$this->number})";
    }

    public function hasErrors(): bool
    {
        return Livewire::current()
            ->getErrorBag()
            ->hasAny($this->fields()->map->key()->all());
    }

    public function resetErrorBag(): void
    {
        $component = Livewire::current();
        $errors = $component->getErrorBag()->getMessages() + $component->stepErrors;
        $patterns = $this->fields()->flatMap(fn (Field $field) => [$field->key, "{$field->key}.*"])->all();
        $keys = array_filter(array_keys($errors), fn (string $key) => Str::is($patterns, $key));

        $component->resetStepErrorBag($keys);
    }

    public function validate(): void
    {
        $rules = $this->fields()
            ->mapWithKeys(fn (Field $field) => $field->rules())
            ->toArray();

        if (empty($rules)) {
            return;
        }

        Livewire::current()->validate($rules);

        /*
        * The error bag is reset when the validation of a step passes.
        * This leads to error messages of other steps being reset as well.
        * To prevent this, we restore the previous error bag.
        */
        $this->resetErrorBag();
    }
}

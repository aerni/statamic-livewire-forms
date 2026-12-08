<?php

namespace Aerni\LivewireForms\Livewire\Concerns;

use Aerni\LivewireForms\Form\Step;
use Illuminate\Support\Collection;

trait HandlesValues
{
    use WithFileUploads;

    public array $submittableFields = [];

    /**
     * Include all fields for a basic form. For a wizard, include active steps,
     * steps containing only permanently hidden fields, and the honeypot.
     */
    protected function fieldsInSubmissionScope(): Collection
    {
        if (! $this->isWizardForm()) {
            return $this->fields;
        }

        $fieldHandles = $this->steps
            ->filter(fn (Step $step) => ! $step->isInvisible() || $step->fields()->isEmpty())
            ->flatMap->sections()
            ->flatMap->fields
            ->push($this->honeypot->handle)
            ->all();

        return $this->fields->only($fieldHandles);
    }

    protected function submittableValues(): Collection
    {
        return $this->submittableFieldValues($this->fieldsInSubmissionScope());
    }

    protected function submittableFieldValues(Collection $fields): Collection
    {
        return $fields
            ->filter(fn ($field, $handle) => $this->submittableFields[$handle])
            ->map(fn ($field, $handle) => $this->submittableValue($field->value(), $this->submittableFields[$handle]));
    }

    protected function submittableValue(mixed $value, mixed $submittable): mixed
    {
        /* A non-group field has no children, so its value stays as it is. */
        if (! is_array($value) || ! is_array($submittable)) {
            return $value;
        }

        /* An included group lists each child. A missing child stays, and false drops it. */
        return collect($value)
            ->filter(fn ($child, $handle) => ($submittable[$handle] ?? true) !== false)
            ->map(fn ($child, $handle) => $this->submittableValue($child, $submittable[$handle] ?? true))
            ->all();
    }

    protected function resetValues(): void
    {
        $this->fields->each(fn ($field) => $field->resetValue());
    }

    protected function get(string $key): mixed
    {
        return $this->fields->get($key)->value();
    }

    protected function set(string $key, mixed $value): self
    {
        $this->fields->get($key)->value($value);

        return $this;
    }
}

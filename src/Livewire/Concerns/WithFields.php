<?php

namespace Aerni\LivewireForms\Livewire\Concerns;

use Aerni\LivewireForms\Exceptions\FormHasNoFieldsException;
use Aerni\LivewireForms\Fields\Captcha;
use Aerni\LivewireForms\Fields\Field;
use Aerni\LivewireForms\Fields\Honeypot;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Statamic\Fields\Field as StatamicField;

trait WithFields
{
    use HandlesValues;
    use WithModels;

    public Collection $fields;

    public function mountWithFields(): void
    {
        $this->fields = $this->fields();

        $this->mountedFields($this->fields);
    }

    public function mountedFields(Collection $fields): void
    {
        //
    }

    public function updatedFields(mixed $value, string $key): void
    {
        /**
         * When handling array fields like checkboxes, the $key can look like "services.value.0".
         * This can cause issues with validation, since it targets a specific item instead of the whole array.
         * The following code fixes this by pointing the $key to the full array "services.value" instead.
         *
         * Nested property paths like "items.value.0.amount" must keep their concrete key so that
         * validateOnly can clear that specific error. We only strip a trailing numeric index, which
         * also handles checkboxes nested inside grids ("items.value.0.options.1" → "items.value.0.options").
         */
        $key = $this->realtimeValidationKey($key);

        $this->validateOnly($key);

        /**
         * Explicitly forget the errors of this field after validation has passed
         * so that we don't restore them in some edge case scenarios.
         */
        if ($this->isWizardForm()) {
            $this->resetStepErrorBag($key);
        }
    }

    protected function realtimeValidationKey(string $key): string
    {
        $parts = str($key)->explode('.');

        if (is_numeric($parts->last())) {
            $parts = $parts->slice(0, -1);
        }

        return $parts->prepend('fields')->join('.');
    }

    protected function fields(): Collection
    {
        $honeypot = Honeypot::make(new StatamicField($this->form->honeypot(), []));

        throw_if($this->form->fields()->isEmpty(), new FormHasNoFieldsException($this->handle));

        $formFields = $this->form->formFields()->fields();

        return $this->form->fields()
            ->each(fn (StatamicField $field) => $field->setFormField($formFields->get($field->handle())))
            ->map(fn (StatamicField $field) => $this->makeFieldFromModel($field))
            ->put($honeypot->handle, $honeypot);
    }

    protected function makeFieldFromModel(StatamicField $field): Field
    {
        $fieldtype = $field->fieldtype()::class;
        $formFieldtype = $field->formField()?->fieldtype();

        $class = $this->models()->get(implode('.', $field->handlePath()))
            ?? ($formFieldtype ? $this->models()->get($formFieldtype::class) : null)
            ?? $this->legacyFieldModel($field)
            ?? $this->models()->get($fieldtype);

        return $class
            ? $class::make($field)
            : throw new \Exception("The field model binding for fieldtype [{$fieldtype}] cannot be found.");
    }

    /**
     * Legacy support: An imported fieldset or a nested upload can still use a normal blueprint field.
     * It takes the model of the form field Statamic renders that type with.
     */
    protected function legacyFieldModel(StatamicField $field): ?string
    {
        $formFieldtype = match ($field->fieldtype()::class) {
            \Statamic\Fieldtypes\Assets\Assets::class, \Statamic\Fieldtypes\Files::class => \Statamic\Forms\Fieldtypes\Upload::class,
            \Statamic\Fieldtypes\Integer::class => \Statamic\Forms\Fieldtypes\Number::class,
            \Statamic\Fieldtypes\Radio::class => \Statamic\Forms\Fieldtypes\MultiChoice::class,
            \Statamic\Fieldtypes\Select::class => \Statamic\Forms\Fieldtypes\Dropdown::class,
            \Statamic\Fieldtypes\Text::class => \Statamic\Forms\Fieldtypes\ShortAnswer::class,
            \Statamic\Fieldtypes\Textarea::class => \Statamic\Forms\Fieldtypes\LongAnswer::class,
            default => null,
        };

        return $this->models()->get($formFieldtype);
    }

    #[Computed]
    public function honeypot(): Honeypot
    {
        return $this->fields->whereInstanceOf(Honeypot::class)->first();
    }

    protected function captcha(): ?Captcha
    {
        return $this->fields->whereInstanceOf(Captcha::class)->first();
    }
}

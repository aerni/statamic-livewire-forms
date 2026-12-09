<?php

namespace Aerni\LivewireForms\Livewire\Concerns;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Validation\Validator;
use Livewire\Attributes\Locked;

trait HandlesValidation
{
    #[Locked]
    public array $stepErrors = [];

    protected function prepareForValidation($attributes)
    {
        $this->clearStepErrorsForExcludedFields();

        $callback = $this->withValidatorCallback;

        $this->withValidator(function (Validator $validator) use ($callback): void {
            $fields = collect($validator->getValue('fields'));
            $validator->setValue('fields', $this->fieldValidationValues($fields));

            if ($callback) {
                $callback($validator);
            }

            if ($this->isWizardForm()) {
                $validator->after($this->preserveStepErrors(...));
            }
        });

        return parent::prepareForValidation($attributes);
    }

    private function fieldValidationValues(Collection $fields): array
    {
        // Omit excluded values so the 'sometimes' rule skips them.
        return $fields
            ->intersectByKeys($this->fieldsInSubmissionScope())
            ->filter(fn ($field, $handle) => $this->submittableFields[$handle])
            ->map(fn ($field, $handle) => [
                ...$field,
                'value' => $this->submittableValue($field['value'], $this->submittableFields[$handle]),
            ])
            ->all();
    }

    /**
     * Store errors from this validation run and restore errors from other steps
     * when the active step fails validation.
     */
    private function preserveStepErrors(Validator $validator): void
    {
        $errors = $validator->errors();
        $this->stepErrors = array_merge($this->stepErrors, $errors->messages());

        $step = $this->steps->first(fn ($step) => $step->isCurrent());

        if ($step && $errors->hasAny($step->fields()->map->key()->all())) {
            $errors->merge(array_diff_key($this->stepErrors, $errors->messages()));
        }
    }

    public function updatedSubmittableFields(): void
    {
        $this->clearStepErrorsForExcludedFields();
    }

    protected function clearStepErrorsForExcludedFields(): void
    {
        if (! $this->isWizardForm() || $this->stepErrors === []) {
            return;
        }

        $wizardFields = $this->fieldsInSubmissionScope();
        $errorsToClear = [];

        foreach (array_keys($this->stepErrors) as $key) {
            $segments = explode('.', $key);
            [$scope, $field] = array_pad($segments, 2, '');

            if ($scope !== 'fields') {
                continue;
            }

            if (! $wizardFields->has($field) || $this->fieldValueIsExcluded($field, array_slice($segments, 3))) {
                $errorsToClear[] = $key;
            }
        }

        if ($errorsToClear !== []) {
            $this->resetStepErrorBag($errorsToClear);
        }
    }

    private function fieldValueIsExcluded(string $field, array $nestedPath): bool
    {
        $eligibility = $this->submittableFields[$field] ?? true;

        // An excluded group makes all of its descendants ineligible too.
        foreach ($nestedPath as $handle) {
            if (! is_array($eligibility)) {
                break;
            }

            $eligibility = $eligibility[$handle] ?? true;
        }

        return $eligibility === false;
    }

    public function resetStepErrorBag(string|array $keys): void
    {
        Arr::forget($this->stepErrors, $keys);

        $errors = $this->getErrorBag()->getMessages() + $this->stepErrors;

        $this->setErrorBag(Arr::except($errors, $keys));
    }

    protected function rules(): array
    {
        return $this->fieldsInSubmissionScope()
            ->mapWithKeys(fn ($field) => $field->rules())
            ->toArray();
    }

    protected function validationAttributes(): array
    {
        return $this->fields
            ->mapWithKeys(fn ($field) => $field->validationAttributes())
            ->toArray();
    }
}

<?php

namespace Aerni\LivewireForms\Livewire\Concerns;

use Illuminate\Support\Collection;
use Illuminate\Validation\Validator;

trait HandlesValidation
{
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

    public function updatedSubmittableFields(): void
    {
        $this->clearStepErrorsForExcludedFields();
    }

    protected function clearStepErrorsForExcludedFields(): void
    {
        if (! $this->isWizardForm() || $this->getErrorBag()->isEmpty()) {
            return;
        }

        $wizardFields = $this->fieldsInSubmissionScope();
        $errorsToClear = [];

        foreach ($this->getErrorBag()->keys() as $key) {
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
        $errors = $this->getErrorBag();

        foreach ((array) $keys as $key) {
            $errors->forget($key);
        }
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

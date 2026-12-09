<?php

namespace Aerni\LivewireForms\Fields\Properties;

use Illuminate\Support\Str;
use Statamic\Fields\Validator;

trait WithRules
{
    protected function rulesProperty(string|array|null $rules = null): array
    {
        $rules = is_null($rules)
            ? $this->livewireFieldRules()
            : Validator::explodeRules($rules);

        return [$this->key => $rules];
    }

    private function livewireFieldRules(): array
    {
        return collect($this->field->rules())
            ->flatten()
            ->map($this->rewriteFieldReferences(...))
            ->all();
    }

    /**
     * Rewrite Statamic field handles as Livewire paths.
     * For example, same:email becomes same:fields.email.value.
     */
    private function rewriteFieldReferences(mixed $fieldRule): mixed
    {
        if (! is_string($fieldRule)) {
            return $fieldRule;
        }

        $parts = explode(':', $fieldRule, 2);
        $name = $parts[0];
        $arguments = $parts[1] ?? null;

        $rule = str($name)->trim()->studly()->value();

        // A bare confirmed rule targets a sibling field named <field>_confirmation.
        // Resolve that default here so we can rewrite it to a Livewire path.
        if ($arguments === null && $rule !== 'Confirmed') {
            return $fieldRule;
        }

        $arguments ??= $this->path().'_confirmation';

        $rewritten = $this->rewriteAllArguments($rule, $arguments)
            ?? $this->rewriteFirstArgument($rule, $arguments)
            ?? $arguments;

        return "{$name}:{$rewritten}";
    }

    private function rewriteAllArguments(string $rule, string $arguments): ?string
    {
        $rules = [
            'Different',
            'ExcludeWithout',
            'MissingWith',
            'MissingWithAll',
            'PresentWith',
            'PresentWithAll',
            'Prohibits',
            'RequiredWith',
            'RequiredWithAll',
            'RequiredWithout',
            'RequiredWithoutAll',
        ];

        if (! in_array($rule, $rules)) {
            return null;
        }

        return str($arguments)
            ->explode(',')
            ->map(fn (string $reference) => $this->rewriteFieldReference($reference))
            ->implode(',');
    }

    private function rewriteFirstArgument(string $rule, string $arguments): ?string
    {
        $rules = [
            'AcceptedIf',
            'Confirmed',
            'DeclinedIf',
            'ExcludeIf',
            'ExcludeUnless',
            'ExcludeWith',
            'Gt',
            'Gte',
            'InArray',
            'Lt',
            'Lte',
            'MissingIf',
            'MissingUnless',
            'PresentIf',
            'PresentUnless',
            'ProhibitedIf',
            'ProhibitedIfAccepted',
            'ProhibitedIfDeclined',
            'ProhibitedUnless',
            'RequiredIf',
            'RequiredIfAccepted',
            'RequiredIfDeclined',
            'RequiredUnless',
            'Same',
        ];

        $requiresFieldReference = in_array($rule, $rules);
        $acceptsDateLiteral = in_array($rule, ['After', 'AfterOrEqual', 'Before', 'BeforeOrEqual']);

        if (! $requiresFieldReference && ! $acceptsDateLiteral) {
            return null;
        }

        if ($acceptsDateLiteral && $this->firstArgumentIsDateLiteral($arguments)) {
            return $arguments;
        }

        // Replace the first argument and keep any comparison values as written.
        $firstArgument = Str::before($arguments, ',');

        return str($arguments)
            ->replaceStart($firstArgument, $this->rewriteFieldReference($firstArgument))
            ->value();
    }

    private function firstArgumentIsDateLiteral(string $arguments): bool
    {
        [$date] = str_getcsv($arguments, escape: '\\');

        return $date !== null && strtotime($date) !== false;
    }

    private function rewriteFieldReference(string $reference): string
    {
        $path = trim(trim($reference), '"');

        // Field paths can include nested handles and wildcards, such as items.*.sku.
        if (! preg_match('/^\w+(?:\.(?:\w+|\*))*$/D', $path)) {
            return $reference;
        }

        // An explicit Livewire path like fields.email.value is already translated.
        if (preg_match('/^fields\.\w+\.value(?:\.|$)/D', $path)) {
            return $reference;
        }

        $handle = Str::before($path, '.');

        return Str::replaceStart($handle, "fields.{$handle}.value", $path);
    }
}

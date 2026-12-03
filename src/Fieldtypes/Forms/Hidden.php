<?php

namespace Aerni\LivewireForms\Fieldtypes\Forms;

use Statamic\Fields\Field;
use Statamic\Forms\Fields\FormFieldtype;
use Statamic\Support\Arr;

use function Statamic\trans as __;

class Hidden extends FormFieldtype
{
    protected static $fieldtype = 'hidden';

    protected $description = 'Submits a value without showing it, such as where a signup came from.';

    protected $icon = 'fieldtype-hidden';

    protected function configFieldItems(): array
    {
        return [
            'instructions' => ['type' => 'hidden'],
            'default' => [
                'display' => __('Default Value'),
                'type' => 'text',
            ],
        ];
    }

    public function example(): ?array
    {
        return [
            'config' => ['display' => __('Source')],
            'value' => 'newsletter',
        ];
    }

    public function toField(): Field
    {
        $field = parent::toField();

        return $field->setConfig([
            ...$field->config(),
            'type' => 'text',
            'input_type' => 'text',
            'placeholder' => __('None'),
        ]);
    }

    public function toFieldArray(): array
    {
        return [
            'type' => 'hidden',
            ...Arr::except($this->config() ?? [], ['type']),
        ];
    }
}

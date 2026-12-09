<?php

namespace Aerni\LivewireForms\Fieldtypes\Forms;

use Statamic\Forms\Fields\FormFieldtype;
use Statamic\Support\Arr;

use function Statamic\trans as __;

class Captcha extends FormFieldtype
{
    protected static $fieldtype = 'captcha';

    protected $description = 'A captcha to protect your form from spam.';

    protected $icon = 'security-lock';

    public function example(): ?array
    {
        return ['config' => ['display' => $this->title()]];
    }

    public function toFieldArray(): array
    {
        return [
            'type' => 'captcha',
            'inline_label' => __("I'm not a robot"),
            ...Arr::except($this->config() ?? [], ['type']),
        ];
    }
}

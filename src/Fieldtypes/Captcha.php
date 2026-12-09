<?php

namespace Aerni\LivewireForms\Fieldtypes;

use Statamic\Fields\Fieldtype;

class Captcha extends Fieldtype
{
    protected $selectable = false;

    protected $component = 'toggle';

    protected $rules = ['required', 'captcha'];

    public function process($data)
    {
        return null;
    }
}

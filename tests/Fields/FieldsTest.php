<?php

use Aerni\LivewireForms\Exceptions\ReadOnlyPropertyException;
use Aerni\LivewireForms\Fields\Checkboxes;
use Aerni\LivewireForms\Fields\ShortAnswer;
use Aerni\LivewireForms\Livewire\BaseForm;
use Livewire\Attributes\Computed;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleComponents\HandleComponents;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Form as StatamicForm;
use Statamic\Fields\Field as StatamicField;
use Statamic\Forms\Form;

beforeEach(function () {
    Blueprint::makeFromFields([
        'name' => ['type' => 'text', 'display' => 'Name', 'validate' => 'required', 'some_custom_config' => 'value'],
    ])->setHandle('contact')->setNamespace('forms')->save();

    StatamicForm::make('contact')->save();

    $component = Livewire::test('base-form', [
        'handle' => 'contact',
        'theme' => 'default',
        'view' => 'default',
    ])->instance();

    array_push(app(HandleComponents::class)::$componentStack, $component);

    $this->field = ShortAnswer::make(StatamicForm::find('contact')->fields()->get('name'));
});

afterEach(function () {
    Blueprint::find('forms.contact')?->delete();
    StatamicForm::find('contact')->delete();
});

it('can set and get the value', function () {
    $this->field->value('Michael');

    expect($this->field->value())->toBe('Michael');
});

it('can reset the value', function () {
    $this->field->value('Michael');
    $this->field->resetValue();

    expect($this->field->value())->toBeNull()
        ->and(isset($this->field->value))->toBeFalse()
        ->and($this->field->value ?? 'Fallback')->toBe('Fallback');
});

it('routes value property assignments through the field accessor', function () {
    $field = new class(new StatamicField('name', ['type' => 'text', 'default' => 'Anonymous'])) extends ShortAnswer
    {
        public function value(mixed $value = null): mixed
        {
            if (func_num_args() === 0) {
                return parent::value();
            }

            return parent::value(is_string($value) ? strtoupper($value) : $value);
        }
    };

    $field->value = 'Michael';

    expect($field->value())->toBe('MICHAEL')
        ->and($field->value)->toBe('MICHAEL')
        ->and(isset($field->value))->toBeTrue()
        ->and($field->value ?? 'Fallback')->toBe('MICHAEL');

    $field->value = 0;

    expect(isset($field->value))->toBeTrue()
        ->and($field->value ?? 'Fallback')->toBe(0);

    $field->value = null;

    expect($field->value)->toBe('Anonymous')
        ->and(isset($field->value))->toBeTrue()
        ->and($field->value ?? 'Fallback')->toBe('Anonymous');
});

it('checks magic configuration properties with isset and null coalescing', function () {
    $field = ShortAnswer::make(new StatamicField('name', [
        'type' => 'text',
        'options' => ['one' => 'One'],
    ]));

    expect($field->options ?? [])->toBe(['one' => 'One'])
        ->and(isset($field->options))->toBeTrue()
        ->and(isset($field->missing))->toBeFalse()
        ->and($field->missing ?? 'Fallback')->toBe('Fallback');

    $field->options = [];

    expect(isset($field->options))->toBeTrue()
        ->and($field->options ?? 'Fallback')->toBe([]);
});

it('returns a normalized list through value property access', function () {
    $field = Checkboxes::make(new StatamicField('topics', ['type' => 'checkboxes']));

    $field->value = [8 => 'type', 1 => 'layout'];

    expect($field->value)->toBe(['type', 'layout']);
});

it('keeps an explicitly cleared checkbox selection', function () {
    $field = Checkboxes::make(new StatamicField('choices', [
        'type' => 'checkboxes',
        'options' => ['one' => 'One', 'two' => 'Two', 'three' => 'Three'],
        'default' => ['two'],
    ]));

    expect($field->value)->toBe(['two']);

    $field->value = [];

    expect($field->value)->toBe([])
        ->and(isset($field->value))->toBeTrue()
        ->and($field->value ?? ['two'])->toBe([]);
});

it('reads the effective value before and after Livewire hydration', function () {
    $component = Livewire::test(ValuePropertyForm::class, ['handle' => 'value-property']);

    $field = $component->instance()->fields->get('name');

    expect($field->value)->toBe('Anonymous')
        ->and(isset($field->value))->toBeTrue()
        ->and($field->value ?? 'Fallback')->toBe('Anonymous');

    $component
        ->assertSnapshotSetStrict('fields.name.value', 'Anonymous')
        ->assertSnapshotSetStrict('fields.name.properties.value', 'Blueprint metadata')
        ->call('$refresh');

    $field = $component->instance()->fields->get('name');

    expect(isset($field->value))->toBeTrue()
        ->and($field->value ?? 'Fallback')->toBe('Anonymous');

    $field->value = 'Taylor';

    expect($field->value())->toBe('Taylor')
        ->and($field->properties()['value'])->toBe('Blueprint metadata');
});

it('can get the validation attributes', function () {
    expect($this->field->validationAttributes())->toBe(['fields.name.value' => 'Name']);
});

it('can get properties', function () {
    expect($this->field->properties())->not->toBeEmpty();
});

it('can set properties', function () {
    $this->field->properties(['foo' => 'bar']);

    expect(invade($this->field)->properties)->toEqual(['foo' => 'bar']);
});

it('can set a property', function () {
    expect(method_exists($this->field, 'fooProperty'))->toBeFalse();

    $this->field->foo('bar');

    expect($this->field->foo())->toBe('bar');
});

it('can set a property to null', function () {
    $this->field->properties();

    expect(invade($this->field)->properties)->toMatchArray(['display' => 'Name']);

    $this->field->display(null);

    expect(invade($this->field)->properties)->toMatchArray(['display' => null]);
});

it('can unset a property', function () {
    $this->field->properties();

    $this->field->unset('display');

    expect(invade($this->field)->properties)->not->toHaveKey('display');
});

it('processes properties through property methods', function () {
    expect(method_exists($this->field, 'rulesProperty'))->toBeTrue();

    expect($this->field->rules())->toEqual(['fields.name.value' => ['required']]);

    $this->field->rules('required|email');

    expect($this->field->rules())->toEqual(['fields.name.value' => ['required', 'email']]);
});

it('throws an exception when trying to set a read-only property', function () {
    expect(fn () => $this->field->id('foo'))->toThrow(ReadOnlyPropertyException::class);
});

it('gets properties from the field config', function () {
    expect(method_exists($this->field, 'someCustomConfigProperty'))->toBeFalse();

    expect($this->field->someCustomConfig())->toBe('value');
});

it('caches a property when getting its value', function () {
    $handle = $this->field->handle();
    $display = $this->field->display;
    $custom = $this->field->someCustomConfig;

    expect($handle)->toBe('name');
    expect($display)->toBe('Name');
    expect($custom)->toBe('value');

    expect(invade($this->field)->properties)->toEqual(['handle' => 'name', 'display' => 'Name', 'some_custom_config' => 'value']);
});

it('can get an array of the field', function () {
    $array = [
        'handle' => invade($this->field)->field->handle(),
        'section' => $this->field->section(),
        'config' => invade($this->field)->field->config(),
        'properties' => $this->field->properties(),
        'value' => $this->field->value(),
    ];

    expect($array)->toEqual($this->field->toArray());
});

final class ValuePropertyForm extends BaseForm
{
    #[Computed(true)]
    public function form(): Form
    {
        return StatamicForm::make($this->handle)->formFields([
            'fields' => [
                ['handle' => 'name', 'field' => [
                    'type' => 'short_answer',
                    'default' => 'Anonymous',
                    'value' => 'Blueprint metadata',
                ]],
            ],
        ]);
    }
}

<?php

use Aerni\LivewireForms\Fieldtypes\Captcha as CaptchaFieldtype;
use Facades\Statamic\Fields\FieldtypeRepository;
use Facades\Statamic\Forms\Fields\FormFieldtypeRepository;
use Statamic\Forms\Fields\FormField;
use Statamic\Forms\Fields\FormFieldTransformer;
use Statamic\Http\Controllers\CP\Forms\FormBuilderController;

it('registers captcha and hidden in the picker and previews captcha as a toggle', function () {
    $builder = invade(app(FormBuilderController::class));
    $types = $builder->fieldtypes();

    $captcha = $types->filter(fn ($fieldtype) => $fieldtype->toArray()['handle'] === 'captcha');
    $hidden = $types->filter(fn ($fieldtype) => $fieldtype->toArray()['handle'] === 'hidden');

    expect($captcha)->toHaveCount(1)
        ->and($hidden)->toHaveCount(1);

    $preview = $builder->fieldtypePreview($captcha->first());
    $example = $builder->fieldtypeExample($captcha->first());

    expect($preview['config']['component'])->toBe('toggle')
        ->and($preview['value'])->toBeNull()
        ->and($example['config']['component'])->toBe('toggle')
        ->and($example['value'])->toBeNull();
});

it('previews the Hidden value in the picker and builder', function () {
    $hidden = FormFieldtypeRepository::find('hidden');
    $builder = invade(app(FormBuilderController::class));
    $example = $builder->fieldtypeExample($hidden);

    $field = ['handle' => 'source', 'field' => ['type' => 'hidden', 'default' => 'homepage']];
    $builderField = FormFieldTransformer::toVue($field);
    $preview = $builderField['preview'];

    expect($hidden->configFields()->has('default'))->toBeTrue()
        ->and($example['config']['type'])->toBe('text')
        ->and($example['config']['component'])->toBe('text')
        ->and($example['value'])->toBeString()->not->toBeEmpty()
        ->and($preview['config']['type'])->toBe('text')
        ->and($preview['config']['component'])->toBe('text')
        ->and($preview['value'])->toBe('homepage')
        ->and(FormFieldTransformer::fromVue($builderField))->toBe($field);
});

it('keeps captcha and hidden as their original field types', function () {
    $captcha = FormFieldtypeRepository::find('captcha')->setField(new FormField('challenge', [
        'type' => 'captcha',
        'display' => 'Captcha',
        'validate' => 'required',
    ]));

    $hidden = FormFieldtypeRepository::find('hidden')->setField(new FormField('source', [
        'type' => 'hidden',
        'display' => 'Source',
        'default' => 'newsletter',
    ]));

    $fieldtype = FieldtypeRepository::find('captcha');

    expect($captcha->toFieldArray()['type'])->toBe('captcha')
        ->and($captcha->toFieldArray()['validate'])->toBe('required')
        ->and($fieldtype)->toBeInstanceOf(CaptchaFieldtype::class)
        ->and($fieldtype->selectable())->toBeFalse()
        ->and($fieldtype->selectableInForms())->toBeFalse()
        ->and($hidden->toFieldArray()['type'])->toBe('hidden')
        ->and($hidden->toFieldArray()['default'])->toBe('newsletter');
});

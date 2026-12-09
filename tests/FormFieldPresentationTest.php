<?php

use Aerni\LivewireForms\Livewire\BaseForm;
use Facades\Statamic\Forms\Fields\FormFieldtypeRepository;
use Livewire\Livewire;
use Statamic\Facades\Form as StatamicForm;

afterEach(function () {
    StatamicForm::find('agreement')?->delete();
});

it('offers instructions position on form fields that render it', function () {
    $positions = collect([
        'short_answer',
        'email',
        'name',
        'phone',
        'website',
        'number',
        'currency',
        'date_picker',
        'time_picker',
        'toggle',
        'long_answer',
        'dropdown',
        'dictionary',
        'checkboxes',
        'multi_choice',
        'yes_no',
        'group',
        'ranking',
        'opinion_scale',
        'star_rating',
        'image_choice',
        'upload',
        'captcha',
    ])->mapWithKeys(fn (string $handle) => [
        $handle => FormFieldtypeRepository::find($handle)->configFields()->has('instructions_position'),
    ]);

    $setting = FormFieldtypeRepository::find('short_answer')->configFields()->get('instructions_position');

    expect($positions->contains(false))->toBeFalse()
        ->and($setting->get('options'))->toHaveKeys(['above', 'below'])
        ->and($setting->get('if'))->toBeNull()
        ->and($setting->get('default'))->toBe('above');
});

it('offers hide label on form fields that render a label', function () {
    $fields = collect([
        'short_answer',
        'email',
        'name',
        'phone',
        'website',
        'number',
        'currency',
        'date_picker',
        'time_picker',
        'toggle',
        'long_answer',
        'dropdown',
        'dictionary',
        'checkboxes',
        'multi_choice',
        'yes_no',
        'group',
        'ranking',
        'opinion_scale',
        'star_rating',
        'image_choice',
        'upload',
        'captcha',
    ])->mapWithKeys(fn (string $handle) => [
        $handle => FormFieldtypeRepository::find($handle)->configFields()->has('hide_display'),
    ]);

    $setting = FormFieldtypeRepository::find('short_answer')->configFields()->get('hide_display');

    expect($fields->contains(false))->toBeFalse()
        ->and($setting->get('default'))->toBeFalse()
        ->and($setting->get('if'))->toBeNull();
});

it('visually hides a label that is marked hidden', function () {
    StatamicForm::make('agreement')->formFields([
        'fields' => [
            ['handle' => 'name', 'field' => [
                'type' => 'short_answer',
                'display' => 'Your name',
                'hide_display' => true,
            ]],
        ],
    ])->save();

    $component = Livewire::test(BaseForm::class, ['handle' => 'agreement']);
    $fieldId = $component->instance()->fields->get('name')->id;
    $document = new DOMDocument;
    $document->loadHTML($component->html(), LIBXML_NOERROR | LIBXML_NOWARNING);

    $xpath = new DOMXPath($document);
    $label = $xpath->query("//label[@for='{$fieldId}']")->item(0);

    expect($document->getElementById($fieldId)?->tagName)->toBe('input')
        ->and($label)->toBeInstanceOf(DOMElement::class)
        ->and(trim($label->textContent))->toBe('Your name')
        ->and(str($label->getAttribute('class'))->squish()->explode(' ')->contains('sr-only'))->toBeTrue()
        ->and($label->getAttribute('aria-hidden'))->not->toBe('true')
        ->and($label->hasAttribute('hidden'))->toBeFalse();
});

it('leaves instructions position off form fields that do not render it', function () {
    $positions = collect([
        'spacer',
        'heading',
        'paragraph',
        'banner',
        'hidden',
    ])->mapWithKeys(fn (string $handle) => [
        $handle => FormFieldtypeRepository::find($handle)->configFields()->has('instructions_position'),
    ]);

    expect($positions->contains(true))->toBeFalse()
        ->and(collect(['spacer', 'heading', 'paragraph', 'banner', 'hidden'])->contains(
            fn (string $handle) => FormFieldtypeRepository::find($handle)->configFields()->has('hide_display')
        ))->toBeFalse()
        ->and(FormFieldtypeRepository::find('hidden')->configFields()->get('instructions')->get('type'))->toBe('hidden');
});

it('renders toggle help text in the chosen position', function () {
    StatamicForm::make('agreement')->formFields([
        'fields' => [
            ['handle' => 'agree', 'field' => [
                'type' => 'toggle',
                'display' => 'Agree',
                'inline_label' => 'I agree',
                'instructions' => 'Read this first.',
                'instructions_position' => 'below',
            ]],
        ],
    ])->save();

    $component = Livewire::test(BaseForm::class, ['handle' => 'agreement']);
    $fieldId = $component->instance()->fields->get('agree')->id;

    $component->assertSeeText('Read this first.')
        ->assertSeeHtml("aria-describedby=\"{$fieldId}-instructions\"")
        ->assertSeeHtmlInOrder([
            "id=\"{$fieldId}-label\"",
            "id=\"{$fieldId}\"",
            'I agree',
            "id=\"{$fieldId}-instructions\"",
        ]);

    StatamicForm::find('agreement')->delete();

    StatamicForm::make('agreement')->formFields([
        'fields' => [
            ['handle' => 'agree', 'field' => [
                'type' => 'toggle',
                'display' => 'Agree',
            ]],
        ],
    ])->save();

    $markup = preg_replace('/wire:snapshot="[^"]*"/', '', Livewire::test(BaseForm::class, ['handle' => 'agreement'])->html());

    expect(substr_count($markup, 'Agree'))->toBe(1);
});

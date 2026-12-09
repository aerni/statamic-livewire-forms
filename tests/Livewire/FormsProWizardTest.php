<?php

use Aerni\LivewireForms\Livewire\BaseForm;
use Aerni\LivewireForms\Livewire\DynamicForm;
use Facades\Statamic\Console\Processes\Composer;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Statamic\Facades\Form;

beforeEach(function () {
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);
    config(['livewire-forms.view_path' => 'unpublished-forms']);
});

afterEach(function () {
    Form::find('wizard')?->delete();
});

it('renders and validates a Forms Pro wizard even when the saved type is basic', function () {
    Form::make('wizard')->set('type', 'basic')->formFields([
        'pages' => [
            [
                'id' => 'contact',
                'display' => 'Contact details',
                'instructions' => 'Tell us how to reach you.',
                'button_label' => 'Review contact details',
                'sections' => [
                    [
                        'display' => 'Your name',
                        'instructions' => 'Use your full name.',
                        'fields' => [['handle' => 'name', 'field' => ['type' => 'short_answer', 'validate' => 'required']]],
                    ],
                    [
                        'instructions' => 'These section instructions require a title.',
                        'fields' => [['handle' => 'email', 'field' => ['type' => 'short_answer', 'validate' => 'required']]],
                    ],
                ],
            ],
            [
                'id' => 'message',
                'display' => 'Your message',
                'button_label' => 'Finish registration',
                'sections' => [[
                    'display' => 'Your message',
                    'fields' => [['handle' => 'message', 'field' => ['type' => 'long_answer', 'validate' => 'required']]],
                ]],
            ],
        ],
    ])->save();

    Livewire::test(DynamicForm::class, ['handle' => 'wizard'])
        ->assertSet('type', 'wizard')
        ->assertSeeHtml('wire:click="nextStep"');

    $customBasicForm = new class extends BaseForm
    {
        protected function type(): string
        {
            return 'basic';
        }
    };

    $basic = Livewire::test($customBasicForm, ['handle' => 'wizard'])
        ->assertSet('type', 'basic')
        ->assertSet('formHasMultiplePages', true)
        ->assertSet('usesFormPages', false)
        ->assertSeeHtml("showField('message')")
        ->assertSee('Finish registration')
        ->assertDontSeeHtml('wire:click="nextStep"');

    expect($basic->instance()->steps->get(1)->sections())->toHaveCount(1);

    $wizard = Livewire::test(BaseForm::class, ['handle' => 'wizard', 'type' => 'basic']);
    $component = $wizard->instance();

    expect($component->steps->get(1)->sections()->first())->toBe($component->sections->first());
    expect($wizard->html())->toMatch('/aria-current="step"[^>]*>\s*Contact details\s*<\/button>/')
        ->and(substr_count($wizard->html(), 'aria-current="step"'))->toBe(1);

    $wizard->assertSet('type', 'wizard')
        ->assertSet('formHasMultiplePages', true)
        ->assertSet('usesFormPages', true)
        ->assertSee('Contact details')
        ->assertDontSeeHtml('-step-1-label"')
        ->assertSee('Tell us how to reach you.')
        ->assertSeeHtml('-step-1-instructions"')
        ->assertSee('Use your full name.')
        ->assertDontSee('These section instructions require a title.')
        ->assertSeeHtml('x-show="showSection(1)"')
        ->assertSeeHtml('x-show="showSection(2)"')
        ->assertSeeHtml('wire:model.live.change="fields.name.value"')
        ->assertSeeHtml('wire:model.live.change="fields.email.value"')
        ->assertDontSeeHtml("showField('message')")
        ->assertSee('Review contact details')
        ->assertDontSee('Finish registration')
        ->set('submittableFields', ['name' => true, 'email' => true, 'message' => true, 'honeypot' => true])
        ->call('nextStep')
        ->assertHasErrors(['fields.name.value' => 'required', 'fields.email.value' => 'required'])
        ->assertHasNoErrors('fields.message.value')
        ->assertSet('currentStep', 1)
        ->set('fields.name.value', 'Ada')
        ->set('fields.email.value', 'ada@example.com')
        ->call('nextStep')
        ->assertSet('currentStep', 2)
        ->assertSeeHtml('-section-3-label"')
        ->assertSeeHtml('x-show="showSection(3)"')
        ->assertSeeHtml("showField('message')")
        ->assertSee('Finish registration')
        ->assertDontSee('Use your full name.')
        ->assertDontSeeHtml('wire:click="nextStep"');

    expect($wizard->html())->toMatch('/aria-current="step"[^>]*>\s*Your message\s*<\/button>/');

    $wizard->call('previousStep')
        ->assertSet('currentStep', 1)
        ->assertSee('Use your full name.')
        ->assertDontSeeHtml("showField('message')")
        ->call('nextStep')
        ->set('fields.message.value', 'Hello')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSee('The form was successfully submitted!');

    $submissions = Form::find('wizard')->submissions();
    $submission = $submissions->first();

    expect($submissions)->toHaveCount(1)
        ->and($submission->status())->toBe('finalized')
        ->and($submission->get('name'))->toBe('Ada')
        ->and($submission->get('message'))->toBe('Hello');

    expect(fn () => $wizard->set('usesFormPages', false))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

it('uses the current Forms Pro page settings for the back button', function (array $settings, ?string $label) {
    Form::make('wizard')->formFields(['pages' => [
        [
            'id' => 'first',
            'show_previous_button' => true,
            'sections' => [['fields' => [['handle' => 'name', 'field' => ['type' => 'short_answer']]]]],
        ],
        [
            'id' => 'second',
            ...$settings,
            'sections' => [['fields' => [['handle' => 'message', 'field' => ['type' => 'long_answer']]]]],
        ],
    ]])->save();

    $wizard = Livewire::test(BaseForm::class, ['handle' => 'wizard'])
        ->assertDontSeeHtml('wire:click="previousStep"')
        ->set('submittableFields', ['name' => true, 'message' => true, 'honeypot' => true])
        ->call('nextStep')
        ->assertSet('currentStep', 2);

    if ($label === null) {
        $wizard->assertDontSeeHtml('wire:click="previousStep"');

        return;
    }

    $wizard->assertSeeHtml('wire:click="previousStep"')->assertSee($label);
})->with([
    'unset' => [[], null],
    'disabled with a label' => [['show_previous_button' => false, 'previous_page_label' => 'Return to contact'], null],
    'enabled without a label' => [['show_previous_button' => true], 'Previous Page'],
    'enabled with a label' => [['show_previous_button' => true, 'previous_page_label' => 'Return to contact'], 'Return to contact'],
    'label without a toggle' => [['previous_page_label' => 'Return to contact'], null],
]);

it('continues past a Forms Pro page with no input fields', function () {
    Form::make('wizard')->formFields([
        'pages' => [
            ['id' => 'intro', 'display' => 'Introduction', 'instructions' => 'Read before continuing.'],
            [
                'sections' => [[
                    'fields' => [['handle' => 'name', 'field' => ['type' => 'short_answer', 'validate' => 'required']]],
                ]],
            ],
        ],
    ])->save();

    Livewire::test(BaseForm::class, ['handle' => 'wizard', 'type' => 'wizard'])
        ->assertSee('Read before continuing.')
        ->assertSee('Next Page')
        ->assertSee('Page 2 of 2')
        ->call('nextStep')
        ->assertSet('currentStep', 2)
        ->assertSee('Submit')
        ->assertSeeHtml('wire:model.live.change="fields.name.value"');
});

it('keeps Forms Pro pages with all fields hidden on the selected page path', function () {
    Form::make('wizard')->formFields(['pages' => [
        ['id' => 'start', 'sections' => [['fields' => [
            ['handle' => 'name', 'field' => ['type' => 'short_answer']],
        ]]]],
        [
            'id' => 'details',
            'display' => 'Conditional details',
            'rules' => [['destination' => 'confirm', 'conditions' => [
                ['field' => 'name', 'operator' => 'equals', 'value' => 'Ada'],
            ]]],
            'sections' => [
                ['fields' => [['handle' => 'company', 'field' => ['type' => 'short_answer', 'validate' => ['sometimes', 'required']]]]],
                ['fields' => [['handle' => 'website', 'field' => ['type' => 'short_answer', 'validate' => ['sometimes', 'required']]]]],
            ],
        ],
        ['id' => 'extra', 'display' => 'Extra page', 'sections' => [['fields' => [
            ['handle' => 'extra', 'field' => ['type' => 'short_answer', 'validate' => 'required']],
        ]]]],
        ['id' => 'confirm', 'sections' => [['fields' => [
            ['handle' => 'reason', 'field' => ['type' => 'long_answer']],
        ]]]],
        ['id' => 'end', 'display' => 'Hidden last page', 'sections' => [['fields' => [
            ['handle' => 'notes', 'field' => ['type' => 'short_answer', 'validate' => ['sometimes', 'required']]],
        ]]]],
    ]])->save();

    Livewire::test(BaseForm::class, ['handle' => 'wizard'])
        ->assertSee('Conditional details')
        ->set('submittableFields', ['name' => true, 'company' => false, 'website' => false, 'extra' => true, 'reason' => true, 'notes' => false, 'honeypot' => true])
        ->set('fields.name.value', 'Ada')
        ->set('sectionStepVisibility', [2 => false, 5 => false])
        ->assertSet('usesFormPages', true)
        ->assertSee('Conditional details')
        ->assertSee('Hidden last page')
        ->assertDontSee('Extra page')
        ->call('nextStep')
        ->assertSet('currentStep', 2)
        ->call('showStep', 3)
        ->assertSet('currentStep', 2)
        ->call('nextStep')
        ->assertSet('currentStep', 4)
        ->set('fields.reason.value', 'Registration')
        ->call('nextStep')
        ->assertSet('currentStep', 5)
        ->assertSeeHtml('type="submit"')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSee('The form was successfully submitted!');

    $submission = Form::find('wizard')->submissions()->first();

    expect($submission->get('reason'))->toBe('Registration')
        ->and($submission->data()->has('extra'))->toBeFalse();
});

it('still validates a required field when every field on the current Forms Pro page is hidden', function () {
    Form::make('wizard')->formFields(['pages' => [
        ['id' => 'first', 'display' => 'First page', 'sections' => [['fields' => [
            ['handle' => 'company', 'field' => ['type' => 'short_answer', 'validate' => 'required']],
        ]]]],
        ['id' => 'second', 'display' => 'Second page', 'sections' => [['fields' => [
            ['handle' => 'website', 'field' => ['type' => 'short_answer', 'validate' => 'required']],
        ]]]],
    ]])->save();

    Livewire::test(BaseForm::class, ['handle' => 'wizard'])
        ->set('submittableFields', ['company' => false, 'website' => false, 'honeypot' => true])
        ->assertSee('First page')
        ->call('nextStep')
        ->assertHasErrors(['fields.company.value' => 'required'])
        ->assertHasNoErrors('fields.website.value')
        ->assertSet('currentStep', 1);
});

it('follows Forms Pro page rules and only validates and saves fields on the selected path', function () {
    Form::make('wizard')->formFields([
        'pages' => [
            [
                'id' => 'registration',
                'display' => 'Registration',
                'rules' => [
                    [
                        'destination' => 'company',
                        'conditions' => [['field' => 'registration_type', 'operator' => 'equals', 'value' => 'company']],
                    ],
                    [
                        'destination' => 'confirmation',
                        'conditions' => [['field' => 'registration_type', 'operator' => 'not', 'value' => 'individual']],
                    ],
                ],
                'sections' => [['fields' => [['handle' => 'registration_type', 'field' => ['type' => 'short_answer']]]]],
            ],
            [
                'id' => 'individual',
                'display' => 'Individual details',
                'rules' => [[
                    'destination' => 'confirmation',
                    'conditions' => [['field' => 'registration_type', 'operator' => 'equals', 'value' => 'individual']],
                ]],
                'sections' => [['fields' => [['handle' => 'experience', 'field' => ['type' => 'short_answer', 'validate' => 'required']]]]],
            ],
            [
                'id' => 'company',
                'display' => 'Company details',
                'sections' => [['fields' => [
                    ['handle' => 'company_name', 'field' => ['type' => 'short_answer', 'validate' => 'required']],
                    ['handle' => 'company_website', 'field' => ['type' => 'short_answer', 'validate' => 'required']],
                ]]],
            ],
            [
                'id' => 'confirmation',
                'display' => 'Confirm registration',
                'sections' => [['fields' => [['handle' => 'reason', 'field' => ['type' => 'long_answer', 'validate' => 'required']]]]],
            ],
        ],
    ])->save();

    Livewire::test(BaseForm::class, ['handle' => 'wizard', 'type' => 'wizard'])
        ->set('submittableFields', ['registration_type' => true, 'experience' => true, 'company_name' => true, 'company_website' => true, 'reason' => true, 'honeypot' => true])
        ->assertDontSee('Individual details')
        ->assertDontSee('Company details')
        ->assertDontSeeHtml('x-show="showStep(2)"')
        ->assertSeeHtml('x-show="showStep(4)"')
        ->call('nextStep')
        ->assertSet('currentStep', 4)
        ->call('previousStep')
        ->assertSet('currentStep', 1)
        ->set('fields.registration_type.value', 'company')
        ->assertDontSee('Individual details')
        ->call('showStep', 2)
        ->assertSet('currentStep', 1)
        ->call('nextStep')
        ->assertSet('currentStep', 3)
        ->call('nextStep')
        ->assertHasErrors(['fields.company_name.value', 'fields.company_website.value'])
        ->set('fields.company_name.value', 'Example Company')
        ->call('previousStep')
        ->assertSet('currentStep', 1)
        ->set('fields.registration_type.value', 'individual')
        ->assertDontSee('Company details')
        ->assertHasNoErrors('fields.company_website.value')
        ->call('nextStep')
        ->assertSet('currentStep', 2)
        ->set('fields.experience.value', 'Beginner')
        ->call('nextStep')
        ->assertSet('currentStep', 4)
        ->call('previousStep')
        ->assertSet('currentStep', 2)
        ->call('nextStep')
        ->set('fields.reason.value', 'Testing both routes')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSee('The form was successfully submitted!');

    $submission = Form::find('wizard')->submissions()->first();

    expect($submission->get('experience'))->toBe('Beginner')
        ->and($submission->data()->has('company_name'))->toBeFalse();
});

it('ignores defaults on skipped pages when evaluating Forms Pro rules', function () {
    Form::make('wizard')->formFields(['pages' => [
        [
            'id' => 'start',
            'rules' => [[
                'destination' => 'middle',
                'conditions' => [['field' => 'route', 'operator' => 'equals', 'value' => 'short']],
            ]],
            'sections' => [['fields' => [
                ['handle' => 'route', 'field' => ['type' => 'short_answer', 'default' => 'short']],
            ]]],
        ],
        ['id' => 'optional', 'sections' => [['fields' => [
            ['handle' => 'priority', 'field' => ['type' => 'short_answer', 'default' => 'urgent']],
        ]]]],
        [
            'id' => 'middle',
            'button_label' => 'Continue to registration details',
            'rules' => [[
                'destination' => 'end',
                'conditions' => [['field' => 'priority', 'operator' => 'equals', 'value' => 'urgent']],
            ]],
            'sections' => [],
        ],
        ['id' => 'details', 'sections' => [['fields' => [
            ['handle' => 'name', 'field' => ['type' => 'short_answer', 'validate' => 'required']],
        ]]]],
        ['id' => 'end', 'sections' => []],
    ]])->save();

    Livewire::test(BaseForm::class, ['handle' => 'wizard'])
        ->assertSeeHtml('x-show="showStep(4)"')
        ->assertDontSeeHtml('x-show="showStep(2)"')
        ->set('submittableFields', ['route' => true, 'priority' => true, 'name' => true, 'honeypot' => true])
        ->call('nextStep')
        ->assertSet('currentStep', 3)
        ->assertSee('Continue to registration details')
        ->call('nextStep')
        ->assertSet('currentStep', 4)
        ->call('nextStep')
        ->assertHasErrors(['fields.name.value' => 'required']);
});

it('ignores a previously entered value after the field is hidden on an active Forms Pro page', function () {
    Form::make('wizard')->formFields(['pages' => [
        [
            'id' => 'start',
            'rules' => [[
                'destination' => 'end',
                'conditions' => [['field' => 'priority', 'operator' => 'equals', 'value' => 'urgent']],
            ]],
            'sections' => [['fields' => [
                ['handle' => 'follow_up', 'field' => ['type' => 'short_answer', 'default' => 'yes']],
                ['handle' => 'priority', 'field' => [
                    'type' => 'short_answer',
                    'if' => ['follow_up' => 'equals yes'],
                ]],
            ]]],
        ],
        ['id' => 'details', 'sections' => [['fields' => [
            ['handle' => 'name', 'field' => ['type' => 'short_answer', 'validate' => 'required']],
        ]]]],
        ['id' => 'end', 'sections' => []],
    ]])->save();

    Livewire::test(BaseForm::class, ['handle' => 'wizard'])
        ->set('submittableFields', ['follow_up' => true, 'priority' => true, 'name' => true, 'honeypot' => true])
        ->set('fields.priority.value', 'urgent')
        ->call('nextStep')
        ->assertSet('currentStep', 3)
        ->call('previousStep')
        ->assertSet('currentStep', 1)
        ->update(
            calls: [['method' => 'nextStep', 'params' => [], 'path' => '']],
            updates: ['fields.follow_up.value' => 'no', 'submittableFields.priority' => false],
        )
        ->assertSnapshotSetStrict('fields.priority.value', 'urgent')
        ->assertSet('currentStep', 2)
        ->call('nextStep')
        ->assertHasErrors(['fields.name.value' => 'required']);
});

it('skips hidden field validation when a field update and submission share a request', function () {
    Form::make('wizard')->formFields(['pages' => [
        ['id' => 'intro'],
        ['id' => 'details', 'sections' => [['fields' => [
            ['handle' => 'company', 'field' => ['type' => 'short_answer', 'validate' => ['sometimes', 'required']]],
            ['handle' => 'reason', 'field' => ['type' => 'long_answer', 'validate' => 'required']],
        ]]]],
    ]])->save();

    Livewire::test(BaseForm::class, ['handle' => 'wizard', 'type' => 'wizard'])
        ->set('submittableFields', ['company' => false, 'reason' => true, 'honeypot' => true])
        ->call('nextStep')
        ->update(
            calls: [['method' => 'submit', 'params' => [], 'path' => '']],
            updates: ['fields.reason.value' => 'Testing an individual registration.'],
        )
        ->assertHasNoErrors()
        ->assertSee('The form was successfully submitted!');
});

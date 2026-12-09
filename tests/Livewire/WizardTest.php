<?php

use Aerni\LivewireForms\Exceptions\StepDoesNotExist;
use Aerni\LivewireForms\Livewire\BaseForm;
use Aerni\LivewireForms\Livewire\DynamicForm;
use Aerni\LivewireForms\ServiceProvider;
use Facades\Statamic\Console\Processes\Composer;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Statamic\Events\FormSubmitted;
use Statamic\Facades\Form;

beforeEach(function () {
    config(['livewire-forms.view_path' => 'unpublished-forms']);
});

afterEach(function () {
    Form::find('wizard')?->delete();
});

it('renders and validates a Forms Pro wizard even when the saved type is basic', function () {
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);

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

it('uses the single page submit label for basic forms and section wizards', function (string $type, ?string $label, string $expected) {
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(false);

    Form::make('wizard')->set('type', $type)->formFields(['pages' => [[
        'id' => 'contact',
        ...($label === null ? [] : ['button_label' => $label]),
        'show_previous_button' => false,
        'sections' => [
            ['fields' => [['handle' => 'name', 'field' => ['type' => 'short_answer']]]],
            ['fields' => [['handle' => 'message', 'field' => ['type' => 'long_answer']]]],
        ],
    ]]])->save();

    $form = Livewire::test(BaseForm::class, ['handle' => 'wizard']);

    if ($type === 'wizard') {
        $form->assertSee('Continue')
            ->assertDontSee($expected)
            ->set('submittableFields', ['name' => true, 'message' => true, 'honeypot' => true])
            ->call('nextStep')
            ->assertSeeHtml('wire:click="previousStep"')
            ->assertSee('Back');
    }

    $form->assertSee($expected)->assertSeeHtml('type="submit"');
})->with([
    'basic' => ['basic', 'Send my message', 'Send my message'],
    'wizard' => ['wizard', 'Send my message', 'Send my message'],
    'unset label' => ['basic', null, 'Submit'],
]);

it('uses the current Forms Pro page settings for the back button', function (array $settings, ?string $label) {
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);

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
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);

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
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);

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
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);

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
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);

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
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);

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
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);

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

it('starts a section wizard on the first visible step after a hidden-only section', function () {
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(false);

    Form::make('wizard')->set('type', 'wizard')->formFields(['sections' => [
        ['display' => 'Metadata', 'fields' => [
            ['handle' => 'campaign', 'field' => ['type' => 'hidden', 'default' => 'spring']],
        ]],
        ['display' => 'Optional', 'fields' => [
            ['handle' => 'company', 'field' => ['type' => 'short_answer', 'if' => ['campaign' => 'equals summer']]],
        ]],
        ['display' => 'Contact', 'fields' => [
            ['handle' => 'name', 'field' => ['type' => 'short_answer', 'validate' => 'required']],
        ]],
    ]])->save();

    Livewire::test(BaseForm::class, ['handle' => 'wizard'])
        ->assertSnapshotSetStrict('fields.campaign.properties.hidden', true)
        ->update(updates: [
            'submittableFields' => ['campaign' => true, 'company' => false, 'name' => true, 'honeypot' => true],
            'sectionStepVisibility' => [1 => false, 2 => false, 3 => true],
        ])
        ->assertSet('currentStep', 3)
        ->assertSeeHtml("showField('name')")
        ->assertDontSeeHtml('wire:click="previousStep"')
        ->set('fields.name.value', 'Ada')
        ->call('submit')
        ->assertHasNoErrors();

    expect(Form::find('wizard')->submissions()->first()->get('campaign'))->toBe('spring');
});

it('starts a section wizard on the first visible step when conditions hide the first step', function () {
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(false);

    Form::make('wizard')->set('type', 'wizard')->formFields(['sections' => [
        ['display' => 'Referral', 'fields' => [
            ['handle' => 'referral_code', 'field' => ['type' => 'short_answer', 'if' => ['referred' => 'equals yes']]],
        ]],
        ['display' => 'Contact', 'fields' => [
            ['handle' => 'referred', 'field' => ['type' => 'short_answer', 'default' => 'no']],
        ]],
    ]])->save();

    Livewire::test(BaseForm::class, ['handle' => 'wizard'])
        ->update(updates: [
            'submittableFields' => ['referral_code' => false, 'referred' => true, 'honeypot' => true],
            'sectionStepVisibility' => [1 => false, 2 => true],
        ])
        ->assertSet('currentStep', 2)
        ->assertSeeHtml("showField('referred')");
});

it('hides empty groups and keeps hidden group values in a section wizard', function () {
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(false);

    Form::make('wizard')->set('type', 'wizard')->formFields(['sections' => [
        ['display' => 'Metadata', 'fields' => [
            ['handle' => 'empty', 'field' => ['type' => 'group', 'fields' => []]],
            ['handle' => 'metadata', 'field' => ['type' => 'group', 'fields' => [
                ['handle' => 'source', 'field' => ['type' => 'hidden', 'default' => 'newsletter']],
            ]]],
        ]],
        ['display' => 'Contact', 'fields' => [
            ['handle' => 'name', 'field' => ['type' => 'short_answer', 'validate' => 'required']],
        ]],
    ]])->save();

    Livewire::test(BaseForm::class, ['handle' => 'wizard'])
        ->assertDontSeeHtml("showField('empty')")
        ->assertDontSeeHtml("showField('metadata')")
        ->update(updates: [
            'submittableFields' => ['empty' => [], 'metadata' => ['source' => true], 'name' => true, 'honeypot' => true],
            'sectionStepVisibility' => [1 => false, 2 => true],
        ])
        ->assertSet('currentStep', 2)
        ->set('fields.name.value', 'Ada')
        ->call('submit')
        ->assertHasNoErrors();

    expect(Form::find('wizard')->submissions()->first()->get('metadata'))->toBe(['source' => 'newsletter']);
});

it('honors field rules and always_save on skipped section steps', function (bool $usesSometimes) {
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(false);

    $sections = [
        ['fields' => [['handle' => 'name', 'field' => ['type' => 'short_answer', 'validate' => 'required']]]],
        ['fields' => [
            ['handle' => 'experience', 'field' => [
                'type' => 'short_answer',
                'validate' => $usesSometimes ? ['sometimes', 'required'] : ['required'],
                'if' => ['name' => 'equals Company'],
            ]],
            ['handle' => 'source', 'field' => [
                'type' => 'short_answer',
                'default' => 'newsletter',
                'always_save' => true,
                'if' => ['name' => 'equals Company'],
            ]],
        ]],
        ['fields' => [
            ['handle' => 'reason', 'field' => ['type' => 'long_answer', 'validate' => 'required']],
            ['handle' => 'referral', 'field' => [
                'type' => 'short_answer',
                'validate' => ['sometimes', 'required'],
                'if' => ['name' => 'equals Referred'],
            ]],
        ]],
        ['fields' => [['handle' => 'campaign', 'field' => ['type' => 'hidden', 'default' => 'spring']]]],
    ];

    Form::make('wizard')->set('type', 'wizard')->formFields(['sections' => $sections])->save();

    $wizard = Livewire::test(BaseForm::class, ['handle' => 'wizard'])
        ->set('submittableFields', [
            'name' => true,
            'experience' => false,
            'source' => true,
            'reason' => true,
            'referral' => false,
            'campaign' => true,
            'honeypot' => true,
        ])
        ->set('fields.name.value', 'Ada')
        ->set('fields.reason.value', 'Registration')
        ->set('sectionStepVisibility', [1 => true, 2 => false, 3 => true, 4 => false])
        ->call('nextStep')
        ->assertSet('currentStep', 3)
        ->assertDontSeeHtml('wire:click="nextStep"')
        ->call('submit')
        ->assertHasNoErrors('fields.referral.value');

    if (! $usesSometimes) {
        $wizard->assertHasErrors(['fields.experience.value' => 'required']);

        expect(Form::find('wizard')->submissions())->toHaveCount(0);

        return;
    }

    $wizard->assertHasNoErrors()->assertSee('The form was successfully submitted!');

    $submission = Form::find('wizard')->submissions()->first();

    expect($submission->get('name'))->toBe('Ada')
        ->and($submission->get('reason'))->toBe('Registration')
        ->and($submission->get('source'))->toBe('newsletter')
        ->and($submission->get('campaign'))->toBe('spring')
        ->and($submission->get('experience'))->toBeNull()
        ->and($submission->get('referral'))->toBeNull();
})->with(['sometimes' => [true], 'required only' => [false]]);

it('skips hidden field validation when a field update and submission share a request', function () {
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);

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

it('clears wizard errors for a field when it becomes hidden', function () {
    Form::make('wizard')->formFields([
        'fields' => [
            ['handle' => 'company', 'field' => ['type' => 'short_answer', 'validate' => ['sometimes', 'required']]],
            ['handle' => 'reason', 'field' => ['type' => 'long_answer', 'validate' => 'required']],
        ],
    ])->save();

    Livewire::test(BaseForm::class, ['handle' => 'wizard', 'type' => 'wizard'])
        ->set('submittableFields', ['company' => true, 'reason' => true, 'honeypot' => true])
        ->call('submit')
        ->assertHasErrors(['fields.company.value', 'fields.reason.value'])
        ->set('submittableFields.company', false)
        ->assertHasNoErrors('fields.company.value')
        ->assertHasErrors('fields.reason.value');
});

it('clears a hidden group child error and keeps visible child errors in a wizard', function (bool $formsPro) {
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn($formsPro);

    Form::make('wizard')->set('type', 'wizard')->formFields(['pages' => [
        ['id' => 'contact', 'sections' => [['fields' => [
            ['handle' => 'follow_up', 'field' => ['type' => 'short_answer', 'default' => 'email']],
            ['handle' => 'details', 'field' => ['type' => 'group', 'fields' => [
                ['handle' => 'email', 'field' => [
                    'type' => 'short_answer',
                    'validate' => ['sometimes', 'required'],
                    'if' => ['$root.follow_up' => 'equals email'],
                ]],
                ['handle' => 'name', 'field' => ['type' => 'short_answer', 'validate' => 'required']],
            ]]],
        ]]]],
        ['id' => 'confirmation', 'sections' => [['fields' => [
            ['handle' => 'note', 'field' => ['type' => 'short_answer']],
        ]]]],
    ]])->save();

    Livewire::test(BaseForm::class, ['handle' => 'wizard'])
        ->set('submittableFields', ['follow_up' => true, 'details' => ['email' => true, 'name' => true], 'note' => true, 'honeypot' => true])
        ->call('nextStep')
        ->assertHasErrors(['fields.details.value.email', 'fields.details.value.name'])
        ->update(updates: [
            'fields.follow_up.value' => 'none',
            'submittableFields.details.email' => false,
        ])
        ->assertHasNoErrors('fields.details.value.email')
        ->assertHasErrors('fields.details.value.name');
})->with(['section-based' => [false], 'Forms Pro' => [true]]);

it('clears the departed step errors on backward navigation while preserving its values', function (bool $formsPro, string $action, array $arguments) {
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn($formsPro);

    Form::make('wizard')->set('type', 'wizard')->formFields(['pages' => [
        ['id' => 'account', 'sections' => [['fields' => [
            ['handle' => 'name', 'field' => ['type' => 'short_answer', 'validate' => 'required']],
        ]]]],
        ['id' => 'details', 'show_previous_button' => true, 'sections' => [['fields' => [
            ['handle' => 'category', 'field' => ['type' => 'short_answer', 'validate' => 'required']],
            ['handle' => 'details', 'field' => ['type' => 'group', 'fields' => [
                ['handle' => 'experience', 'field' => ['type' => 'short_answer', 'validate' => 'required']],
                ['handle' => 'note', 'field' => ['type' => 'short_answer']],
            ]]],
        ]]]],
        ['id' => 'confirmation', 'sections' => [['fields' => [
            ['handle' => 'reason', 'field' => ['type' => 'short_answer']],
        ]]]],
    ]])->save();

    $errors = ['fields.category.value' => 'required', 'fields.details.value.experience' => 'required'];

    Livewire::test(BaseForm::class, ['handle' => 'wizard'])
        ->set('submittableFields', ['name' => true, 'category' => true, 'details' => ['experience' => true, 'note' => true], 'reason' => true, 'honeypot' => true])
        ->call('showStep', 2)
        ->assertHasErrors(['fields.name.value' => 'required'])
        ->assertSet('currentStep', 1)
        ->set('fields.name.value', 'Ada')
        ->call('showStep', 2)
        ->assertSet('currentStep', 2)
        ->set('fields.details.value.note', 'Keep this note')
        ->call('nextStep')
        ->assertHasErrors($errors)
        ->call($action, ...$arguments)
        ->assertSet('currentStep', 1)
        ->assertHasNoErrors()
        ->call('nextStep')
        ->assertSet('currentStep', 2)
        ->assertSet('fields.details.value.note', 'Keep this note')
        ->assertHasNoErrors()
        ->call('nextStep')
        ->assertHasErrors($errors);
})->with([
    'section wizard Back button' => [false, 'previousStep', []],
    'section wizard step title' => [false, 'showStep', [1]],
    'Forms Pro Previous button' => [true, 'previousStep', []],
    'Forms Pro step title' => [true, 'showStep', [1]],
]);

it('keeps errors from other steps when Next fails or passes', function (bool $formsPro) {
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn($formsPro);

    Form::make('wizard')->set('type', 'wizard')->formFields(['pages' => [
        ['id' => 'account', 'sections' => [['fields' => [
            ['handle' => 'name', 'field' => ['type' => 'short_answer', 'validate' => 'min:2']],
        ]]]],
        ['id' => 'contact', 'sections' => [['fields' => [
            ['handle' => 'email', 'field' => ['type' => 'email']],
        ]]]],
        ['id' => 'confirmation', 'sections' => [['fields' => [
            ['handle' => 'note', 'field' => ['type' => 'short_answer']],
        ]]]],
    ]])->save();

    Event::listen(FormSubmitted::class, function (FormSubmitted $event): void {
        if ($event->submission->form()->handle() === 'wizard') {
            throw ValidationException::withMessages([
                'name' => 'Choose a different name.',
                'email' => 'Choose a different email.',
            ]);
        }
    });

    Livewire::test(BaseForm::class, ['handle' => 'wizard'])
        ->set('submittableFields', ['name' => true, 'email' => true, 'note' => true, 'honeypot' => true])
        ->set('fields.name.value', 'Ada')
        ->call('nextStep')
        ->call('nextStep')
        ->call('submit')
        ->assertHasErrors(['fields.name.value', 'fields.email.value'])
        ->call('showStep', 1)
        ->set('fields.name.value', 'A')
        ->call('nextStep')
        ->assertSet('currentStep', 1)
        ->assertHasErrors(['fields.name.value' => 'min', 'fields.email.value'])
        ->set('fields.name.value', 'Ada')
        ->call('nextStep')
        ->assertSet('currentStep', 2)
        ->assertHasNoErrors('fields.name.value')
        ->assertHasErrors('fields.email.value')
        ->set('submittableFields.email', false)
        ->assertHasNoErrors('fields.email.value');
})->with(['section-based' => [false], 'Forms Pro' => [true]]);

it('uses a basic form for a single Forms Pro page and honors manual types without Forms Pro', function (bool $formsPro, ?string $type, ?string $override = null) {
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn($formsPro);

    Form::make('wizard')->set('type', $type)->formFields([
        'sections' => [
            [
                'display' => 'Details',
                'fields' => [['handle' => 'name', 'field' => ['type' => 'short_answer']]],
            ],
            [
                'display' => 'Feedback',
                'fields' => [['handle' => 'message', 'field' => ['type' => 'long_answer']]],
            ],
        ],
    ])->save();

    $params = array_filter(['handle' => 'wizard', 'type' => $override]);

    $wizard = Livewire::test(BaseForm::class, $params)
        ->assertSeeHtml('wire:model.live.change="fields.name.value"')
        ->assertSet('formHasMultiplePages', false)
        ->assertSet('usesFormPages', false);

    if ($formsPro || ($override ?? $type) !== 'wizard') {
        $wizard->assertSet('type', 'basic')
            ->assertSeeHtml('x-show="showSection(1)"')
            ->assertSeeHtml('x-show="showSection(2)"')
            ->assertSeeHtml("showField('message')")
            ->assertDontSeeHtml('wire:click="nextStep"');

        expect(Form::find('wizard')->get('type'))->toBe($type);

        return;
    }

    $wizard->assertSet('type', 'wizard')
        ->assertDontSeeHtml("showField('message')")
        ->assertSeeHtml('wire:click="nextStep"')
        ->set('submittableFields', ['name' => true, 'message' => true, 'honeypot' => true])
        ->call('nextStep')
        ->assertSet('currentStep', 2)
        ->assertSeeHtml("showField('message')");

    $component = $wizard->instance();

    expect($component->steps->get(2)->sections()->sole())->toBe($component->sections->get(1));
})->with([
    'saved wizard with Forms Pro' => [true, 'wizard'],
    'saved wizard without Forms Pro' => [false, 'wizard'],
    'saved basic with Forms Pro' => [true, 'basic'],
    'unset type with Forms Pro' => [true, null],
    'saved basic without Forms Pro' => [false, 'basic'],
    'wizard override with Forms Pro' => [true, 'basic', 'wizard'],
    'wizard override without Forms Pro' => [false, 'basic', 'wizard'],
]);

it('shows the form type setting only without Forms Pro', function (bool $formsPro) {
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn($formsPro);

    invade(app()->getProvider(ServiceProvider::class))->bootFormConfigFields();

    $fields = Form::extraConfigFor('wizard')['livewire_forms']['fields'];

    expect(array_key_exists('type', $fields))->toBe(! $formsPro)
        ->and($fields)->toHaveKey('theme');
})->with([
    'with Forms Pro' => [true],
    'without Forms Pro' => [false],
]);

it('skips section-based steps by number when sections share a title', function () {
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(false);

    Form::make('wizard')->set('type', 'wizard')->formFields([
        'sections' => [
            [
                'display' => 'Start',
                'instructions' => 'Enter your name to continue.',
                'fields' => [['handle' => 'name', 'field' => ['type' => 'short_answer', 'validate' => 'required']]],
            ],
            ['display' => 'Details', 'fields' => [['handle' => 'company', 'field' => ['type' => 'short_answer']]]],
            ['display' => 'Details', 'fields' => [['handle' => 'reason', 'field' => ['type' => 'long_answer', 'validate' => 'required']]]],
            ['display' => 'Internal', 'fields' => [['handle' => 'source', 'field' => ['type' => 'hidden']]]],
        ],
    ])->save();

    Livewire::test(BaseForm::class, ['handle' => 'wizard'])
        ->assertSeeHtml('x-effect="processForm"')
        ->assertSeeHtml('x-show="showSection(1)"')
        ->assertSeeHtml('-section-1-label"')
        ->assertSee('Enter your name to continue.')
        ->assertSeeHtml('-section-1-instructions"')
        ->assertDontSeeHtml('-step-1-instructions"')
        ->assertSnapshotSetStrict('fields.company.sectionNumber', 2)
        ->assertSnapshotSetStrict('fields.reason.sectionNumber', 3)
        ->assertSnapshotSetStrict('fields.source.sectionNumber', 4)
        ->assertSnapshotSetStrict('fields.source.properties.type', 'hidden')
        ->assertSnapshotSetStrict('fields.honeypot.sectionNumber', null)
        ->set('submittableFields', ['name' => true, 'company' => false, 'reason' => true, 'source' => true, 'honeypot' => true])
        ->call('showStep', 3)
        ->assertHasNoErrors()
        ->assertSet('currentStep', 1)
        ->set('sectionStepVisibility', [1 => true, 2 => false, 3 => true, 4 => false])
        ->assertSeeHtml('x-show="showStep(2)"')
        ->call('showStep', 2)
        ->assertHasNoErrors()
        ->assertSet('currentStep', 1)
        ->call('showStep', 3)
        ->assertHasErrors(['fields.name.value' => 'required'])
        ->assertSet('currentStep', 1)
        ->set('fields.name.value', 'Ada')
        ->call('showStep', 3)
        ->assertSet('currentStep', 3)
        ->assertSeeHtml('x-show="showSection(3)"')
        ->assertSeeHtml("showField('reason')")
        ->assertSeeHtml('type="submit"')
        ->call('showStep', 1)
        ->assertHasNoErrors()
        ->assertSet('currentStep', 1);

    Livewire::test(BaseForm::class, ['handle' => 'wizard'])
        ->set('sectionStepVisibility', [2 => false, 3 => false, 4 => false])
        ->assertDontSeeHtml('wire:click="nextStep"')
        ->assertSeeHtml('type="submit"');

    $wizard = Livewire::test(BaseForm::class, ['handle' => 'wizard']);

    expect($wizard->instance()->steps->get(1)->instructions())->toBeNull()
        ->and(fn () => $wizard->set('sectionStepVisibility', [1 => false, 2 => false, 3 => false, 4 => false]))
        ->toThrow(StepDoesNotExist::class, "Step 1 is invisible and can't be shown.");
});

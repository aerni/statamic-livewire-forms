<?php

use Aerni\LivewireForms\Facades\ViewManager;
use Aerni\LivewireForms\Livewire\BaseForm;
use Aerni\LivewireForms\Livewire\DynamicForm;
use Facades\Statamic\Console\Processes\Composer;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Statamic\Events\FormSubmitted;
use Statamic\Facades\Form as StatamicForm;
use Statamic\Forms\SubmissionResult;
use Statamic\Forms\SubmitForm;

beforeEach(function () {
    contactForm();
});

afterEach(function () {
    StatamicForm::find('contact')?->delete();
    StatamicForm::find('other')?->delete();
    StatamicForm::find('survey')?->delete();
    StatamicForm::find('grouped')?->delete();
});

it('renders dynamic-form successfully', function () {
    Livewire::test(DynamicForm::class, ['handle' => 'contact'])
        ->assertStatus(200);
});

it('renders a form from the package without published views', function (string $defaultView) {
    config([
        'livewire-forms.view' => $defaultView,
        'livewire-forms.view_path' => 'unpublished-forms',
    ]);

    surveyForm();

    expect(File::isDirectory(ViewManager::absoluteViewPath()))->toBeFalse();

    Livewire::test(DynamicForm::class, ['handle' => 'survey'])
        ->assertSuccessful()
        ->assertSeeHtml('wire:submit="submit"')
        ->assertSeeHtml('novalidate')
        ->assertSeeHtml('wire:model.live.change="fields.name.value"')
        ->assertSeeHtml("showField('address.street')")
        ->assertSeeHtml('x-sort');
})->with(['default', 'site-form']);

it('prefers published form and theme views over package views', function () {
    config([
        'livewire-forms.view' => 'site-form',
        'livewire-forms.view_path' => 'fallback-test-forms',
        'livewire-forms.theme' => 'site',
    ]);

    surveyForm();

    $path = ViewManager::absoluteViewPath();

    try {
        File::ensureDirectoryExists($path.'/site/fields');
        File::ensureDirectoryExists($path.'/checkout/fields');

        File::put($path.'/site-form.blade.php', '<form data-published-form>@formView("forms.basic")</form>');
        File::put($path.'/site/fields/short_answer.blade.php', '<span>Site short answer</span>');
        File::put($path.'/site/fields/currency.blade.php', '<span>Site currency</span>');
        File::put($path.'/checkout/fields/short_answer.blade.php', '<span>Checkout short answer</span>');

        Livewire::test(DynamicForm::class, ['handle' => 'survey', 'theme' => 'checkout'])
            ->assertSuccessful()
            ->assertSeeHtml('data-published-form>')
            ->assertSee('Checkout short answer')
            ->assertDontSee('Site short answer')
            ->assertSee('Site currency')
            ->assertSeeHtml('<textarea');
    } finally {
        File::deleteDirectory($path);
    }
});

it('renders basic-form successfully', function () {
    Livewire::test(BaseForm::class, ['handle' => 'contact'])
        ->assertStatus(200);
});

it('shows success and flashes the submission without persisting it when the honeypot is filled', function () {
    filledContactForm(['winnie' => 'spam'])
        ->call('submit')
        ->assertSuccessful()
        ->assertSee('The form was successfully submitted!');

    expect(session('_flash.new'))->toContain('submission');
    expect(StatamicForm::find('contact')->submissions())->toHaveCount(0);
});

it('flashes and persists a submission on successful submit', function () {
    filledContactForm()
        ->call('submit')
        ->assertSuccessful()
        ->assertSee('The form was successfully submitted!');

    expect(session('_flash.new'))->toContain('submission');
    expect(StatamicForm::find('contact')->submissions())->toHaveCount(1);
});

it('validates blueprint rules that reference other fields', function (string $type, bool $formsPro) {
    Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn($formsPro);

    $contact = ['fields' => [
        ['handle' => 'contact_method', 'field' => ['type' => 'short_answer']],
        ['handle' => 'contact', 'field' => ['type' => 'group', 'fields' => [
            ['handle' => 'email', 'field' => ['type' => 'email']],
        ]]],
        ['handle' => 'email_confirmation', 'field' => ['type' => 'email', 'validate' => [
            'required_if:contact_method,email',
            'same:contact.email',
        ]]],
    ]];
    $finish = ['fields' => [['handle' => 'note', 'field' => ['type' => 'short_answer']]]];

    StatamicForm::make('grouped')->set('type', $type)->formFields($formsPro
        ? ['pages' => [['id' => 'contact', 'sections' => [$contact]], ['id' => 'finish', 'sections' => [$finish]]]]
        : ['sections' => [$contact, $finish]])->save();

    $action = $type === 'wizard' ? 'nextStep' : 'submit';
    $form = Livewire::test(BaseForm::class, ['handle' => 'grouped'])
        ->assertSet('type', $type)
        ->set('submittableFields', [
            'contact_method' => true,
            'contact' => ['email' => true],
            'email_confirmation' => true,
            'note' => true,
            'honeypot' => true,
        ])
        ->set('fields.contact_method.value', 'email')
        ->set('fields.contact.value.email', 'ada@example.com')
        ->call($action)
        ->assertHasErrors(['fields.email_confirmation.value' => 'required_if'])
        ->set('fields.email_confirmation.value', 'different@example.com')
        ->call($action)
        ->assertHasErrors(['fields.email_confirmation.value' => 'same'])
        ->set('fields.email_confirmation.value', 'ada@example.com');

    if ($type === 'wizard') {
        $form->assertSet('currentStep', 1)
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('currentStep', 2);
    }

    $form->call('submit')
        ->assertHasNoErrors()
        ->assertSee('The form was successfully submitted!');

    expect(StatamicForm::find('grouped')->submissions()->first()->get('email_confirmation'))->toBe('ada@example.com');
})->with([
    'basic' => ['basic', false],
    'section-based wizard' => ['wizard', false],
    'Forms Pro wizard' => ['wizard', true],
]);

it('flashes the submission when FormSubmitted returns false without persisting it', function () {
    Event::listen(FormSubmitted::class, fn () => false);

    filledContactForm()
        ->call('submit')
        ->assertSuccessful()
        ->assertSee('The form was successfully submitted!');

    expect(session('_flash.new'))->toContain('submission');
    expect(StatamicForm::find('contact')->submissions())->toHaveCount(0);
});

it('ignores the FormSubmitted event of other forms submitted in the same request', function () {
    StatamicForm::make('other')->formFields([
        'fields' => [
            ['handle' => 'name', 'field' => ['type' => 'short_answer']],
        ],
    ])->save();

    Event::listen(FormSubmitted::class, function (FormSubmitted $event) {
        if ($event->submission->form()->handle() === 'contact') {
            app(SubmitForm::class)->form(StatamicForm::find('other'))->submit(['name' => 'Intruder']);
        }
    });

    filledContactForm()
        ->call('submit')
        ->assertNotDispatched('form-submitted', fn ($event, $params) => $params['data']['name'] === 'Intruder')
        ->assertDispatched('form-submitted', fn ($event, $params) => $params['data']['name'] === 'Michael');
});

it('shows the restriction message when the form is restricted', function () {
    tap(StatamicForm::find('contact'))
        ->set('close_date', now()->subDay()->format('Y-m-d H:i'))
        ->save();

    filledContactForm()
        ->call('submit')
        ->assertHasErrors('*');

    expect(StatamicForm::find('contact')->submissions())->toHaveCount(0);
});

it('maps the validation errors of the submit action to their Livewire error keys', function (array $messages, string $expectedErrorKey) {
    app()->bind(SubmitForm::class, fn () => new class($messages) extends SubmitForm
    {
        public function __construct(protected array $messages) {}

        public function submit(array $data, array $files = []): SubmissionResult
        {
            throw ValidationException::withMessages($this->messages);
        }
    });

    filledSurveyForm()
        ->call('submit')
        ->assertOnlyHasErrors($expectedErrorKey);
})->with([
    'field error' => [['name' => ['The name is invalid.']], 'fields.name.value'],
    'form-level error' => [['*' => ['This form must be submitted from an entry.']], '*'],
    'file error' => [['resume.0' => ['The resume failed to upload.']], 'fields.resume.value'],
    'indexed field error' => [['interests.0' => ['The interests are invalid.']], 'fields.interests.value'],
    'nested field error' => [['address.street' => ['The street is invalid.']], 'fields.address.value.street'],
]);

it('maps every indexed upload error onto the upload field', function () {
    app()->bind(SubmitForm::class, fn () => new class extends SubmitForm
    {
        public function submit(array $data, array $files = []): SubmissionResult
        {
            throw ValidationException::withMessages([
                'resume.0' => ['The resume must be a PDF.'],
                'resume.1' => ['The resume failed to upload.'],
            ]);
        }
    });

    filledSurveyForm()
        ->call('submit')
        ->assertOnlyHasErrors([
            'fields.resume.value' => [
                'The resume must be a PDF.',
                'The resume failed to upload.',
            ],
        ]);
});

it('applies conditions to fields inside a group', function () {
    StatamicForm::make('grouped')->formFields([
        'fields' => [
            ['handle' => 'address', 'field' => ['type' => 'group', 'fields' => [
                ['handle' => 'city', 'field' => ['type' => 'short_answer']],
                ['handle' => 'street', 'field' => [
                    'type' => 'short_answer',
                    'validate' => 'sometimes|required',
                    'if' => ['city' => 'equals London'],
                ]],
                ['handle' => 'location', 'field' => ['type' => 'group', 'fields' => [
                    ['handle' => 'city', 'field' => [
                        'type' => 'short_answer',
                        'if' => ['city' => 'equals London'],
                    ]],
                ]]],
            ]]],
        ],
    ])->save();

    Livewire::test(BaseForm::class, ['handle' => 'grouped'])
        ->assertSee("showField('address.street')", false)
        ->assertSee("showField('address.location.city')", false)
        ->set('submittableFields', [
            'address' => [
                'street' => false,
                'location' => [
                    'city' => false,
                ],
            ],
            'honeypot' => true,
        ])
        ->set('fields.address.value', [
            'city' => 'Paris',
            'street' => '',
            'location' => ['city' => 'Paris'],
        ])
        ->assertSee("showField('address.location.city')", false)
        ->call('submit')
        ->assertHasNoErrors();

    expect(StatamicForm::find('grouped')->submissions()->first()->get('address'))->toEqual([
        'city' => 'Paris',
    ]);
});

it('still validates a visible field inside a group', function () {
    StatamicForm::make('grouped')->formFields([
        'fields' => [
            ['handle' => 'address', 'field' => ['type' => 'group', 'fields' => [
                ['handle' => 'street', 'field' => ['type' => 'short_answer', 'validate' => 'required']],
            ]]],
        ],
    ])->save();

    Livewire::test(BaseForm::class, ['handle' => 'grouped'])
        ->set('submittableFields', [
            'address' => [
                'street' => true,
            ],
            'honeypot' => true,
        ])
        ->set('fields.address.value', ['street' => ''])
        ->call('submit')
        ->assertHasErrors('fields.address.value.street');
});

it('leaves a hidden field out of the layout and still submits its value', function () {
    StatamicForm::make('grouped')->formFields([
        'fields' => [
            ['handle' => 'campaign', 'field' => ['type' => 'hidden', 'default' => 'spring']],
            ['handle' => 'address', 'field' => ['type' => 'group', 'fields' => [
                ['handle' => 'street', 'field' => ['type' => 'short_answer', 'display' => 'Street']],
                ['handle' => 'source', 'field' => ['type' => 'hidden', 'display' => 'Source', 'default' => 'newsletter']],
            ]]],
        ],
    ])->save();

    Livewire::test(BaseForm::class, ['handle' => 'grouped'])
        ->assertSuccessful()
        ->assertSee("showField('address.street')", false)
        ->assertDontSee("showField('campaign')", false)
        ->assertDontSee("showField('address.source')", false)
        ->set('submittableFields', [
            'campaign' => true,
            'address' => [
                'street' => true,
                'source' => true,
            ],
            'honeypot' => true,
        ])
        ->set('fields.address.value.street', 'Main')
        ->call('submit')
        ->assertHasNoErrors();

    $submission = StatamicForm::find('grouped')->submissions()->first();

    expect($submission->get('campaign'))->toBe('spring')
        ->and($submission->get('address'))->toEqual([
            'street' => 'Main',
            'source' => 'newsletter',
        ]);
});

it('drops a group when the group itself is excluded', function () {
    StatamicForm::make('grouped')->formFields([
        'fields' => [
            ['handle' => 'name', 'field' => ['type' => 'short_answer']],
            ['handle' => 'address', 'field' => ['type' => 'group', 'fields' => [
                ['handle' => 'street', 'field' => ['type' => 'short_answer']],
                ['handle' => 'city', 'field' => ['type' => 'short_answer']],
            ]]],
        ],
    ])->save();

    Livewire::test(BaseForm::class, ['handle' => 'grouped'])
        ->set('submittableFields', [
            'name' => true,
            'address' => false,
            'honeypot' => true,
        ])
        ->set('fields.name.value', 'Ada')
        ->set('fields.address.value', [
            'street' => '',
            'city' => 'Paris',
        ])
        ->call('submit')
        ->assertHasNoErrors();

    $submission = StatamicForm::find('grouped')->submissions()->first();

    expect($submission->get('name'))->toBe('Ada')
        ->and($submission->get('address'))->toEqual([]);
});

function contactForm(): void
{
    StatamicForm::make('contact')->formFields([
        'fields' => [
            ['handle' => 'name', 'field' => ['type' => 'short_answer']],
            ['handle' => 'email', 'field' => ['type' => 'short_answer']],
            ['handle' => 'message', 'field' => ['type' => 'long_answer']],
        ],
    ])->honeypot('winnie')->save();
}

function filledContactForm(array $values = []): \Livewire\Features\SupportTesting\Testable
{
    $component = Livewire::test(BaseForm::class, ['handle' => 'contact'])
        ->set('submittableFields', [
            'name' => true,
            'email' => true,
            'message' => true,
            'winnie' => true,
        ]);

    foreach ([
        'name' => 'Michael',
        'email' => 'michael@example.com',
        'message' => 'Hello',
        ...$values,
    ] as $handle => $value) {
        $component->set("fields.{$handle}.value", $value);
    }

    return $component;
}

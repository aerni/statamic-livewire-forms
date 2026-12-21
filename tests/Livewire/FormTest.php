<?php

use Aerni\LivewireForms\Livewire\BaseForm;
use Aerni\LivewireForms\Livewire\DynamicForm;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Statamic\Events\FormSubmitted;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Form as StatamicForm;
use Statamic\Facades\Site;
use Statamic\Forms\SendEmails;

beforeEach(function () {
    Blueprint::makeFromFields([
        'name' => ['type' => 'text', 'display' => 'Name'],
        'email' => ['type' => 'text', 'display' => 'Email'],
        'message' => ['type' => 'textarea', 'display' => 'Message'],
    ])->setHandle('contact')->setNamespace('forms')->save();

    StatamicForm::make('contact')
        ->honeypot('winnie')
        ->save();
});

afterEach(function () {
    Blueprint::find('forms.contact')?->delete();
    StatamicForm::find('contact')?->delete();
});

it('renders dynamic-form successfully', function () {
    Livewire::test(DynamicForm::class, ['handle' => 'contact'])
        ->assertStatus(200);
});

it('renders basic-form successfully', function () {
    Livewire::test(BaseForm::class, ['handle' => 'contact'])
        ->assertStatus(200);
});

it('shows success and does not persist a submission when the honeypot is filled', function () {
    filledContactForm(['winnie' => 'spam'])
        ->call('submit')
        ->assertSuccessful()
        ->assertSee('The form was successfully submitted!');

    expect(session('_flash.new'))->not->toContain('submission');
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

it('flashes the submission when FormSubmitted returns false without persisting it', function () {
    Event::listen(FormSubmitted::class, fn () => false);

    filledContactForm()
        ->call('submit')
        ->assertSuccessful()
        ->assertSee('The form was successfully submitted!');

    expect(session('_flash.new'))->toContain('submission');
    expect(StatamicForm::find('contact')->submissions())->toHaveCount(0);
});

it('sends the emails using the current site when the referrer matches no site', function (?string $referrer) {
    Bus::fake(SendEmails::class);

    Site::setSites([
        'german' => ['name' => 'Deutsch', 'url' => 'http://localhost/de', 'locale' => 'de_CH'],
        'french' => ['name' => 'Français', 'url' => 'http://localhost/fr', 'locale' => 'fr_FR'],
    ]);
    Site::setCurrent('french');

    if ($referrer) {
        session()->put('_previous.url', $referrer);
    }

    filledContactForm()->call('submit')->assertSuccessful()->assertHasNoErrors();

    expect(StatamicForm::find('contact')->submissions())->toHaveCount(1);

    Bus::assertDispatched(SendEmails::class, fn (SendEmails $job) => invade($job)->site->handle() === 'french');
})->with([
    'bare site root' => 'http://localhost/',
    'no referrer' => null,
]);

it('sends the emails using the site of the referrer when it matches a site', function () {
    Bus::fake(SendEmails::class);

    Site::setSites([
        'german' => ['name' => 'Deutsch', 'url' => 'http://localhost/de', 'locale' => 'de_CH'],
        'french' => ['name' => 'Français', 'url' => 'http://localhost/fr', 'locale' => 'fr_FR'],
    ]);
    Site::setCurrent('french');

    session()->put('_previous.url', 'http://localhost/de/kontakt');

    filledContactForm()
        ->call('submit')
        ->assertHasNoErrors();

    Bus::assertDispatched(SendEmails::class, fn (SendEmails $job) => invade($job)->site->handle() === 'german');
});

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

<?php

use Aerni\LivewireForms\Exceptions\ReadOnlyPropertyException;
use Aerni\LivewireForms\Fields;
use Aerni\LivewireForms\Fieldtypes\Captcha as CaptchaFieldtype;
use Aerni\LivewireForms\Fieldtypes\Forms\Captcha as CaptchaFormFieldtype;
use Aerni\LivewireForms\Fieldtypes\Forms\Hidden as HiddenFormFieldtype;
use Aerni\LivewireForms\Livewire\BaseForm;
use Aerni\LivewireForms\ServiceProvider;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\Livewire;
use Statamic\Facades\Fieldset;
use Statamic\Facades\Form as StatamicForm;
use Statamic\Facades\YAML;
use Statamic\Forms\DeleteTemporaryFiles;
use Statamic\Forms\Form;

beforeEach(function () {
    surveyForm();
});

afterEach(function () {
    StatamicForm::find('survey')?->delete();
    StatamicForm::find('gated')?->delete();
});

it('renders every fieldtype', function () {
    $component = Livewire::test(BaseForm::class, ['handle' => 'survey'])
        ->assertSuccessful()
        ->assertSee('autocomplete="name"', false)
        ->assertSee('autocomplete="email"', false)
        ->assertSee('autocomplete="tel"', false)
        ->assertSee('autocomplete="url"', false)
        ->assertSee('type="email"', false)
        ->assertSee('type="tel"', false)
        ->assertSee('type="url"', false)
        ->assertSee('type="date"', false)
        ->assertSee('type="time"', false)
        ->assertSee('min="0"', false)
        ->assertSee('max="120"', false)
        ->assertSee('inputmode="decimal"', false)
        ->assertSee('USD', false)
        ->assertDontSeeHtml('step="1"')
        ->assertSee('<strong>read</strong>', false)
        ->assertSee('x-sort', false)
        ->assertSee('Speed', false)
        ->assertSee('Quality', false);

    $fields = $component->instance()->fields;
    $rules = $fields->get('schedule')->rules['fields.schedule.value.starts_at'];

    expect($fields->except('honeypot')->map(fn ($field) => $field::class)->all())->toEqual([
        'name' => Fields\ShortAnswer::class,
        'about' => Fields\LongAnswer::class,
        'topic' => Fields\Dropdown::class,
        'color' => Fields\MultiChoice::class,
        'interests' => Fields\Checkboxes::class,
        'newsletter' => Fields\Toggle::class,
        'recommend' => Fields\YesNo::class,
        'birthday' => Fields\DatePicker::class,
        'alarm' => Fields\TimePicker::class,
        'age' => Fields\Number::class,
        'price' => Fields\Currency::class,
        'country' => Fields\Dictionary::class,
        'rating' => Fields\StarRating::class,
        'score' => Fields\OpinionScale::class,
        'priorities' => Fields\Ranking::class,
        'style' => Fields\ImageChoice::class,
        'resume' => Fields\Upload::class,
        'address' => Fields\Group::class,
        'schedule' => Fields\Group::class,
        'full_name' => Fields\Name::class,
        'email' => Fields\Email::class,
        'phone' => Fields\Phone::class,
        'website' => Fields\Website::class,
        'intro' => Fields\Heading::class,
        'terms' => Fields\Paragraph::class,
        'notice' => Fields\Banner::class,
        'gap' => Fields\Spacer::class,
    ])
        ->and($rules)->toContain('date_format:H:i')
        ->and(collect($rules)->every(fn ($rule) => is_string($rule)))->toBeTrue();
});

it('resolves field views by type unless explicitly overridden', function () {
    StatamicForm::make('survey')->formFields([
        'fields' => [
            ['handle' => 'ranking', 'field' => [
                'type' => 'checkboxes',
                'options' => ['speed' => 'Speed', 'quality' => 'Quality'],
            ]],
            ['handle' => 'notes', 'field' => ['type' => 'short_answer', 'view' => 'long_answer']],
            ['handle' => 'details', 'field' => ['type' => 'short_answer', 'view' => 'long_answer']],
        ],
    ])->save();

    $form = new class extends BaseForm
    {
        public function mountedFields(Collection $fields): void
        {
            $fields->get('details')->view('default');
        }
    };

    $component = Livewire::test($form, ['handle' => 'survey']);
    $fields = $component->instance()->fields;

    expect($fields->get('ranking')->view)->toBe('fields/checkboxes')
        ->and($fields->get('notes')->view)->toBe('fields.long_answer')
        ->and($fields->get('details')->view)->toBe('fields.default');
});

it('starts checkboxes with an empty selection when the default is null', function () {
    $form = new class extends BaseForm
    {
        public function mountedFields(Collection $fields): void
        {
            $fields->get('interests')->default(null);
        }
    };

    $component = Livewire::test($form, ['handle' => 'survey']);

    $component
        ->assertSnapshotSetStrict('fields.interests.value', [])
        ->set('submittableFields', $component->instance()->fields->map(fn () => true)->all())
        ->set('fields.interests.value', ['design'])
        ->assertSnapshotSetStrict('fields.interests.value', ['design'])
        ->set('fields.interests.value', [])
        ->assertSnapshotSetStrict('fields.interests.value', []);
});

it('uses an empty list for null defaults on list fields', function () {
    $form = new class extends BaseForm
    {
        public function mountedFields(Collection $fields): void
        {
            $fields->get('topic')->multiple(true)->default(null);
            $fields->get('resume')->default(null);
            $fields->get('country')->default(null);
        }
    };

    Livewire::test($form, ['handle' => 'survey'])
        ->assertSnapshotSetStrict('fields.topic.value', [])
        ->assertSnapshotSetStrict('fields.resume.value', [])
        ->assertSnapshotSetStrict('fields.priorities.value', ['speed', 'quality'])
        ->assertSnapshotSetStrict('fields.country.value', null);
});

it('uses Statamic Dictionary selection settings', function () {
    $dictionary = ['type' => 'dictionary', 'dictionary' => 'countries', 'placeholder' => 'Choose a country'];

    StatamicForm::make('survey')->formFields([
        'fields' => [
            ['handle' => 'country', 'field' => [...$dictionary, 'multiple' => false, 'max_items' => 2]],
            ['handle' => 'origin', 'field' => [...$dictionary, 'multiple' => true, 'max_items' => 1]],
            ['handle' => 'countries', 'field' => [...$dictionary, 'multiple' => true, 'max_items' => 2]],
            ['handle' => 'destinations', 'field' => $dictionary],
        ],
    ])->save();

    $component = Livewire::test(BaseForm::class, ['handle' => 'survey']);

    expect(fn () => $component->instance()->fields->get('country')->multiple(true))
        ->toThrow(ReadOnlyPropertyException::class);

    $component
        ->assertSnapshotSetStrict('fields.country.value', null)
        ->assertSnapshotSetStrict('fields.origin.value', null)
        ->assertSnapshotSetStrict('fields.countries.value', [])
        ->assertSnapshotSetStrict('fields.destinations.value', [])
        ->set('submittableFields', $component->instance()->fields->map(fn () => true)->all())
        ->set('fields.countries.value', ['CHE', 'GBR'])
        ->assertHasNoErrors()
        ->set('fields.countries.value', ['CHE', 'GBR', 'USA'])
        ->assertHasErrors(['fields.countries.value' => 'max']);
});

it('normalizes list values independently of their defaults', function () {
    $form = new class extends BaseForm
    {
        public function mountedFields(Collection $fields): void
        {
            $fields->get('interests')
                ->default(null)
                ->value([9 => 'design', 2 => 'tech']);

            $fields->get('topic')
                ->default('support')
                ->multiple(true)
                ->value([9 => 'sales', 2 => 'support']);
        }
    };

    Livewire::test($form, ['handle' => 'survey'])
        ->assertSnapshotSetStrict('fields.interests.properties.default', null)
        ->assertSnapshotSetStrict('fields.interests.value', ['design', 'tech'])
        ->assertSnapshotSetStrict('fields.topic.properties.default', 'support')
        ->assertSnapshotSetStrict('fields.topic.value', ['sales', 'support']);
});

it('normalizes a prefilled list inside a group', function () {
    Livewire::test(ListValueForm::class, ['handle' => 'list-values'])
        ->assertSnapshotSetStrict('fields.details.value', [
            'services' => ['website', 'branding'],
            'note' => 'Keep this key',
        ]);
});

it('lets a scalar list value reach array validation', function () {
    $component = Livewire::test(ListValueForm::class, ['handle' => 'list-values']);

    $component
        ->set('submittableFields', $component->instance()->fields->map(fn () => true)->all())
        ->set('fields.topics.value', 'layout')
        ->assertHasErrors(['fields.topics.value' => 'array']);
});

it('renders heading subheadings and paragraphs as plain text', function () {
    StatamicForm::make('survey')->formFields([
        'fields' => [
            ['handle' => 'intro', 'field' => [
                'type' => 'heading',
                'display' => 'Before you start',
                'subheading' => 'This takes <em>five minutes</em>.',
            ]],
            ['handle' => 'copy', 'field' => [
                'type' => 'paragraph',
                'display' => 'Internal paragraph label',
                'text' => 'Read the <a href="/details">details</a>.',
            ]],
        ],
    ])->save();

    $component = Livewire::test(BaseForm::class, ['handle' => 'survey']);
    $fields = $component->instance()->fields;

    $component
        ->assertSeeHtml('<div id="'.$fields->get('intro')->id.'"')
        ->assertSeeHtml('<div id="'.$fields->get('copy')->id.'"')
        ->assertSeeText('Before you start')
        ->assertSeeHtml('This takes &lt;em&gt;five minutes&lt;/em&gt;.')
        ->assertSeeHtml('Read the &lt;a href=&quot;/details&quot;&gt;details&lt;/a&gt;.')
        ->assertDontSeeText('Internal paragraph label');
});

it('describes image choices with help text and validation errors', function () {
    $options = [['key' => 'light', 'label' => 'Light'], ['key' => 'dark', 'label' => 'Dark']];

    StatamicForm::make('survey')->formFields([
        'fields' => [
            ['handle' => 'required_single', 'field' => [
                'type' => 'image_choice',
                'required' => true,
                'options' => $options,
                'instructions' => 'Pick your preferred theme.',
                'instructions_position' => 'below',
            ]],
            ['handle' => 'required_multiple', 'field' => ['type' => 'image_choice', 'multiple' => true, 'validate' => ['required'], 'options' => $options]],
        ],
    ])->save();

    $component = Livewire::test(BaseForm::class, ['handle' => 'survey']);
    $fields = $component->instance()->fields;
    $singleId = $fields->get('required_single')->id;
    $multipleId = $fields->get('required_multiple')->id;

    $component
        ->assertSeeText('Pick your preferred theme.')
        ->assertSeeHtml('id="'.$singleId.'-instructions"')
        ->assertSeeHtml('aria-describedby="'.$singleId.'-instructions"')
        ->assertDontSeeHtml('aria-describedby="'.$multipleId.'-instructions"')
        ->assertDontSeeHtml('-choice-hint')
        ->set('submittableFields', $fields->map(fn () => true)->all())
        ->set('fields.required_single.value', 'light')
        ->assertHasNoErrors()
        ->set('fields.required_single.value', '')
        ->assertHasErrors(['fields.required_single.value' => 'required'])
        ->assertSeeHtml('id="'.$singleId.'-error"')
        ->assertSeeHtml('aria-describedby="'.$singleId.'-error"')
        ->assertDontSeeHtml('aria-describedby="'.$singleId.'-instructions"');
});

it('keeps a cleared optional image choice empty until the form is reset', function () {
    StatamicForm::make('survey')->formFields([
        'fields' => [
            ['handle' => 'style', 'field' => [
                'type' => 'image_choice',
                'default' => 'light',
                'options' => [['key' => 'light', 'label' => 'Light'], ['key' => 'dark', 'label' => 'Dark']],
            ]],
        ],
    ])->save();

    Livewire::test(BaseForm::class, ['handle' => 'survey'])
        ->assertSnapshotSetStrict('fields.style.value', 'light')
        ->set('submittableFields', ['style' => true, 'honeypot' => true])
        ->set('fields.style.value', '')
        ->assertSnapshotSetStrict('fields.style.value', '')
        ->call('$refresh')
        ->assertSnapshotSetStrict('fields.style.value', '')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSnapshotSetStrict('fields.style.value', 'light');

    $submission = StatamicForm::find('survey')->submissions()->first();

    expect($submission->get('style'))->toBe('')
        ->and(YAML::file($submission->path()))->not->toHaveKey('style');
});

it('keeps ranking order when mounting, updating, and resetting', function () {
    $component = Livewire::test(RankingValueForm::class, ['handle' => 'ranking-values']);

    $component
        ->assertSnapshotSetStrict('fields.priorities.value', ['quality', 0])
        ->assertSnapshotSetStrict('fields.details.value.priorities', ['speed', 0])
        ->set('submittableFields', $component->instance()->fields->map(fn () => true)->all())
        ->set('fields.priorities.value', [6 => 0, 3 => 'quality'])
        ->set('fields.details.value.priorities', [8 => 0, 1 => 'speed'])
        ->assertSnapshotSetStrict('fields.priorities.value', [0, 'quality'])
        ->assertSnapshotSetStrict('fields.details.value.priorities', [0, 'speed'])
        ->call('resetForm')
        ->assertSnapshotSetStrict('fields.priorities.value', ['quality', 0])
        ->assertSnapshotSetStrict('fields.details.value.priorities', ['speed', 0]);
});

it('maps field models by their full handle path', function () {
    $form = new class extends BaseForm
    {
        protected array $models = [
            'street' => Fields\LongAnswer::class,
            'billing.address.street' => Fields\Email::class,
        ];

        #[Computed(true)]
        public function form(): Form
        {
            $street = ['handle' => 'street', 'field' => ['type' => 'short_answer']];
            $address = ['handle' => 'address', 'field' => ['type' => 'group', 'fields' => [$street]]];

            return StatamicForm::make($this->handle)->formFields([
                'fields' => [
                    $street,
                    $address,
                    ['handle' => 'billing', 'field' => ['type' => 'group', 'fields' => [$address]]],
                ],
            ]);
        }

        public function streetModels(): array
        {
            $address = $this->fields->get('address');
            $billingAddress = $this->fields->get('billing')->fields()->get('address');

            return [
                'street' => $this->fields->get('street')::class,
                'address.street' => $address->fields()->get('street')::class,
                'billing.address.street' => $billingAddress->fields()->get('street')::class,
            ];
        }
    };

    Livewire::test($form, ['handle' => 'model-paths'])
        ->call('streetModels')
        ->assertReturned([
            'street' => Fields\LongAnswer::class,
            'address.street' => Fields\ShortAnswer::class,
            'billing.address.street' => Fields\Email::class,
        ]);
});

it('does not apply a model configured on the old fieldtype to the form field', function () {
    $provider = app()->getProvider(ServiceProvider::class);
    $published = [
        CaptchaFieldtype::class => Fields\ShortAnswer::class,
        \Statamic\Fieldtypes\Hidden::class => Fields\ShortAnswer::class,
    ];

    config(['livewire-forms.models' => $published]);
    invade($provider)->bootFieldModels();

    expect(config('livewire-forms.models')[CaptchaFormFieldtype::class])->toBe(Fields\Captcha::class)
        ->and(config('livewire-forms.models')[CaptchaFieldtype::class])->toBe(Fields\ShortAnswer::class)
        ->and(config('livewire-forms.models')[HiddenFormFieldtype::class])->toBe(Fields\Hidden::class)
        ->and(config('livewire-forms.models')[\Statamic\Fieldtypes\Hidden::class])->toBe(Fields\ShortAnswer::class);

    config(['livewire-forms.models' => data_get(require __DIR__.'/../../config/livewire-forms.php', 'models')]);
    invade($provider)->bootFieldModels();
});

it('binds a currency field inside a group from the config', function () {
    StatamicForm::make('priced')->formFields([
        'fields' => [
            ['handle' => 'details', 'field' => [
                'type' => 'group',
                'display' => 'Details',
                'fields' => [
                    ['handle' => 'budget', 'field' => [
                        'type' => 'currency',
                        'display' => 'Currency',
                        'currency' => 'CHF',
                    ]],
                    ['handle' => 'costs', 'field' => [
                        'type' => 'group',
                        'display' => 'Costs',
                        'fields' => [
                            ['handle' => 'budget', 'field' => [
                                'type' => 'currency',
                                'display' => 'Nested currency',
                                'currency' => 'EUR',
                            ]],
                        ],
                    ]],
                ],
            ]],
        ],
    ])->save();

    $markup = preg_replace('/wire:snapshot="[^"]*"/', '', Livewire::test(BaseForm::class, ['handle' => 'priced'])
        ->call('$refresh')
        ->html());

    expect($markup)->toContain('details-budget-currency')
        ->and($markup)->toContain('details-costs-budget-currency')
        ->and($markup)->toContain('>€</div>')
        ->and(substr_count($markup, 'CHF'))->toBe(1)
        ->and(substr_count($markup, 'EUR'))->toBe(1);

    StatamicForm::find('priced')->delete();
});

it('omits a currency symbol that repeats the currency code', function () {
    StatamicForm::make('priced')->formFields([
        'fields' => [
            ['handle' => 'budget', 'field' => [
                'type' => 'currency',
                'display' => 'Currency',
                'currency' => 'CHF',
            ]],
        ],
    ])->save();

    $markup = preg_replace('/wire:snapshot="[^"]*"/', '', Livewire::test(BaseForm::class, ['handle' => 'priced'])->html());

    expect(substr_count($markup, 'CHF'))->toBe(1);

    StatamicForm::find('priced')->delete();
});

it('renders and validates the currency step', function (
    string $currency,
    string $step,
    string $placeholder,
    string $valid,
    string $invalid,
    array $config = [],
) {
    StatamicForm::make('survey')->formFields([
        'fields' => [
            ['handle' => 'budget', 'field' => ['type' => 'currency', 'currency' => $currency, ...$config]],
        ],
    ])->save();

    $component = Livewire::test(BaseForm::class, ['handle' => 'survey']);

    $component
        ->assertSee('type="number"', false)
        ->assertSee('step="'.$step.'"', false)
        ->assertSee('placeholder="'.$placeholder.'"', false)
        ->set('submittableFields', $component->instance()->fields->map(fn () => true)->all())
        ->set('fields.budget.value', $valid)
        ->assertHasNoErrors()
        ->set('fields.budget.value', $invalid)
        ->assertHasErrors(['fields.budget.value' => 'decimal'])
        ->call('submit')
        ->assertHasErrors(['fields.budget.value' => 'decimal'])
        ->assertSee('decimal places');
})->with([
    ['JPY', '1', '0', '12', '12.0'],
    ['EUR', '0.01', '0.00', '12.34', '12.345'],
    ['EUR', '0.01', '0.00', '0.00', '0.000'],
    ['KWD', '0.001', '0.000', '12.345', '12.3456'],
    ['JPY', '1', '0', '12', '12.1', ['step' => 'any']],
    ['EUR', '0.01', '0.00', '12.34', '12.345', ['step' => 0.1, 'placeholder' => 'Enter an amount']],
]);

it('persists a submission with every fieldtype', function () {
    filledSurveyForm([
        'about' => 'Hello there',
        'topic' => 'support',
        'color' => 'blue',
        'interests' => ['tech', 'design'],
        'newsletter' => true,
        'recommend' => 'yes',
        'birthday' => '1990-04-24',
        'alarm' => '07:30',
        'age' => 32,
        'price' => 19.99,
        'country' => 'GBR',
        'rating' => 4,
        'score' => 7,
        'priorities' => ['quality', 'speed'],
        'style' => 'dark',
        'address' => ['street' => 'Milson Road', 'city' => 'London'],
        'full_name' => 'Michael',
        'email' => 'michael@example.com',
        'phone' => '5551234567',
        'website' => 'https://example.com',
    ])
        ->call('submit')
        ->assertSuccessful()
        ->assertSee('The form was successfully submitted!');

    $submission = StatamicForm::find('survey')->submissions()->first();

    expect($submission->get('name'))->toBe('Michael')
        ->and($submission->get('about'))->toBe('Hello there')
        ->and($submission->get('topic'))->toBe('support')
        ->and($submission->get('color'))->toBe('blue')
        ->and($submission->get('interests'))->toBe(['tech', 'design'])
        ->and($submission->get('newsletter'))->toBeTrue()
        ->and($submission->get('recommend'))->toBe('yes')
        ->and($submission->get('birthday'))->toBe('1990-04-24')
        ->and($submission->get('alarm'))->toBe('07:30')
        ->and($submission->get('age'))->toBe(32)
        ->and($submission->get('price'))->toBe(19.99)
        ->and($submission->get('country'))->toBe('GBR')
        ->and($submission->get('rating'))->toBe(4)
        ->and($submission->get('score'))->toBe(7)
        ->and($submission->get('priorities'))->toBe(['quality', 'speed'])
        ->and($submission->get('style'))->toBe('dark')
        ->and($submission->get('address'))->toBe(['street' => 'Milson Road', 'city' => 'London'])
        ->and($submission->get('schedule'))->toBe(['starts_at' => '09:15'])
        ->and($submission->get('full_name'))->toBe('Michael')
        ->and($submission->get('email'))->toBe('michael@example.com')
        ->and($submission->get('phone'))->toBe('5551234567')
        ->and($submission->get('website'))->toBe('https://example.com');
});

it('uploads files through the upload fieldtype', function () {
    /* Statamic deletes the temporary files of non-stored upload fields after the emails have been sent. */
    Bus::fake(DeleteTemporaryFiles::class);

    filledSurveyForm(['resume' => [UploadedFile::fake()->create('resume.pdf', 100)]])
        ->call('submit')
        ->assertSuccessful()
        ->assertSee('The form was successfully submitted!');

    $submission = StatamicForm::find('survey')->submissions()->first();

    expect($submission->get('resume'))->toBe(["{$submission->id()}/resume/resume.pdf"]);

    Storage::disk(config('statamic.system.file_uploads_disk', 'local'))
        ->assertExists("statamic/form-uploads/{$submission->id()}/resume/resume.pdf");
});

it('renders captcha from the form field and leaves the response out of the submission', function () {
    config(['livewire-forms.captcha.key' => 'site-key']);
    Validator::extend('captcha', fn () => true);

    StatamicForm::make('gated')->formFields([
        'fields' => [
            ['handle' => 'name', 'field' => ['type' => 'short_answer']],
            ['handle' => 'challenge', 'field' => ['type' => 'captcha', 'display' => 'Captcha']],
            ['handle' => 'details', 'field' => ['type' => 'group', 'fields' => [
                ['handle' => 'nested', 'field' => ['type' => 'captcha', 'display' => 'Nested']],
            ]]],
        ],
    ])->honeypot('winnie')->save();

    Livewire::test(BaseForm::class, ['handle' => 'gated'])
        ->tap(fn ($component) => expect($component->instance()->fields->get('challenge'))->toBeInstanceOf(Fields\Captcha::class))
        ->set('submittableFields', [
            'name' => true,
            'challenge' => true,
            'details' => ['nested' => true],
            'winnie' => true,
        ])
        ->set('fields.name.value', 'Ada')
        ->set('fields.challenge.value', 'token')
        ->set('fields.details.value.nested', 'nested-token')
        ->call('submit')
        ->assertSuccessful();

    $submission = StatamicForm::find('gated')->submissions()->first();

    expect($submission->get('name'))->toBe('Ada')
        ->and($submission->get('challenge'))->toBeNull()
        ->and($submission->get('details'))->toEqual([]);
});

it('renders legacy fields imported from a fieldset', function () {
    Fieldset::make('legacy_inputs')->setContents([
        'title' => 'Legacy inputs',
        'fields' => [
            ['handle' => 'age', 'field' => ['type' => 'integer', 'display' => 'Age']],
            ['handle' => 'color', 'field' => ['type' => 'radio', 'display' => 'Color', 'options' => ['red' => 'Red', 'blue' => 'Blue']]],
            ['handle' => 'topic', 'field' => ['type' => 'select', 'display' => 'Topic', 'options' => ['support' => 'Support', 'sales' => 'Sales']]],
            ['handle' => 'about', 'field' => ['type' => 'textarea', 'display' => 'About']],
            ['handle' => 'note', 'field' => ['type' => 'text', 'display' => 'Note']],
        ],
    ])->save();

    StatamicForm::make('imported')->formFields([
        'fields' => [
            ['import' => 'legacy_inputs'],
        ],
    ])->save();

    $fields = Livewire::test(BaseForm::class, ['handle' => 'imported'])
        ->assertSuccessful()
        ->instance()->fields;

    expect($fields->except('honeypot')->map(fn ($field) => $field::class)->all())->toEqual([
        'age' => Fields\Number::class,
        'color' => Fields\MultiChoice::class,
        'topic' => Fields\Dropdown::class,
        'about' => Fields\LongAnswer::class,
        'note' => Fields\ShortAnswer::class,
    ]);

    StatamicForm::find('imported')?->delete();
    Fieldset::find('legacy_inputs')?->delete();
});

final class ListValueForm extends BaseForm
{
    #[Computed(true)]
    public function form(): Form
    {
        return StatamicForm::make($this->handle)->formFields([
            'fields' => [
                ['handle' => 'topics', 'field' => [
                    'type' => 'checkboxes',
                    'validate' => ['array'],
                    'options' => ['layout' => 'Layout'],
                ]],
                ['handle' => 'details', 'field' => [
                    'type' => 'group',
                    'fields' => [
                        ['handle' => 'services', 'field' => [
                            'type' => 'dropdown',
                            'multiple' => true,
                            'options' => ['branding' => 'Branding', 'website' => 'Website'],
                        ]],
                        ['handle' => 'note', 'field' => ['type' => 'text']],
                    ],
                ]],
            ],
        ]);
    }

    public function mountedFields(Collection $fields): void
    {
        $fields->get('details')->value([
            'services' => [7 => 'website', 3 => 'branding'],
            'note' => 'Keep this key',
        ]);
    }
}

final class RankingValueForm extends BaseForm
{
    #[Computed(true)]
    public function form(): Form
    {
        $ranking = ['type' => 'ranking', 'options' => [0 => 'Cost', 'speed' => 'Speed', 'quality' => 'Quality']];

        return StatamicForm::make($this->handle)->formFields([
            'fields' => [
                ['handle' => 'priorities', 'field' => $ranking],
                ['handle' => 'details', 'field' => [
                    'type' => 'group',
                    'fields' => [
                        ['handle' => 'priorities', 'field' => $ranking],
                    ],
                ]],
            ],
        ]);
    }

    public function mountedFields(Collection $fields): void
    {
        $fields->get('priorities')->default([9 => 'quality', 2 => 0]);

        $fields->get('details')->default([
            'priorities' => [7 => 'speed', 4 => 0],
        ]);
    }
}

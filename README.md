![Statamic](https://flat.badgen.net/badge/Statamic/6.44.2%2B/FF269E) ![Packagist version](https://flat.badgen.net/packagist/v/aerni/livewire-forms/latest) ![Packagist Total Downloads](https://flat.badgen.net/packagist/dt/aerni/livewire-forms)

# Livewire Forms
This addon provides a powerful framework to use Statamic forms with Laravel Livewire. No more submitting your form with AJAX or dealing with funky client-side validation libraries. Livewire Forms is a powerhouse that will make your life soooo much easier!

## Features
- Build forms with Statamic Forms 2.0 fieldtypes
- Build wizards with Forms Pro pages and page rules, or with sections on standard forms
- Real-time validation with fine-grained control over each field
- No need for a client-side form validation library
- One source of truth for your validation rules
- Spam protection with Google reCAPTCHA v2 and honeypot field
- Support for display conditions set in your form blueprint
- Multi-site support; translate your form display labels, instructions, placeholders, etc.
- Configured and styled form views

## Installation

Livewire Forms 11 requires Statamic `^6.44.2`.

Install the addon using Composer:

```bash
composer require aerni/livewire-forms
```

Publish the config of the package (optional):

```bash
php please vendor:publish --tag=livewire-forms-config
```

## Manually bundling Livewire and Alpine

If you are [manually bundling Livewire and Alpine](https://livewire.laravel.com/docs/installation#manually-bundling-livewire-and-alpine), you will also need to import the Livewire Forms scripts.

### Full bundle

The `livewire-forms.js` script is the full bundle and contains all the forms logic and external libraries like Filepond.

```diff
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import Clipboard from '@ryangjchandler/alpine-clipboard'
+ import "../../vendor/aerni/livewire-forms/resources/dist/js/livewire-forms.js";
+ import "../../vendor/aerni/livewire-forms/resources/dist/css/livewire-forms.css";

Alpine.plugin(Clipboard)

Livewire.start()
```

### Individual imports

If you want more control, you may import individual scripts instead. This can be useful if you don't want to use some of the provided integrations like Filepond. At the bare minimum you should import `form.js`.

```diff
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import Clipboard from '@ryangjchandler/alpine-clipboard'
+ import "../../vendor/aerni/livewire-forms/resources/dist/js/form.js";
+ import "../../vendor/aerni/livewire-forms/resources/dist/js/filepond.js";
+ import "../../vendor/aerni/livewire-forms/resources/dist/css/filepond.css";
+ import "../../vendor/aerni/livewire-forms/resources/dist/js/grecaptcha.js";

Livewire.start()
```

Then, add the `{{ livewire:styles }}` and `{{ livewire:scriptConfig }}` tags to your layout:

```html
<html>
    <head>
        <!-- Antlers -->
        {{ livewire:styles }}

        <!-- Blade -->
        @livewireStyles
    </head>
    <body>
        <!-- Antlers -->
        {{ livewire:scriptConfig }}

        <!-- Blade -->
        @livewireScriptConfig
    </body>
</html>
```

Don't forget to remove the `@formAssets` directive from your form views, as the styles and script are now included in your bundle:

```diff
- @formAssets
```

## Commands

There are a number of helpful commands to help you create views, themes and components:

| Command                        | Description                            |
| -------------------------------| -------------------------------------- |
| `livewire-forms:setup`         | Step by step wizard to get you started |
| `livewire-forms:view {name?}`  | Create a new Livewire form view        |
| `livewire-forms:theme {name?}` | Create a new Livewire form theme       |
| `livewire-forms:component`     | Create a new Livewire form component   |

## Getting started

### Prerequisite

The views of this addon are styled with [Tailwind CSS](https://tailwindcss.com/) and [@tailwindcss/forms](https://github.com/tailwindlabs/tailwindcss-forms). However, you are free to change the views however you please.

### Customize the form views (optional)

Forms can render with the bundled views. To customize them, run `livewire-forms:setup` to create a local [view](#views) and [theme](#themes). The command can also create a [component](#components) for your form.

```bash
php please livewire-forms:setup
```

### Render the form

Add the Livewire form component to your template and provide the handle of the Statamic form.

```blade
<!-- Antlers -->
{{ livewire:form handle="contact" }}

<!-- Blade -->
<livewire:form handle="contact" />
```

If a Statamic Form field named `form` has a single selected form, pass the selected form’s handle.

```blade
<!-- Antlers -->
{{ livewire:form :handle="form:handle" }}

<!-- Blade -->
<livewire:form :handle="$form->handle" />
```

Use the `view` and `theme` parameters if you want to use a view or theme that is different from the defaults defined in `config/livewire-forms.php`.

```blade
<!-- Antlers -->
{{ livewire:form handle="contact" view="contact" theme="regular" }}

<!-- Blade -->
<livewire:form handle="contact" view="contact" theme="regular" />
```

#### Available Properties

| Property   | Description                                                           |
| ---------- | --------------------------------------------------------------------- |
| `handle`   | The handle of the form you want to use (required)                     |
| `view`     | The component view you want to use (optional)                         |
| `theme`    | The theme you want to use (optional)                                  |
| `redirect` | Redirect the user to this URL after successfull submission (optional) |

### Wizard forms

- **With Forms Pro.** Create multiple pages in the Forms builder. Each page becomes a wizard step and can contain several sections. Page rules determine which steps users visit. A form with one page renders as a basic form.
- **Without Forms Pro.** Set **Type** to **Wizard** under **Livewire Forms** in the form settings. Each section becomes a step. **Basic** shows all sections on one screen.

## Views

Views are the entry point of your forms. You may use the same view for each form.

### Creating a view

Use the `livewire-forms:view` command to create a new view:

```bash
php please livewire-forms:view
```

### Autoloading

Views are autoloaded by the handle of a form. In the example below, it will try to load the `contact.blade.php` view. If it doesn't exist, it will fall back to the default view defined in `config/livewire-forms.php`.

```blade
{{ livewire:form handle="contact" }}
```

### Blade Directives

There are a couple of blade directives you may use in your form views. The directives are aware of the form's theme and will render the views accordingly.

| Directive                | Description                                                                      | View                      |
| ------------------------ | -------------------------------------------------------------------------------- | ------------------------- |
| `@formSection('handle')` | Render a specific form section, e.g., `@formSection('contact_information')`      | section.blade.php         |
| `@formField('handle')`   | Render a specific form field, e.g., `@formField('first_name')`                   | field.blade.php           |
| `@formView('view')`      | Render a specific view of the current theme, e.g., `@formView('messages.display')` | Whatever view you provide |

### Customization Example

Sometimes you need more control over the markup of your form. Rather than relying on the form's blueprint, you may decide to go fully custom and render individual fields using the `@formField` directive.

```blade
@formField('name')
```

You may also add or override field properties using an array as the second argument.

```blade
@formField('name', [
    'display' => 'Your Name',
    'tooltip' => 'Please enter your full name'
])
```

You can then access the properties in the field's view.

```blade
{{ $field->display }}
{{ $field->tooltip }}
```

## Themes

Themes allow you to fully customize each individual form view. You may have any number of themes.

### Creating a theme

Use the `livewire-forms:theme` command to create a new theme:

```bash
php please livewire-forms:theme
```

### Autoloading

Themes are autoloaded by the handle of a form. In the example below, it will try to load the views of the `contact` theme. If the theme doesn't exist, it will fall back to the default theme defined in `config/livewire-forms.php`. Each view is looked up in the selected theme, the configured default theme, and then the package.

```blade
{{ livewire:form handle="contact" }}
```

> **Good to know:** Future releases of this addon will likely introduce breaking changes to your views. In that case, you will have to manually update your views according to the changes.

### Field Views

The fieldtype determines the default view. For example, a Multiple Choice field uses `fields/multi_choice.blade.php` from the form's theme. Edit that template to customize all Multiple Choice fields in the theme.

To use a custom view for a single field, create a template such as `fields/subscription_choices.blade.php`. Set `view: subscription_choices` in that field's form configuration, or call `$fields->get('subscription')->view('subscription_choices')` in your component's `mountedFields()` method.

## Components

Sometimes, you need more control over your form. For instance, if you want to dynamically populate a dropdown's options. There are a couple of concepts that help you customize your form experience.

#### Creating a component

Get started by creating a new component. The following example will create a new form component in `app/Livewire/ContactForm.php`

```bash
php please livewire-forms:component ContactForm
```

### Autoloading

Custom components are autoloaded by matching the class name with the form's handle. In the example below, it will try to load the `App\Livewire\ContactForm.php` component. If this component doesn't exist, it will fall back to the default form component.

```blade
<!-- Antlers -->
{{ livewire:form handle="contact" }}

<!-- Blade -->
<livewire:form handle="contact" />
```

>**Note:** For the autoloading magic to work, the component's name needs to end with `Form`, e.g., `ContactForm.php.`

### Explicit Loading

You can also explicitly load a custom component by name like you would with any other Livewire component. This is necessary if you need to pass additional custom properties to the component.

```blade
<!-- Antlers -->
{{ livewire:contact-form my-custom-prop="value" }}

<!-- Blade -->
<livewire:contact-form my-custom-prop="value" />
```

### Field Models

Each Statamic fieldtype is mapped to a Livewire Forms field model. Models are responsible for generating a field's properties like `view`, `display`, `instructions`, `options`, and so on. You can find the default mappings in `config/livewire-forms.php`.

For instance, all the fields of type `\Statamic\Forms\Fieldtypes\Dropdown::class` are bound to the `\Aerni\LivewireForms\Fields\Dropdown::class` model. A field property is created for each model method ending with `Property`, e.g. `optionsProperty()` will generate an `options` property.

To change a field's default model, simply change the binding in the `models` property in your component:

```php
protected array $models = [
    \Statamic\Forms\Fieldtypes\Dropdown::class => \App\Fields\Dropdown::class,
];
```

To change the model for a specific field, use its full handle path as the key. A top-level field uses its handle. For a field inside a group, join the group and field handles with dots.

```php
protected array $models = [
    'products' => \App\Fields\ProductDropdown::class,
    'billing.address.street' => \App\Fields\StreetAddress::class,
];
```

>**Tip:** You may change the default bindings in `config/livewire-forms.php`. If you have a fieldtype that's not supported by this addon, simply create a new model and add the binding to the config.

### Hooks

There are a couple of hooks that let you modify fields and submission data at various lifecycle steps.

#### Mounted Fields

Use this hook to modify the fields after they are mounted.

```php
public function mountedFields(Collection $fields): void
{
    $fields->get('name')->display('Your name');
}
```

#### Form Submitted

Use this hook to modify the submission after Statamic validates and processes the field values, before it saves the submission or dispatches form emails.

```php
public function formSubmitted(Submission $submission): void
{
    $title = $submission->augmentedValue('entry')->value()->title;

    $submission->set('entry_title', $title);
}
```

### Events

You can listen for submissions in Livewire or Statamic.

#### Form Submitted

Statamic dispatches `FormSubmitted`. Livewire Forms runs the component’s `formSubmitted()` hook while handling that event, then dispatches the Livewire `form-submitted` event.

**Livewire**
```js
@script
<script>
    $wire.on('form-submitted', () => {
        //
    });
</script>
@endscript
```

**Statamic**
`Statamic\Events\FormSubmitted`

```php
public function handle(FormSubmitted $event)
{
    $event->submission; // The Submission object
}
```

### Customization Example

Use a custom field model or the `mountedFields()` hook to populate a Dropdown from a Statamic collection and render it with a custom field view.

#### Using a custom field model

We start by creating a new `ProductDropdown` field model class that extends the default `Dropdown` model class. We then override the `optionsProperty` method to return our options from a collection. We also assign a different view using the `$view` class property.

```php
namespace App\Fields;

use Aerni\LivewireForms\Fields\Dropdown;
use Statamic\Facades\Entry;

class ProductDropdown extends Dropdown
{
    protected string $view = 'product_dropdown';

    protected function optionsProperty(?array $options = null): array
    {
        $options ??= Entry::whereCollection('products')
            ->mapWithKeys(fn ($product) => [$product->slug() => $product->get('title')])
            ->all();

        return parent::optionsProperty($options);
    }
}
```

Next, we need to tell the form which field we want to use the `ProductDropdown` model for. In our case, we only want to use the `ProductDropdown` model for the dropdown with the handle `products`.

```php
namespace App\Livewire;

use Aerni\LivewireForms\Livewire\BaseForm;

class ContactForm extends BaseForm
{
    protected array $models = [
        'products' => \App\Fields\ProductDropdown::class,
    ];
}
```

#### Using the mountedFields hook

In your custom form component, set the field options and view in `mountedFields()`.

```php
namespace App\Livewire;

use Aerni\LivewireForms\Livewire\BaseForm;
use Illuminate\Support\Collection;
use Statamic\Facades\Entry;

class ContactForm extends BaseForm
{
    public function mountedFields(Collection $fields): void
    {
        $options = Entry::whereCollection('products')
            ->mapWithKeys(fn ($product) => [$product->slug() => $product->get('title')])
            ->all();

        $fields->get('products')
            ->options($options)
            ->view('product_dropdown');
    }
}
```

#### Render the component

Lastly, we need to render our new `ContactForm` component in the template.

```blade
<!-- Antlers -->
{{ livewire:form handle="contact" }}

<!-- Blade -->
<livewire:form handle="contact" />
```

## Validation

### Validation Rules

Add validation rules to a field in the Forms builder.

Use the other field’s handle in a rule that depends on its value. Statamic checks this rule on submission.

```yaml
validate:
  - 'required_if:newsletter,true'
```

### Real-time Validation

Real-time validation works out of the box by updating the field's value on [change event](https://livewire.laravel.com/docs/wire-model#updating-on-change-event). You may override this behavior by setting the `wire_model` parameter in the field's config.

```yaml
handle: email
field:
  type: email
  wire_model: live.debounce.150ms
  validate:
    - required
```

Set `wire_model: defer` to send the field’s value with the next Livewire request.

### Validation Messages

You can customize Livewire’s validation messages in a [custom form component](#components).

Use `fields.<handle>.value.<rule>` for a top-level field.

#### Using the `$messages` property

```php
protected $messages = [
    'fields.name.value.required' => 'What is your name, darling?',
];
```

#### Using the `messages()` method

```php
protected function messages(): array
{
    return [
        'fields.name.value.required' => 'What is your name, darling?',
    ];
}
```

## Localization

There are a few default message strings, like the `submit button label` and `success message` that you might want to change. You can change the messages globally or on a per-form level.

Set the Submit button label in the Forms builder. A per-form translation for `submit_button_label` takes precedence. With Forms Pro, you can also label the Next button and enable and label the Previous button on each page.

### Globally

Publish the language files and change whatever message you'd like:

```bash
php artisan vendor:publish --tag=livewire-forms-translations
```

### Per Form

1. Create a file called `livewire-forms.php` for each of your localizations, e.g., `resources/lang/en/livewire-forms.php`.
2. Create an array with the handle of each form for which you want to change a message for.
3. Use the same keys that are used in the global language files. Note, that the messages in this file will take precedence over the messages in the global language file.

```php
return [

    'contact' => [
        'submit_button_label' => 'Contact now',
        'success_message' => 'Thanks for contacting us. We will be in touch.',
        'error_message' => 'There was an error with your submission:|There were :count errors with your submission:',
    ],

    'newsletter' => [
        'submit_button_label' => 'Signup now',
    ],

];
```

### Translating sections and fields

You can translate your field display labels, instructions, options, and placeholders using JSON files. Create a translation file for each language, e.g. `resources/lang/de.json`.

### Example

**Form field**
```yaml
handle: subscription
field:
  type: dropdown
  display: Subscription
  instructions: 'Choose your subscription below'
  placeholder: 'Which subscription do you want?'
  options:
    - key: monthly
      value: Monthly
```

**Translation File**
```json
{
    "Subscription": "Abo",
    "Choose your subscription below": "Wähle dein Abo",
    "Which subscription do you want?": "Welches Abo möchtest du?",
    "Monthly": "Monatlich"
}
```

## Captcha Fieldtype

This addon comes with a `Captcha` fieldtype that lets you add a `Google reCAPTCHA v2 (checkbox)` captcha to your form. The Captcha fieldtype is available in the form blueprint builder like any other fieldtype.

>**Note:** Make sure to add your captcha key and secret in your `.env` file.

## License
Livewire Forms is **commercial software** but has an open-source codebase. If you want to use it in production, you'll need to [buy a license from the Statamic Marketplace](https://statamic.com/addons/aerni/livewire-forms).
>Livewire Forms is **NOT** free software.

## Credits
Developed by[ Michael Aerni](https://www.michaelaerni.ch)

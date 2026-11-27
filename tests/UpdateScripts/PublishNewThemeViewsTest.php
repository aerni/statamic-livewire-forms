<?php

use Aerni\LivewireForms\Facades\ViewManager;
use Aerni\LivewireForms\UpdateScripts\PublishNewThemeViews;
use Illuminate\Support\Facades\File;

afterEach(function () {
    File::deleteDirectory(ViewManager::absoluteViewPath('legacy'));
});

it('publishes new theme views without replacing existing files', function () {
    $theme = ViewManager::absoluteViewPath('legacy');
    $defaultCheckboxes = ViewManager::absoluteViewPath('default/fields/checkboxes.blade.php');
    $publishedCheckboxes = File::get($defaultCheckboxes);

    File::ensureDirectoryExists($theme.'/fields');
    File::put($theme.'/fields/checkboxes.blade.php', 'custom checkboxes');

    (new PublishNewThemeViews('aerni/livewire-forms'))->update();

    File::put($theme.'/fields/short_answer.blade.php', 'custom short answer');

    (new PublishNewThemeViews('aerni/livewire-forms'))->update();

    $package = dirname(__DIR__, 2).'/resources/views/default';

    expect(File::get($theme.'/fields/checkboxes.blade.php'))->toBe('custom checkboxes')
        ->and(File::get($theme.'/fields/short_answer.blade.php'))->toBe('custom short answer')
        ->and(File::get($theme.'/fields/upload.blade.php'))->toBe(File::get($package.'/fields/upload.blade.php'))
        ->and(File::get($theme.'/fields/group.blade.php'))->toBe(File::get($package.'/fields/group.blade.php'))
        ->and(File::get($defaultCheckboxes))->toBe($publishedCheckboxes);
});

it('seeds new field views from the published legacy views', function () {
    $theme = ViewManager::absoluteViewPath('legacy');

    File::ensureDirectoryExists($theme.'/fields');
    File::put($theme.'/fields/default.blade.php', 'custom default');
    File::put($theme.'/fields/radio.blade.php', 'custom radio');
    File::put($theme.'/fields/select.blade.php', 'custom select');
    File::put($theme.'/fields/textarea.blade.php', 'custom textarea');
    File::put($theme.'/fields/assets.blade.php', 'custom assets');
    File::put($theme.'/fields/dictionary.blade.php', "@formView('fields.select')");

    (new PublishNewThemeViews('aerni/livewire-forms'))->update();

    $package = dirname(__DIR__, 2).'/resources/views/default';

    expect(File::get($theme.'/fields/short_answer.blade.php'))->toBe(File::get($package.'/fields/short_answer.blade.php'))
        ->and(File::get($theme.'/fields/email.blade.php'))->toBe(File::get($package.'/fields/email.blade.php'))
        ->and(File::get($theme.'/fields/name.blade.php'))->toBe(File::get($package.'/fields/name.blade.php'))
        ->and(File::get($theme.'/fields/phone.blade.php'))->toBe(File::get($package.'/fields/phone.blade.php'))
        ->and(File::get($theme.'/fields/website.blade.php'))->toBe(File::get($package.'/fields/website.blade.php'))
        ->and(File::get($theme.'/fields/number.blade.php'))->toBe(File::get($package.'/fields/number.blade.php'))
        ->and(File::get($theme.'/fields/date_picker.blade.php'))->toBe(File::get($package.'/fields/date_picker.blade.php'))
        ->and(File::get($theme.'/fields/time_picker.blade.php'))->toBe(File::get($package.'/fields/time_picker.blade.php'))
        ->and(File::get($theme.'/fields/multi_choice.blade.php'))->toBe('custom radio')
        ->and(File::get($theme.'/fields/yes_no.blade.php'))->toBe('custom radio')
        ->and(File::get($theme.'/fields/dropdown.blade.php'))->toBe('custom select')
        ->and(File::get($theme.'/fields/long_answer.blade.php'))->toBe('custom textarea')
        ->and(File::get($theme.'/fields/upload.blade.php'))->toBe('custom assets')
        ->and(File::get($theme.'/fields/dictionary.blade.php'))->toBe("@formView('fields.select')")
        ->and(File::get($theme.'/fields/default.blade.php'))->toBe('custom default')
        ->and(File::get($theme.'/fields/currency.blade.php'))->not->toBe('custom default');
});

it('registers the theme view update script', function () {
    expect(collect(app('statamic.update-scripts'))->pluck('class'))
        ->toContain(PublishNewThemeViews::class);
});

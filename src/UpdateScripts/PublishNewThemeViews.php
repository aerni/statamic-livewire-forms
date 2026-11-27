<?php

namespace Aerni\LivewireForms\UpdateScripts;

use Aerni\LivewireForms\Facades\ViewManager;
use Illuminate\Support\Facades\File;
use Statamic\UpdateScripts\UpdateScript;

class PublishNewThemeViews extends UpdateScript
{
    public function shouldUpdate($newVersion, $oldVersion)
    {
        return $this->isUpdatingTo('11.0.0');
    }

    public function update()
    {
        $themes = ViewManager::themes();

        if (! $themes) {
            return;
        }

        collect(array_keys($themes))
            ->each(fn (string $theme) => $this->publishNewViews($theme));

        $this->console()->info('Published new Livewire Forms views.');
    }

    protected function publishNewViews(string $theme): void
    {
        $source = __DIR__.'/../../resources/views/default';
        $destination = ViewManager::absoluteViewPath($theme);

        foreach (File::allFiles($source) as $file) {
            $relative = str_replace('\\', '/', $file->getRelativePathname());
            $target = $destination.'/'.$relative;

            if (File::exists($target)) {
                continue;
            }

            File::ensureDirectoryExists(dirname($target));
            File::copy($this->legacyView($destination, $relative) ?? $file->getPathname(), $target);
        }
    }

    /**
     * A published theme still has the shared view these fields were split from.
     * Seed the new view from that file so a customization comes along.
     */
    protected function legacyView(string $destination, string $relative): ?string
    {
        $legacy = match ($relative) {
            'fields/short_answer.blade.php',
            'fields/email.blade.php',
            'fields/name.blade.php',
            'fields/phone.blade.php',
            'fields/website.blade.php',
            'fields/number.blade.php',
            'fields/date_picker.blade.php',
            'fields/time_picker.blade.php' => 'fields/default.blade.php',
            'fields/multi_choice.blade.php',
            'fields/yes_no.blade.php' => 'fields/radio.blade.php',
            'fields/dropdown.blade.php',
            'fields/dictionary.blade.php' => 'fields/select.blade.php',
            'fields/long_answer.blade.php' => 'fields/textarea.blade.php',
            'fields/upload.blade.php' => 'fields/assets.blade.php',
            default => null,
        };

        if (! $legacy || ! File::exists($path = $destination.'/'.$legacy)) {
            return null;
        }

        return $path;
    }
}

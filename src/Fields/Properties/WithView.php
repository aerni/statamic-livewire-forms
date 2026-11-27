<?php

namespace Aerni\LivewireForms\Fields\Properties;

use Aerni\LivewireForms\Facades\ViewManager;
use Livewire\Livewire;

trait WithView
{
    protected function viewProperty(?string $view = null): ?string
    {
        $overrideView = "fields.{$view}";
        $configView = "fields.{$this->field->get('view')}";
        $handleView = "fields.{$this->handle}";

        return match (true) {
            $this->viewExists($overrideView) => $overrideView, /* Load a view defined in the component. */
            $this->viewExists($configView) => $configView, /* Load a view defined in the config. */
            $this->viewExists($handleView) => $handleView, /* Autoload the view by field handle. */
            isset($this->view) => "fields/{$this->view}", /* Fall back to the default field view. */
            default => null,
        };
    }

    protected function viewExists(string $view): bool
    {
        return ViewManager::themeViewExists(Livewire::current()->theme, $view);
    }
}

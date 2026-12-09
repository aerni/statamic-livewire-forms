<?php

namespace Aerni\LivewireForms\Livewire\Concerns;

use Illuminate\Support\Facades\Lang;
use Statamic\Fields\Tab;

trait WithMessages
{
    public function successMessage(): string
    {
        if (Lang::has("livewire-forms.{$this->handle}.success_message")) {
            return __("livewire-forms.{$this->handle}.success_message");
        }

        if (Lang::has("livewire-forms::messages.{$this->handle}.success_message")) {
            return __("livewire-forms::messages.{$this->handle}.success_message");
        }

        return __('livewire-forms::messages.success_message');
    }

    public function errorMessage(): string
    {
        if (Lang::has("livewire-forms.{$this->handle}.error_message")) {
            return trans_choice("livewire-forms.{$this->handle}.error_message", $this->getErrorBag()->count());
        }

        if (Lang::has("livewire-forms::messages.{$this->handle}.error_message")) {
            return trans_choice("livewire-forms::messages.{$this->handle}.error_message", $this->getErrorBag()->count());
        }

        return trans_choice('livewire-forms::messages.error_message', $this->getErrorBag()->count());
    }

    public function submitButtonLabel(): string
    {
        if (Lang::has("livewire-forms.{$this->handle}.submit_button_label")) {
            return __("livewire-forms.{$this->handle}.submit_button_label");
        }

        if (Lang::has("livewire-forms::messages.{$this->handle}.submit_button_label")) {
            return __("livewire-forms::messages.{$this->handle}.submit_button_label");
        }

        return $this->pageButtonLabel() ?? __('livewire-forms::messages.submit_button_label');
    }

    public function nextButtonLabel(): string
    {
        if (! $this->usesFormPages) {
            return __('Continue');
        }

        return $this->pageButtonLabel() ?? __('Next Page');
    }

    public function previousButtonLabel(): ?string
    {
        if (! $this->usesFormPages) {
            return __('Back');
        }

        $settings = $this->currentFormPage()?->contents();

        if (! data_get($settings, 'show_previous_button')) {
            return null;
        }

        return data_get($settings, 'previous_page_label') ?? __('Previous Page');
    }

    // Statamic stores the Next and Submit labels under the same page setting.
    protected function pageButtonLabel(): ?string
    {
        $page = $this->usesFormPages ? $this->currentFormPage() : $this->formPages->last();

        return data_get($page?->contents(), 'button_label');
    }

    protected function currentFormPage(): ?Tab
    {
        return $this->formPages->values()->get($this->currentStep - 1);
    }
}

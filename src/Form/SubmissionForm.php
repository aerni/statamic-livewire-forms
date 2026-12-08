<?php

namespace Aerni\LivewireForms\Form;

use Illuminate\Support\Arr;
use Statamic\Contracts\Forms\Submission;
use Statamic\Facades\Blueprint as BlueprintFacade;
use Statamic\Fields\Blueprint;
use Statamic\Fields\Section;
use Statamic\Fields\Tab;
use Statamic\Forms\Form;

/** @internal Finalize a Livewire form submission in a single request. */
class SubmissionForm extends Form
{
    protected ?Blueprint $submissionBlueprint = null;

    public function __construct(protected Form $form, protected array $fieldHandles)
    {
        parent::__construct();

        $this->handle($form->handle());
        $this->title($form->title());
        $this->honeypot($form->honeypot());
        $this->store($form->store());
        $this->data($form->data());
    }

    public function hasMultiplePages(): bool
    {
        return false;
    }

    public function blueprint(): Blueprint
    {
        if ($this->submissionBlueprint !== null) {
            return $this->submissionBlueprint;
        }

        $blueprint = $this->form->blueprint();

        if ($blueprint->fields()->all()->keys()->diff($this->fieldHandles)->isEmpty()) {
            return $blueprint;
        }

        $tabs = $blueprint->tabs()->map($this->tabContentsForSubmission(...))->all();

        return $this->submissionBlueprint = BlueprintFacade::make()
            ->setNamespace('livewire-forms.submissions')
            ->setHandle($this->handle())
            ->setContents([...$blueprint->contents(), 'tabs' => $tabs]);
    }

    private function tabContentsForSubmission(Tab $tab): array
    {
        $sections = $tab->sections()
            ->filter(fn (Section $section) => $section->fields()->all()->hasAny($this->fieldHandles))
            ->map->contents()
            ->values()
            ->all();

        return [...Arr::except($tab->contents(), 'fields'), 'sections' => $sections];
    }

    public function restrictionMessage(): ?string
    {
        return $this->form->restrictionMessage();
    }

    public function restricted(): bool
    {
        return $this->form->restricted();
    }

    public function submission($id)
    {
        return $this->form->submission($id);
    }

    public function makeSubmission(): Submission
    {
        return $this->form->makeSubmission();
    }
}

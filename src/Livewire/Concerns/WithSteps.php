<?php

namespace Aerni\LivewireForms\Livewire\Concerns;

use Aerni\LivewireForms\Enums\StepStatus;
use Aerni\LivewireForms\Exceptions\StepDoesNotExist;
use Aerni\LivewireForms\Form\Step;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Statamic\Forms\Logic\PageLogic;

trait WithSteps
{
    public int $currentStep = 1;

    public array $sectionStepVisibility = [];

    #[Locked]
    public bool $usesFormPages;

    public function mountWithSteps(): void
    {
        $this->usesFormPages = $this->isWizardForm() && $this->formHasMultiplePages;
    }

    #[Computed]
    public function steps(): Collection
    {
        $steps = $this->usesFormPages ? $this->pageSteps() : $this->sectionSteps;
        $foundCurrentStep = false;

        foreach ($steps as $step) {
            if (! $this->isVisibleStep($step->number())) {
                $step->status = StepStatus::Invisible;

                continue;
            }

            if ($step->number() === $this->currentStep) {
                $step->status = StepStatus::Current;
                $foundCurrentStep = true;

                continue;
            }

            $step->status = $foundCurrentStep ? StepStatus::Next : StepStatus::Previous;
        }

        return $steps;
    }

    private function pageSteps(): Collection
    {
        return $this->pagePath()->map(fn (string $pageHandle, int $number) => Step::fromPage(
            $this->formPages->get($pageHandle),
            $number,
            $this->sectionsByPage->get($pageHandle),
        ));
    }

    private function pagePath(): Collection
    {
        $pageIndexes = $this->formPages->keys()->flip();
        $logic = new PageLogic($this->form);
        $path = collect();
        $visited = [];
        $data = [];

        // The browser supplies field eligibility after the first render.
        $values = $this->submittableFields === []
            ? $this->fields->map->value()
            : $this->submittableFieldValues($this->fields);

        $pageHandle = $this->form->formFields()->pages()->first()['id'] ?? null;

        while ($pageHandle !== null && ! isset($visited[$pageHandle])) {
            $visited[$pageHandle] = true;
            $pageIndex = $pageIndexes->get($pageHandle);

            if ($pageIndex !== null) {
                $sections = $this->sectionsByPage->get($pageHandle);
                $path->put($pageIndex + 1, $pageHandle);
                $data = array_replace($data, $values->only($sections->flatMap->fields)->all());
            }

            $pageHandle = $logic->nextPage($pageHandle, $data);
        }

        return $path;
    }

    #[Computed]
    protected function sectionSteps(): Collection
    {
        return $this->sections
            ->map(Step::fromSection(...))
            ->keyBy->number();
    }

    public function currentStep(): Step
    {
        $step = $this->steps->get($this->currentStep);

        throw_unless($step, StepDoesNotExist::stepNotFound($this->currentStep));

        throw_if($step->isInvisible(), StepDoesNotExist::stepIsInvisible($this->currentStep));

        return $step;
    }

    public function previousStep(): void
    {
        $previousStep = $this->findPreviousStep();

        throw_unless($previousStep, StepDoesNotExist::noPreviousStep($this->currentStep));

        $this->showStep($previousStep->number());
    }

    public function nextStep(): void
    {
        $nextStep = $this->findNextStep();

        throw_unless($nextStep, StepDoesNotExist::noNextStep($this->currentStep));

        $this->showStep($nextStep->number());
    }

    public function showStep(int $step): void
    {
        if (! $this->canNavigateToStep($step)) {
            return;
        }

        $target = $this->steps->get($step);

        if ($target->isNext()) {
            $this->currentStep()->validate();
        }

        if ($target->isPrevious()) {
            $this->currentStep()->resetErrorBag();
        }

        $this->currentStep = $step;

        unset($this->steps);
    }

    #[Computed]
    public function hasPreviousStep(): bool
    {
        return $this->findPreviousStep() !== null;
    }

    #[Computed]
    public function hasNextStep(): bool
    {
        return $this->findNextStep() !== null;
    }

    private function findPreviousStep(): ?Step
    {
        return $this->steps->last(fn (Step $step) => $step->isPrevious());
    }

    private function findNextStep(): ?Step
    {
        return $this->steps->first(fn (Step $step) => $step->isNext());
    }

    public function canNavigateToStep(int $step): bool
    {
        $target = $this->steps->get($step);

        return $target !== null && ($target->isPrevious() || $target === $this->findNextStep());
    }

    private function isVisibleStep(int $step): bool
    {
        return $this->usesFormPages || ($this->sectionStepVisibility[$step] ?? true);
    }

    public function updatedSectionStepVisibility($value): void
    {
        unset($this->steps);

        // Livewire starts on step 1 before Alpine checks visibility. Rendering fails if that step is hidden.
        if ($this->currentStep === 1 && ! $this->isVisibleStep(1)) {
            $firstVisibleStep = $this->sectionSteps->first(fn (Step $step) => $this->isVisibleStep($step->number()));

            throw_unless($firstVisibleStep, StepDoesNotExist::stepIsInvisible($this->currentStep));

            $this->currentStep = $firstVisibleStep->number();
        }

        $this->clearStepErrorsForExcludedFields();
    }
}

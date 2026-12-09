<?php

namespace Aerni\LivewireForms\Livewire\Concerns;

use Aerni\LivewireForms\Form\Section;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Statamic\Fields\Section as BlueprintSection;

trait WithSections
{
    #[Computed]
    public function sections(): Collection
    {
        return $this->sectionsByPage->collapse();
    }

    #[Computed]
    protected function sectionsByPage(): Collection
    {
        $sectionsByPage = [];
        $sectionOffset = 0;

        foreach ($this->formPages as $pageHandle => $page) {
            $sections = $page->sections()
                ->filter(fn (BlueprintSection $section) => $section->fields()->all()->isNotEmpty())
                ->values()
                ->map(fn (BlueprintSection $section, int $index) => Section::fromBlueprintSection($section, $sectionOffset + $index + 1));

            $sectionsByPage[$pageHandle] = $sections;
            $sectionOffset += $sections->count();
        }

        return collect($sectionsByPage);
    }

    public function section(string $handle): ?Section
    {
        return $this->sections->firstWhere(fn (Section $section) => $section->handle() === $handle);
    }
}

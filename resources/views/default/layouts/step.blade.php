<section
    wire:key="{{ $step->id() }}"
    class="flex flex-col p-8 bg-white border rounded-lg gap-y-8"

    @if($step->instructions())
        aria-describedby="{{ $step->id() }}-instructions"
    @endif
>

    @if($step->instructions())
        <p id="{{ $step->id() }}-instructions" class="text-base text-gray-500">
            {{ $step->instructions() }}
        </p>
    @endif

    @foreach($step->sections() as $section)
        @formView('layouts.section')
    @endforeach

    <div class="flex flex-row-reverse flex-wrap items-center justify-start gap-x-3 gap-y-2">
        @if($this->hasNextStep)
            @formView('buttons.next')
        @else
            @formView('buttons.submit')
        @endif

        @if($this->hasPreviousStep)
            @formView('buttons.previous')
        @endif
    </div>

</section>

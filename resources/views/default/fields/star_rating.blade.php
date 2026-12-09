<fieldset
    class="min-w-0 space-y-3"
    @if($errors->has($field->key))
        aria-invalid="true"
        aria-describedby="{{ $field->id }}-error"
    @elseif($field->instructions)
        aria-describedby="{{ $field->id }}-instructions"
    @endif
>
    @formView('messages.legend')

    @if($field->instructions && $field->instructions_position === 'above')
        @formView('messages.instructions')
    @endif

    <div
        x-data="{
            hover: null,

            get previewRating() {
                return this.hover ?? this.$wire.$get(@js($field->key))
            },
        }"
        x-on:mouseleave="hover = null"
        x-on:focusin="if ($event.target.matches(':focus-visible')) hover = null"
        x-on:change="hover = null"
        class="flex w-fit max-w-full flex-wrap gap-x-1 gap-y-2"
    >
        @foreach(range(1, $field->max_stars) as $star)
            <div
                wire:key="{{ $field->id }}-{{ $star }}"
                class="relative flex size-10 shrink-0 rounded-md has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-1 has-[:focus-visible]:outline-indigo-600"
            >
                <div class="pointer-events-none absolute inset-0 grid place-items-center" aria-hidden="true">
                    <div
                        class="relative size-8"
                        x-bind:class="previewRating >= {{ $star - 0.5 }} ? 'text-indigo-600' : 'text-gray-300'"
                    >
                        <svg class="size-8" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1" stroke-linejoin="round">
                            <path vector-effect="non-scaling-stroke" d="M10 2l2.47 5.007 5.53.803-4 3.9.944 5.505L10 14.615l-4.944 2.6L6 11.71l-4-3.9 5.53-.803L10 2z" />
                        </svg>

                        <div
                            class="absolute inset-y-0 left-0 w-0 overflow-hidden"
                            x-bind:style="{ width: previewRating >= {{ $star }} ? '100%' : previewRating >= {{ $star - 0.5 }} ? '50%' : '0%' }"
                        >
                            <svg class="size-8" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M10 2l2.47 5.007 5.53.803-4 3.9.944 5.505L10 14.615l-4.944 2.6L6 11.71l-4-3.9 5.53-.803L10 2z" />
                            </svg>
                        </div>
                    </div>
                </div>

                @foreach($field->step == 0.5 ? [$star - 0.5, $star] : [$star] as $rating)
                    <label
                        class="relative flex-1 cursor-pointer"
                        x-on:mouseenter="hover = {{ $rating }}"
                    >
                        <span class="sr-only">{{ __(':rating out of :total', ['rating' => $rating, 'total' => $field->max_stars]) }}</span>

                        <input
                            id="{{ $field->id }}-{{ $rating }}"
                            name="{{ $field->id }}"
                            value="{{ $rating }}"
                            type="radio"
                            class="sr-only"

                            @if($field->wire_model)
                                wire:model.{{ $field->wire_model }}="{{ $field->key }}"
                            @else
                                wire:model="{{ $field->key }}"
                            @endif
                        />
                    </label>
                @endforeach
            </div>
        @endforeach
    </div>

    @if($errors->has($field->key))
        @formView('messages.error')
    @elseif($field->instructions && $field->instructions_position === 'below')
        @formView('messages.instructions')
    @endif
</fieldset>

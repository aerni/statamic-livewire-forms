@once
    @script
        <script>
            Alpine.data('imageChoice', multiple => ({
                selection: null,
                focusedValue: null,

                get options() {
                    return this.$focus.within(this.$root).focusables()
                },

                get selectedValues() {
                    return this.selection == null || this.selection === '' ? [] : [this.selection].flat()
                },

                isSelected(value) {
                    return this.selectedValues.some(selected => String(selected) === value)
                },

                get tabbableValue() {
                    const options = this.options
                    const focused = options.find(option => option.value === this.focusedValue)
                    const selected = options.find(option => this.isSelected(option.value))

                    return (focused ?? selected ?? options[0])?.value
                },

                select(value) {
                    const selected = this.isSelected(value)

                    if (multiple) {
                        this.selection = selected
                            ? this.selectedValues.filter(option => String(option) !== value)
                            : [...this.selectedValues, value]
                    } else {
                        this.selection = selected ? '' : value
                    }

                    this.$nextTick(() => this.$root.dispatchEvent(new Event('change', { bubbles: true })))
                },

                moveFocus(event) {
                    if (!event.key.startsWith('Arrow') || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
                        return
                    }

                    event.preventDefault()

                    const { direction, gridTemplateColumns } = getComputedStyle(this.$root)
                    const columns = gridTemplateColumns.split(' ').length
                    const forward = direction === 'rtl' ? -1 : 1
                    const offset = {
                        ArrowLeft: -forward,
                        ArrowRight: forward,
                        ArrowUp: -columns,
                        ArrowDown: columns,
                    }[event.key]
                    const options = this.options
                    const index = options.indexOf(event.currentTarget)

                    options[index + offset]?.focus()
                },
            }))
        </script>
    @endscript
@endonce

@php($columns = ['sm:grid-cols-1', 'sm:grid-cols-2', 'sm:grid-cols-3', 'sm:grid-cols-4'][$field->columns - 1])

<fieldset class="min-w-0 space-y-3">
    @formView('messages.legend')

    @if($field->instructions && $field->instructions_position === 'above')
        @formView('messages.instructions')
    @endif

    <div
        x-data="imageChoice(@js($field->multiple))"
        x-modelable="selection"
        x-on:focusout="if (!$el.contains($event.relatedTarget)) $el.dispatchEvent(new Event('blur'))"
        class="grid grid-cols-2 gap-3 {{ $columns }}"

        @if($field->wire_model)
            wire:model.{{ $field->wire_model }}="{{ $field->key }}"
        @else
            wire:model="{{ $field->key }}"
        @endif
    >
        @foreach($field->options as $option)
            <button
                wire:key="{{ $field->id }}-{{ $option['key'] }}"
                id="{{ $field->id }}-{{ $option['key'] }}"
                type="button"
                value="{{ $option['key'] }}"
                x-bind:aria-pressed="String(isSelected($el.value))"
                x-bind:tabindex="tabbableValue === $el.value ? 0 : -1"
                x-on:click="select($el.value)"
                x-on:focus="focusedValue = $el.value"
                x-on:keydown="moveFocus($event)"
                x-on:keydown.enter.prevent="if (!$event.repeat) $el.click()"
                x-on:keydown.escape.prevent.stop="$el.blur()"
                class="flex flex-col gap-y-2 p-2 text-start cursor-pointer border rounded-md hover:bg-indigo-50 aria-pressed:bg-indigo-50 aria-pressed:[&_[data-choice-check]]:visible focus-visible:outline-2 focus-visible:outline-indigo-600 {{ $errors->has($field->key) ? 'border-red-300' : 'border-gray-200 hover:border-indigo-600 aria-pressed:border-indigo-600 focus-visible:border-indigo-600' }}"

                @if($errors->has($field->key))
                    aria-invalid="true"
                    aria-describedby="{{ $field->id }}-error"
                @elseif($field->instructions)
                    aria-describedby="{{ $field->id }}-instructions"
                @endif
            >
                @if($option['image'])
                    <img src="{{ $option['image'] }}" alt="" class="object-cover w-full rounded" style="aspect-ratio: {{ $field->aspect_ratio }}" />
                @endif

                <span class="flex w-full items-center gap-x-2 text-sm font-medium text-gray-900">
                    <span class="flex items-center justify-center w-5 h-5 shrink-0 text-xs border border-gray-300 rounded" aria-hidden="true">
                        {{ $option['letter'] }}
                    </span>
                    <span>{{ $option['label'] }}</span>

                    <svg data-choice-check aria-hidden="true" viewBox="0 0 20 20" class="invisible ms-auto size-4 shrink-0 text-indigo-600" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m4 10 4 4 8-8" />
                    </svg>
                </span>
            </button>
        @endforeach
    </div>

    @if($errors->has($field->key))
        @formView('messages.error')
    @elseif($field->instructions && $field->instructions_position === 'below')
        @formView('messages.instructions')
    @endif
</fieldset>

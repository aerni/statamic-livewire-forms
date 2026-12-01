@once
    @script
        <script>
            Alpine.data('ranking', (config) => ({
                order: config.order,
                options: config.options,
                selected: null,
                announcement: '',

                reorder(item, to) {
                    const from = this.order.indexOf(item)

                    if (from < 0 || to < 0 || to >= this.order.length || from === to) {
                        return
                    }

                    this.selected = item
                    this.order.splice(to, 0, this.order.splice(from, 1)[0])
                    this.order = [...this.order]
                    this.announcement = `${this.options[item] ?? item}, ${to + 1} of ${this.order.length}`
                    this.$wire.set(config.key, this.order, false)
                },

                onKeydown(event, item) {
                    if (event.key === 'Escape') {
                        this.selected = null
                        event.currentTarget.blur()

                        return
                    }

                    if (event.key !== 'ArrowUp' && event.key !== 'ArrowDown') {
                        return
                    }

                    event.preventDefault()
                    this.reorder(item, this.order.indexOf(item) + (event.key === 'ArrowUp' ? -1 : 1))
                },

                clearSelectedIfOutside(event) {
                    const target = event.type === 'focusout' ? event.relatedTarget : event.target

                    if (target && ! this.$el.contains(target)) {
                        this.selected = null
                    }
                },
            }))
        </script>
    @endscript
@endonce

<fieldset>
    <div class="flex flex-col gap-y-3">
        @formView('messages.legend')

        @if($field->instructions && $field->instructions_position === 'above')
            @formView('messages.instructions')
        @endif

        <p id="{{ $field->id }}-ranking-keyboard" class="sr-only">
            {{ __('Use the up and down arrow keys to change the order. Press Escape to stop.') }}
        </p>

        <div
            wire:ignore
            x-data="ranking(@js(['key' => $field->key, 'order' => array_values($field->value()), 'options' => $field->options]))"
            x-on:focusout="clearSelectedIfOutside($event)"
            x-on:mousedown.window="clearSelectedIfOutside($event)"
        >
            <div class="sr-only" aria-live="polite" x-text="announcement"></div>

            <ol
                id="{{ $field->id }}"
                x-sort="reorder($item, $position)"
                aria-labelledby="{{ $field->id }}-legend"
                @if($errors->has($field->key))
                    aria-invalid="true"
                @endif
                class="flex flex-col gap-y-2"
            >
                <template x-for="(key, index) in order" :key="key">
                    <li
                        x-sort:item="key"
                        tabindex="0"
                        @if($errors->has($field->key))
                            aria-describedby="{{ $field->id }}-error {{ $field->id }}-ranking-keyboard"
                        @elseif($field->instructions)
                            aria-describedby="{{ $field->id }}-instructions {{ $field->id }}-ranking-keyboard"
                        @else
                            aria-describedby="{{ $field->id }}-ranking-keyboard"
                        @endif
                        x-effect="order; selected === key && $nextTick(() => $el.focus({ preventScroll: true }))"
                        x-on:focus="selected = key"
                        x-on:keydown="onKeydown($event, key)"
                        x-bind:class="{ 'border-indigo-500': selected === key }"
                        class="flex items-center justify-between px-3 py-2 bg-white border border-gray-300 rounded-md gap-x-3 cursor-grab active:cursor-grabbing focus:outline-none"
                    >
                        <span class="text-sm font-medium text-gray-900">
                            <span class="text-gray-400" x-text="`${index + 1}.`"></span>
                            <span x-text="options[key] ?? key"></span>
                        </span>

                        <span class="p-1 text-gray-400" aria-hidden="true">
                            <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M7 4a1 1 0 100 2 1 1 0 000-2zM7 9a1 1 0 100 2 1 1 0 000-2zM7 14a1 1 0 100 2 1 1 0 000-2zM13 4a1 1 0 100 2 1 1 0 000-2zM13 9a1 1 0 100 2 1 1 0 000-2zM13 14a1 1 0 100 2 1 1 0 000-2z" />
                            </svg>
                        </span>
                    </li>
                </template>
            </ol>
        </div>

        @if($errors->has($field->key))
            @formView('messages.error')
        @elseif($field->instructions && $field->instructions_position === 'below')
            @formView('messages.instructions')
        @endif
    </div>
</fieldset>

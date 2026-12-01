@once
    @script
        <script>
            Alpine.data('ranking', ({ key: fieldKey, options }) => ({
                lastMove: null,

                get order() {
                    return this.$wire.$get(fieldKey) ?? []
                },

                get announcement() {
                    if (! this.lastMove) {
                        return ''
                    }

                    const { key, position } = this.lastMove
                    const order = this.order

                    return order[position] === key ? `${this.optionLabel(key)}, ${position + 1} of ${order.length}` : ''
                },

                optionLabel(key) {
                    return options[key] ?? key
                },

                move(item, targetIndex, event) {
                    const order = [...this.order]
                    const currentIndex = order.findIndex((key) => key === item || String(key) === item)
                    const itemExists = currentIndex !== -1
                    const targetInBounds = targetIndex >= 0 && targetIndex < order.length

                    if (!itemExists || !targetInBounds || targetIndex === currentIndex) {
                        return
                    }

                    const [key] = order.splice(currentIndex, 1)
                    order.splice(targetIndex, 0, key)
                    this.$wire.$set(fieldKey, order, false)
                    this.lastMove = { key, position: targetIndex }

                    const activatedWithoutPointer = event?.detail === 0

                    if (activatedWithoutPointer) {
                        const button = event.currentTarget

                        this.$nextTick(() => {
                            const target = button.disabled
                                ? button.parentElement.querySelector('button:not(:disabled)')
                                : button

                            target?.focus()
                        })
                    }
                },
            }))
        </script>
    @endscript
@endonce

<fieldset
    aria-labelledby="{{ $field->id }}-legend"
    @if($errors->has($field->key))
        aria-invalid="true"
        aria-describedby="{{ $field->id }}-error {{ $field->id }}-ranking-keyboard"
    @elseif($field->instructions)
        aria-describedby="{{ $field->id }}-instructions {{ $field->id }}-ranking-keyboard"
    @else
        aria-describedby="{{ $field->id }}-ranking-keyboard"
    @endif
>
    <div class="flex flex-col gap-y-3">
        @formView('messages.legend')

        @if($field->instructions && $field->instructions_position === 'above')
            @formView('messages.instructions')
        @endif

        <p id="{{ $field->id }}-ranking-keyboard" class="sr-only">
            {{ __('Use the move up and move down buttons to change the order.') }}
        </p>

        <div
            wire:ignore
            x-data="ranking(@js(['key' => $field->key, 'options' => $field->options]))"
        >
            <div class="sr-only" aria-live="polite" x-text="announcement"></div>

            <ol
                id="{{ $field->id }}"
                x-sort="move($item, $position)"
                aria-labelledby="{{ $field->id }}-legend"
                class="flex flex-col gap-y-2"
            >
                <template x-for="(key, index) in order" :key="key">
                    <li
                        x-sort:item="String(key)"
                        class="flex items-center gap-x-3 px-3 py-2 bg-white border border-gray-300 rounded-md has-[:focus-visible]:bg-gray-50"
                    >
                        <span
                            class="flex items-center justify-center w-6 h-6 text-xs font-medium text-gray-500 bg-gray-100 rounded-full"
                            x-text="index + 1"
                        ></span>

                        <span class="flex-1 min-w-0 text-sm font-medium text-gray-900" x-text="optionLabel(key)"></span>

                        <div class="flex items-center -mr-1.5">
                            <button
                                type="button"
                                x-on:click="move(key, index - 1, $event)"
                                x-bind:disabled="index === 0"
                                x-bind:aria-label="@js(__('Move up').': ') + optionLabel(key)"
                                class="p-2.5 text-gray-400 rounded enabled:hover:text-gray-600 disabled:cursor-not-allowed disabled:opacity-30 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-indigo-500"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M14.707 12.707a1 1 0 01-1.414 0L10 9.414l-3.293 3.293a1 1 0 01-1.414-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 010 1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>

                            <button
                                type="button"
                                x-on:click="move(key, index + 1, $event)"
                                x-bind:disabled="index === order.length - 1"
                                x-bind:aria-label="@js(__('Move down').': ') + optionLabel(key)"
                                class="p-2.5 text-gray-400 rounded enabled:hover:text-gray-600 disabled:cursor-not-allowed disabled:opacity-30 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-indigo-500"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>

                            <span
                                x-sort:handle
                                class="p-2.5 text-gray-400 cursor-grab active:cursor-grabbing"
                                aria-hidden="true"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M7 4a1 1 0 100 2 1 1 0 000-2zM7 9a1 1 0 100 2 1 1 0 000-2zM7 14a1 1 0 100 2 1 1 0 000-2zM13 4a1 1 0 100 2 1 1 0 000-2zM13 9a1 1 0 100 2 1 1 0 000-2zM13 14a1 1 0 100 2 1 1 0 000-2z" />
                                </svg>
                            </span>
                        </div>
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

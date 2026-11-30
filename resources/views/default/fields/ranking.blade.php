<fieldset>
    <div class="flex flex-col gap-y-3">
        @formView('messages.legend')

        @if($field->instructions && $field->instructions_position === 'above')
            @formView('messages.instructions')
        @endif

        <ol
            id="{{ $field->id }}"
            x-data="{
                order: @js(array_values($field->value())),
                handle(item, position) {
                    this.order = this.order.filter(key => key !== item)
                    this.order.splice(position, 0, item)

                    this.$wire.set(@js($field->key), this.order, false)
                },
            }"
            x-sort="handle"
            class="flex flex-col gap-y-2"
            @if($errors->has($field->key))
                aria-invalid="true"
                aria-describedby="{{ $field->id }}-error"
            @elseif($field->instructions)
                aria-describedby="{{ $field->id }}-instructions"
            @endif
        >
            @foreach($field->value() as $index => $key)
                <li
                    wire:key="{{ $field->id }}-{{ $key }}"
                    x-sort:item="'{{ $key }}'"
                    class="flex items-center justify-between px-3 py-2 bg-white border border-gray-300 rounded-md gap-x-3 cursor-grab active:cursor-grabbing"
                >
                    <span class="text-sm font-medium text-gray-900">
                        <span class="text-gray-400" x-text="`${order.indexOf(@js($key)) + 1}.`">{{ $index + 1 }}.</span>
                        {{ $field->options[$key] ?? $key }}
                    </span>

                    <span class="p-1 text-gray-400" aria-hidden="true">
                        <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M7 4a1 1 0 100 2 1 1 0 000-2zM7 9a1 1 0 100 2 1 1 0 000-2zM7 14a1 1 0 100 2 1 1 0 000-2zM13 4a1 1 0 100 2 1 1 0 000-2zM13 9a1 1 0 100 2 1 1 0 000-2zM13 14a1 1 0 100 2 1 1 0 000-2z" />
                        </svg>
                    </span>
                </li>
            @endforeach
        </ol>

        @if($errors->has($field->key))
            @formView('messages.error')
        @elseif($field->instructions && $field->instructions_position === 'below')
            @formView('messages.instructions')
        @endif
    </div>
</fieldset>

<fieldset>
    <div class="flex flex-col gap-y-3">
        @formView('messages.legend')

        @if($field->instructions && $field->instructions_position === 'above')
            @formView('messages.instructions')
        @endif

        <div class="grid grid-cols-1 gap-4 rounded-lg border border-gray-200 bg-white p-4 md:grid-cols-12">
            @foreach($field->fields() as $groupField)
                <div
                    x-show="showField('{{ $groupField->path() }}')"
                    wire:key="{{ $groupField->id }}"
                    class="flex flex-col gap-y-2 col-span-1
                        {{ $groupField->width === 25 ? 'md:col-span-3' : '' }}
                        {{ $groupField->width === 33 ? 'md:col-span-4' : '' }}
                        {{ $groupField->width === 50 ? 'md:col-span-6' : '' }}
                        {{ $groupField->width === 66 ? 'md:col-span-8' : '' }}
                        {{ $groupField->width === 75 ? 'md:col-span-9' : '' }}
                        {{ $groupField->width === 100 ? 'md:col-span-12' : '' }}
                        {{ $groupField->type === 'spacer' ? ($groupField->width === 100 ? 'hidden' : 'hidden md:flex') : '' }}
                    "
                >
                    @formView($groupField->view, ['field' => $groupField])
                </div>
            @endforeach
        </div>

        @if($errors->has($field->key))
            @formView('messages.error')
        @elseif($field->instructions && $field->instructions_position === 'below')
            @formView('messages.instructions')
        @endif
    </div>
</fieldset>

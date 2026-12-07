@foreach($fields as $key)
    @php($field = config('recursos.institucion.fields.'.$key))
    <div @class(['institution-field', 'field-wide' => ($field[2] ?? '') === 'textarea'])>
        <label for="institution-{{ $key }}">{{ $field[0] }}@if(str_contains($field[1], 'required')) <span aria-hidden="true">*</span>@endif</label>
        @if(($field[2] ?? '') === 'textarea')
            <textarea id="institution-{{ $key }}" name="{{ $key }}" rows="4" maxlength="3000" @error($key) aria-invalid="true" aria-describedby="error-{{ $key }}" @enderror>{{ old($key, $record->$key) }}</textarea>
        @else
            @php($maximum = collect(explode('|', $field[1]))->first(fn ($rule) => str_starts_with($rule, 'max:')))
            <input id="institution-{{ $key }}" name="{{ $key }}" value="{{ old($key, $record->$key) }}" type="{{ $key === 'email' ? 'email' : (($field[2] ?? '') === 'url' ? 'url' : 'text') }}" @if($maximum) maxlength="{{ substr($maximum, 4) }}" @endif @required(str_contains($field[1], 'required')) @error($key) aria-invalid="true" aria-describedby="error-{{ $key }}" @enderror>
        @endif
        @error($key)<p class="field-error" id="error-{{ $key }}">{{ $message }}</p>@enderror
    </div>
@endforeach

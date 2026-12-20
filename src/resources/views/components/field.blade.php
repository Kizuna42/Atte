@props(['name','type','autocomplete','label','hint' => null])
<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}" required
        @if($type !== 'password') value="{{ is_string(old($name)) ? old($name) : '' }}" maxlength="255" @endif
        @if($autocomplete === 'new-password') minlength="8" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error"
        @else @isset($hint) aria-describedby="{{ $name }}-hint" @endisset
        @enderror>
    @isset($hint)<small id="{{ $name }}-hint">{{ $hint }}</small>@endisset
    @error($name)<p class="field-error" id="{{ $name }}-error" role="alert">{{ $message }}</p>@enderror
</div>

@props(['name', 'label', 'type' => 'text', 'hint' => null, 'autocomplete' => null, 'value' => null, 'required' => true, 'maxlength' => null])
<div>
    <label for="{{ $name }}" class="label">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" class="input" @if($required) required @endif
           @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif @if($maxlength) maxlength="{{ $maxlength }}" @endif
           @if($type !== 'password') value="{{ old($name, $value) }}" @endif>
    @if($hint)<p class="hint">{{ $hint }}</p>@endif
    @error($name)<p class="error">{{ $message }}</p>@enderror
</div>

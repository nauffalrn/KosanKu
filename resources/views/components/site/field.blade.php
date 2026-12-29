@props(['name', 'label'])
@php($message = $errors->first($name) ?: $errors->first("{$name}.*"))
<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    {{ $slot }}
    @if ($message)
        <p class="error" id="{{ $name }}-error">{{ $message }}</p>
    @endif
</div>

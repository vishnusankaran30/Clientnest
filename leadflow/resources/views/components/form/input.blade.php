@props([
    'name',
    'label',
    'type' => 'text',
    'autocomplete' => null,
    'hint' => null,
    'value' => null,
    'bag' => 'default',
])
{{--
    Reusable labelled input with its validation error.
    Passwords are never re-filled after a failed submit; other fields use old().
--}}
<div>
    <label for="{{ $name }}" class="block text-sm font-medium text-text">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-lg border-0 px-3 py-2 text-sm shadow-sm ring-1 ring-inset focus:ring-2 focus:ring-primary '.($errors->getBag($bag)->has($name) ? 'ring-danger' : 'ring-border')]) }}
    >
    @if ($hint && ! $errors->getBag($bag)->has($name))
        <p class="mt-1 text-xs text-muted">{{ $hint }}</p>
    @endif
    @error($name, $bag)
        <p class="mt-1 text-sm text-danger-strong">{{ $message }}</p>
    @enderror
</div>

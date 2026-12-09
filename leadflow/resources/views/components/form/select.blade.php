@props([
    'name',
    'label',
    'options',          // [value => text]
    'selected' => null,
    'placeholder' => null,
    'bag' => 'default',
])
<div>
    <label for="{{ $name }}" class="block text-sm font-medium text-text">{{ $label }}</label>
    <select id="{{ $name }}" name="{{ $name }}"
            {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-lg border-0 bg-card px-3 py-2 text-sm shadow-sm ring-1 ring-inset focus:ring-2 focus:ring-primary '.($errors->getBag($bag)->has($name) ? 'ring-danger' : 'ring-border')]) }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected((string) old($name, $selected) === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
    @error($name, $bag)
        <p class="mt-1 text-sm text-danger-strong">{{ $message }}</p>
    @enderror
</div>

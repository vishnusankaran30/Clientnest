@props([
    'name',
    'label',
    'id' => null,            // set it when two fields on a page share a name
    'bag' => 'default',      // validation error bag
    'autocomplete' => 'current-password',
    'hint' => null,
    'hideLabel' => false,    // label for screen readers only
    'strength' => false,     // live weak / medium / strong meter
])
@php
    $id ??= $name;
    $hasError = $errors->getBag($bag)->has($name);
@endphp
{{--
    Password field with a show/hide button (Alpine "passwordInput" in components.js).
    No value attribute on purpose: a password is never refilled after a failed submit.
--}}
<div x-data="passwordInput">
    <label for="{{ $id }}" class="{{ $hideLabel ? 'sr-only' : 'block text-sm font-medium text-text' }}">{{ $label }}</label>

    <div class="relative {{ $hideLabel ? '' : 'mt-1' }}">
        <input x-ref="input" id="{{ $id }}" name="{{ $name }}" type="password" autocomplete="{{ $autocomplete }}"
               autocapitalize="off" spellcheck="false"
               @if ($strength) x-on:input="measure" @endif
               @if ($hasError) aria-invalid="true" @endif
               {{ $attributes->merge(['class' => 'block w-full rounded-lg border-0 py-2 pl-3 pr-10 text-sm shadow-sm ring-1 ring-inset focus:ring-2 focus:ring-primary '.($hasError ? 'ring-danger' : 'ring-border')]) }}>

        {{-- mousedown.prevent keeps the cursor in the input when clicking. --}}
        <button type="button" x-on:mousedown.prevent="keepFocus" x-on:click="toggle"
                aria-label="Show password" x-bind:aria-label="buttonLabel"
                aria-pressed="false" x-bind:aria-pressed="pressed"
                aria-controls="{{ $id }}"
                class="absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-r-lg text-muted hover:text-primary">
            <span x-show="hidden"><x-icon name="eye" /></span>
            <span x-cloak x-show="visible"><x-icon name="eye-off" /></span>
        </button>
    </div>

    @if ($strength)
        <div x-cloak x-show="level" class="mt-2">
            <div class="h-1.5 rounded-full bg-border" aria-hidden="true">
                <div class="h-1.5 rounded-full transition-all" x-bind:class="barClass"></div>
            </div>
            <p class="mt-1 text-xs text-muted" aria-live="polite">Password strength: <strong class="text-text" x-text="level"></strong></p>
        </div>
    @endif

    @if ($hint && ! $hasError)
        <p class="mt-1 text-xs text-muted">{{ $hint }}</p>
    @endif
    @error($name, $bag)
        <p class="mt-1 text-sm text-danger-strong">{{ $message }}</p>
    @enderror
</div>

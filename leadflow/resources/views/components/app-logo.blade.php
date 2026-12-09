@props(['variant' => 'full']) {{-- full | icon --}}
<img src="{{ asset($variant === 'icon' ? 'images/icon.svg' : 'images/logo.svg') }}"
     alt="{{ config('app.name') }}" {{ $attributes }}>

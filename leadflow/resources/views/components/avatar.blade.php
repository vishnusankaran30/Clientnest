@props(['user'])
{{-- Round avatar with the user's initial as a fallback. Size it with classes: class="h-8 w-8". --}}
@if ($user->avatarUrl())
    <img src="{{ $user->avatarUrl() }}" alt="" {{ $attributes->merge(['class' => 'rounded-full object-cover']) }}>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center justify-center rounded-full bg-primary-light font-semibold text-primary-hover']) }}>
        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}
    </span>
@endif

@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <x-head-assets />
</head>
<body class="min-h-screen bg-page font-sans text-text antialiased">
    <x-demo-banner />
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <a href="{{ url('/') }}" class="mb-8">
            <x-app-logo class="h-20 w-auto" />
        </a>

        <main class="w-full max-w-md rounded-xl bg-card p-8 shadow-sm ring-1 ring-border">
            {{ $slot }}
        </main>

        <p class="mt-6 text-xs text-muted">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
    </div>
</body>
</html>

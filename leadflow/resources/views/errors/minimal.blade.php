<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <x-head-assets />
</head>
<body class="flex min-h-screen flex-col items-center justify-center gap-4 bg-page font-sans text-text">
    <p class="text-lg">@yield('code') · @yield('message')</p>
    <a href="/" class="text-sm font-medium text-primary hover:underline">Go to the home page</a>
</body>
</html>

@props(['title' => null])
@php
    $navItems = [
        ['label' => 'Dashboard', 'icon' => 'home', 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard')],
        ['label' => 'Leads', 'icon' => 'users', 'href' => route('leads.index'), 'active' => request()->routeIs('leads.*')],
        ['label' => 'Customers', 'icon' => 'building', 'href' => route('customers.index'), 'active' => request()->routeIs('customers.*')],
        ['label' => 'Pipeline', 'icon' => 'columns', 'href' => route('pipeline'), 'active' => request()->routeIs('pipeline')],
        ['label' => 'Calls & meetings', 'icon' => 'phone', 'href' => route('communications.index'), 'active' => request()->routeIs('communications.*', 'meetings.*')],
        ['label' => 'Profile', 'icon' => 'user', 'href' => route('profile.edit'), 'active' => request()->routeIs('profile.*')],
        ['label' => 'Security', 'icon' => 'shield', 'href' => route('security.show'), 'active' => request()->routeIs('security.*')],
    ];

    if (auth()->user()->isAdmin()) {
        $navItems[] = ['label' => 'Team', 'icon' => 'team', 'href' => route('team.index'), 'active' => request()->routeIs('team.*')];
        $navItems[] = ['label' => 'WhatsApp templates', 'icon' => 'chat', 'href' => route('whatsapp-templates.index'), 'active' => request()->routeIs('whatsapp-templates.*')];
        $navItems[] = ['label' => 'Integrations', 'icon' => 'link', 'href' => route('integrations.show'), 'active' => request()->routeIs('integrations.*')];
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <x-head-assets />
</head>
<body class="bg-page font-sans text-text antialiased">
    <x-demo-banner />
    {{-- x-data picks an Alpine component from resources/js/components.js. --}}
    <div x-data="sidebar" x-bind:data-collapsed="collapsedState" class="group/shell min-h-screen">

        {{-- Mobile backdrop --}}
        <div x-cloak x-show="isOpen" x-on:click="close"
             class="fixed inset-0 z-30 bg-text/50 lg:hidden"></div>

        {{-- Sidebar --}}
        <aside x-bind:class="panelClass"
               class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full transform flex-col border-r border-border bg-card transition-all lg:translate-x-0 lg:group-data-[collapsed=true]/shell:w-20">
            <a href="{{ route('dashboard') }}" class="flex h-16 items-center gap-2 px-5 text-xl font-semibold text-text">
                <x-app-logo variant="icon" class="h-9 w-9 shrink-0" />
                <span class="lg:group-data-[collapsed=true]/shell:hidden">{{ config('app.name') }}</span>
            </a>

            <nav class="mt-4 flex-1 space-y-1 px-3">
                @foreach ($navItems as $item)
                    <a href="{{ $item['href'] }}" title="{{ $item['label'] }}"
                       @if ($item['active']) aria-current="page" @endif
                       class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium lg:group-data-[collapsed=true]/shell:justify-center
                              {{ $item['active'] ? 'bg-primary text-white' : 'text-text hover:bg-primary-light hover:text-primary-hover' }}">
                        <x-icon :name="$item['icon']" class="shrink-0" />
                        <span class="lg:group-data-[collapsed=true]/shell:sr-only">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <button type="button" x-on:click="toggleCollapsed" aria-label="Collapse or expand sidebar"
                    class="m-3 hidden items-center justify-center rounded-lg p-2 text-muted hover:bg-primary-light hover:text-primary-hover lg:flex">
                <x-icon name="collapse" class="group-data-[collapsed=true]/shell:rotate-180" />
            </button>
        </aside>

        {{-- Main column --}}
        <div class="min-w-0 transition-all lg:pl-64 lg:group-data-[collapsed=true]/shell:pl-20">
            {{-- Topbar --}}
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-border bg-card px-4 sm:px-6">
                <button type="button" x-on:click="open" class="rounded-md p-2 text-muted hover:bg-page lg:hidden"
                        aria-label="Open sidebar">
                    <x-icon name="menu" class="h-6 w-6" />
                </button>

                <h1 class="text-lg font-semibold">{{ $title ?? 'Dashboard' }}</h1>

                {{-- User menu --}}
                <div x-data="dropdown" class="relative">
                    <button type="button" x-on:click="toggle" class="flex items-center gap-2 rounded-full p-1 hover:bg-page">
                        <x-avatar :user="auth()->user()" class="h-8 w-8 text-sm" />
                        <span class="hidden text-sm font-medium sm:block">{{ auth()->user()->name }}</span>
                    </button>
                    <div x-cloak x-show="isOpen" x-on:click.outside="close"
                         class="absolute right-0 mt-2 w-44 rounded-lg bg-card py-1 shadow-lg ring-1 ring-border">
                        <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-text hover:bg-page">Profile</a>
                        <a href="{{ route('security.show') }}" class="block px-4 py-2 text-sm text-text hover:bg-page">Security</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2 text-left text-sm text-text hover:bg-page">
                                Log out
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="p-4 sm:p-6">
                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>

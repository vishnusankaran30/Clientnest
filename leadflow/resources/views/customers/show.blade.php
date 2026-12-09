<x-layouts.app title="Customer">
    <x-communication :subject="$customer" class="max-w-4xl space-y-6">
        <x-flash />

        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold">{{ $customer->name }}</h2>
                <p class="text-sm text-muted">{{ $customer->company_name }}</p>
            </div>
            <span class="rounded-full bg-primary-light px-3 py-1 text-xs font-medium text-primary-hover">{{ $customer->status->label() }}</span>
        </div>

        {{-- Tabs are plain links (?tab=...), so they work without JavaScript and can be bookmarked. --}}
        <nav aria-label="Customer sections" class="flex gap-1 overflow-x-auto border-b border-border text-sm">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('customers.show', [$customer, 'tab' => $key]) }}"
                   @if ($tab === $key) aria-current="page" @endif
                   class="whitespace-nowrap border-b-2 px-3 py-2 font-medium {{ $tab === $key ? 'border-primary text-primary' : 'border-transparent text-muted hover:text-text' }}">{{ $label }}</a>
            @endforeach
        </nav>

        @include('customers.tabs.'.$tab)
    </x-communication>
</x-layouts.app>

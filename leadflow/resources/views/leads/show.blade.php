<x-layouts.app title="Lead">
    <x-communication :subject="$lead" class="max-w-2xl space-y-6">
        <x-flash />

        @if ($lead->isConverted())
            <div class="rounded-lg bg-primary-light px-4 py-3 text-sm text-primary-hover ring-1 ring-primary/30">
                This lead was converted and is read-only.
                @if ($lead->customer)
                    @can('view', $lead->customer)
                        <a href="{{ route('customers.show', $lead->customer) }}" class="font-semibold underline">Open the customer</a>
                    @endcan
                @endif
            </div>
        @endif

        <div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
            <div class="flex items-start justify-between gap-4">
                <h2 class="text-xl font-semibold">{{ $lead->name }}</h2>
                <span class="rounded-full px-3 py-1 text-xs font-medium {{ $lead->status->badgeClasses() }}">{{ $lead->status->label() }}</span>
            </div>

            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-muted">Email</dt><dd>{{ $lead->email ?? '—' }}</dd></div>
                <div><dt class="text-muted">Phone</dt><dd>{{ $lead->phone ?? '—' }}<x-phone-actions :subject="$lead" :phone="$lead->phone" /></dd></div>
                <div><dt class="text-muted">Value</dt><dd>{{ number_format((float) $lead->value, 2) }}</dd></div>
                <div><dt class="text-muted">Source</dt><dd>{{ $lead->source->label() }}</dd></div>
                <div><dt class="text-muted">Assigned to</dt><dd>{{ $lead->assignee?->name ?? 'Unassigned' }}</dd></div>
                <div><dt class="text-muted">Created</dt><dd>{{ $lead->created_at->format('d M Y, H:i') }}</dd></div>
            </dl>

            <div class="mt-6 flex flex-wrap items-center gap-4">
                @can('update', $lead)
                    <a href="{{ route('leads.edit', $lead) }}" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">Edit</a>
                @endcan
                @if ($lead->status === \App\Enums\LeadStatus::Won)
                    @include('leads._convert')
                @endif
                <a href="{{ route('leads.index') }}" class="text-sm text-muted hover:underline">Back to leads</a>

                @can('delete', $lead)
                    <form method="POST" action="{{ route('leads.destroy', $lead) }}" class="ml-auto"
                          data-confirm="Delete this lead?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-sm text-danger-strong hover:underline">Delete</button>
                    </form>
                @endcan
            </div>
        </div>

        <nav aria-label="Lead sections" class="flex gap-1 border-b border-border text-sm">
            @foreach (['overview' => 'Overview', 'calls' => 'Calls & meetings'] as $key => $label)
                <a href="{{ route('leads.show', [$lead, 'tab' => $key]) }}"
                   @if ($tab === $key) aria-current="page" @endif
                   class="border-b-2 px-3 py-2 font-medium {{ $tab === $key ? 'border-primary text-primary' : 'border-transparent text-muted hover:text-text' }}">{{ $label }}</a>
            @endforeach
        </nav>

        @if ($tab === 'calls')
            @include('communications._history', ['subject' => $lead])
        @else
            @include('leads._activity')
        @endif
    </x-communication>
</x-layouts.app>

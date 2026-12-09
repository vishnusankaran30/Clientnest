<x-layouts.app title="Leads">
    @php
        $enumOptions = fn (array $cases) => collect($cases)->mapWithKeys(fn ($case) => [$case->value => $case->label()]);
        $isAdmin = auth()->user()->isAdmin();
    @endphp

    <div class="space-y-4">
        <x-flash />

        @if ($errors->any())
            <div role="alert" class="rounded-lg bg-danger-light px-4 py-3 text-sm text-danger-strong ring-1 ring-danger/40">{{ $errors->first() }}</div>
        @endif

        <div class="flex items-center justify-between gap-4">
            <p class="text-sm text-muted">{{ $leads->total() }} {{ \Illuminate\Support\Str::plural('lead', $leads->total()) }}</p>
            <div class="flex items-center gap-4">
                {{-- Passes the current filters on to the export. --}}
                <a href="{{ route('leads.export', array_filter($filters)) }}" class="text-sm font-medium text-primary hover:underline">Export CSV</a>
                @if ($isAdmin)
                    <a href="{{ route('leads.import.create') }}" class="text-sm font-medium text-primary hover:underline">Import CSV</a>
                @endif
                <a href="{{ route('leads.create') }}" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">New lead</a>
            </div>
        </div>

        {{-- A GET form: the filters live in the URL, so they can be bookmarked. --}}
        <form method="GET" action="{{ route('leads.index') }}"
              class="grid gap-3 rounded-xl bg-card p-4 shadow-sm ring-1 ring-border sm:grid-cols-3 lg:grid-cols-6">
            <x-form.input name="search" label="Search" :value="$filters['search'] ?? null" placeholder="Name, email, phone" />
            <x-form.select name="status" label="Status" placeholder="All" :selected="$filters['status'] ?? null"
                           :options="$enumOptions(\App\Enums\LeadStatus::cases())" />
            <x-form.select name="source" label="Source" placeholder="All" :selected="$filters['source'] ?? null"
                           :options="$enumOptions(\App\Enums\LeadSource::cases())" />
            @if ($isAdmin)
                <x-form.select name="assigned_to" label="Assigned to" placeholder="Anyone" :selected="$filters['assigned_to'] ?? null"
                               :options="['unassigned' => 'Unassigned'] + $owners->pluck('name', 'id')->all()" />
            @endif
            <x-form.input name="from" label="Created from" type="date" :value="$filters['from'] ?? null" />
            <x-form.input name="to" label="Created to" type="date" :value="$filters['to'] ?? null" />

            <div class="col-span-full flex items-center gap-4">
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">Apply filters</button>
                <a href="{{ route('leads.index') }}" class="text-sm text-muted hover:underline">Clear</a>
            </div>
        </form>

        <div class="overflow-x-auto rounded-xl bg-card shadow-sm ring-1 ring-border">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-border text-muted">
                    <tr>
                        <th class="px-4 py-3 font-medium">Name</th>
                        <th class="px-4 py-3 font-medium">Contact</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Source</th>
                        <th class="px-4 py-3 text-right font-medium">Value</th>
                        @if ($isAdmin)<th class="px-4 py-3 font-medium">Assigned to</th>@endif
                        <th class="px-4 py-3 font-medium">Created</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($leads as $lead)
                        <tr class="hover:bg-page">
                            <td class="px-4 py-3">
                                <a href="{{ route('leads.show', $lead) }}" class="font-medium text-primary hover:underline">{{ $lead->name }}</a>
                            </td>
                            <td class="px-4 py-3">
                                <div>{{ $lead->email }}</div>
                                <div class="text-muted">{{ $lead->phone }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $lead->status->badgeClasses() }}">{{ $lead->status->label() }}</span>
                            </td>
                            <td class="px-4 py-3">{{ $lead->source->label() }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $lead->value, 2) }}</td>
                            @if ($isAdmin)<td class="px-4 py-3">{{ $lead->assignee?->name ?? 'Unassigned' }}</td>@endif
                            <td class="whitespace-nowrap px-4 py-3">{{ $lead->created_at->format('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-muted">No leads found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $leads->links() }}
    </div>
</x-layouts.app>

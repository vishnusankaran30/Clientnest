<x-layouts.app title="Customers">
    <div class="space-y-4">
        <x-flash />

        @if ($errors->any())
            <div role="alert" class="rounded-lg bg-danger-light px-4 py-3 text-sm text-danger-strong ring-1 ring-danger/40">{{ $errors->first() }}</div>
        @endif

        <div class="flex items-center justify-between gap-4">
            <p class="text-sm text-muted">{{ $customers->total() }} {{ \Illuminate\Support\Str::plural('customer', $customers->total()) }}</p>
            <a href="{{ route('customers.export', array_filter($filters)) }}" class="text-sm font-medium text-primary hover:underline">Export CSV</a>
        </div>

        <form method="GET" action="{{ route('customers.index') }}"
              class="grid gap-3 rounded-xl bg-card p-4 shadow-sm ring-1 ring-border sm:grid-cols-3 lg:grid-cols-5">
            <x-form.input name="search" label="Search" :value="$filters['search'] ?? null" placeholder="Name, company, phone" />
            <x-form.select name="status" label="Status" placeholder="All" :selected="$filters['status'] ?? null"
                           :options="collect(\App\Enums\CustomerStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])" />
            <x-form.select name="tag" label="Tag" placeholder="Any" :selected="$filters['tag'] ?? null"
                           :options="$tags->mapWithKeys(fn ($tag) => [$tag => $tag])" />
            <x-form.select name="city" label="City" placeholder="Any" :selected="$filters['city'] ?? null"
                           :options="$cities->mapWithKeys(fn ($city) => [$city => $city])" />
            @if (auth()->user()->isAdmin())
                <x-form.select name="owner_id" label="Owner" placeholder="Anyone" :selected="$filters['owner_id'] ?? null"
                               :options="$owners->pluck('name', 'id')" />
            @endif

            <div class="col-span-full flex items-center gap-4">
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">Apply filters</button>
                <a href="{{ route('customers.index') }}" class="text-sm text-muted hover:underline">Clear</a>
            </div>
        </form>

        <div class="overflow-x-auto rounded-xl bg-card shadow-sm ring-1 ring-border">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-border text-muted">
                    <tr>
                        <th class="px-4 py-3 font-medium">Name</th>
                        <th class="px-4 py-3 font-medium">Contact</th>
                        <th class="px-4 py-3 font-medium">City</th>
                        <th class="px-4 py-3 font-medium">Tags</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Owner</th>
                        <th class="px-4 py-3 text-right font-medium">Lifetime value</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($customers as $customer)
                        <tr class="hover:bg-page">
                            <td class="px-4 py-3">
                                <a href="{{ route('customers.show', $customer) }}" class="font-medium text-primary hover:underline">{{ $customer->name }}</a>
                                <div class="text-muted">{{ $customer->company_name }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div>{{ $customer->email }}</div>
                                <div class="text-muted">{{ $customer->phone }}</div>
                            </td>
                            <td class="px-4 py-3">{{ $customer->city }}</td>
                            <td class="px-4 py-3">
                                @foreach ($customer->tags ?? [] as $tag)
                                    <span class="mr-1 inline-block rounded-full bg-primary-light px-2 py-0.5 text-xs text-primary-hover">{{ $tag }}</span>
                                @endforeach
                            </td>
                            <td class="px-4 py-3">{{ $customer->status->label() }}</td>
                            <td class="px-4 py-3">{{ $customer->owner?->name ?? 'Unassigned' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $customer->lifetime_value, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-muted">No customers found. Convert a won lead to add one.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $customers->links() }}
    </div>
</x-layouts.app>

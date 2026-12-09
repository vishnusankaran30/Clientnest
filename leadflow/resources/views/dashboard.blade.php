<x-layouts.app title="Dashboard">
    <div class="space-y-6">
        <x-flash />

        <div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
            <h2 class="text-lg font-semibold">Welcome, {{ $user->name }}</h2>
            <p class="mt-1 text-sm text-muted">{{ $user->company->name }} · {{ $user->role->label() }}</p>
        </div>

        <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                'Total leads' => number_format($cards['total']),
                'New this week' => number_format($cards['new_this_week']),
                'Conversion rate' => $cards['conversion_rate'].'%',
                'Total won value' => number_format($cards['won_value'], 2),
            ] as $label => $figure)
                <div class="rounded-xl border-t-4 border-secondary bg-card p-5 shadow-sm ring-1 ring-border">
                    <dt class="text-sm text-muted">{{ $label }}</dt>
                    <dd class="mt-1 text-3xl font-semibold">{{ $figure }}</dd>
                </div>
            @endforeach
        </dl>

        <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            @foreach ([
                ['Total customers', number_format($customerCards['customers']), null],
                ['Revenue this month', number_format($customerCards['revenue'], 2), null],
                ['Pending payments', number_format($customerCards['unpaid'], 2), $customerCards['overdue'] ? $customerCards['overdue'].' overdue' : null],
                ['Calls today', number_format($customerCards['calls_today']), null],
                ['Upcoming meetings', number_format($customerCards['meetings']), null],
            ] as [$label, $figure, $hint])
                <div class="rounded-xl border-t-4 border-primary bg-card p-5 shadow-sm ring-1 ring-border">
                    <dt class="text-sm text-muted">{{ $label }}</dt>
                    <dd class="mt-1 text-3xl font-semibold">{{ $figure }}</dd>
                    @if ($hint)
                        <p class="mt-1 text-sm font-medium text-danger-strong">{{ $hint }}</p>
                    @endif
                </div>
            @endforeach
        </dl>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-chart-card title="Leads by source" type="pie" :data="$bySource" />
            <x-chart-card title="Pipeline by status" type="bar" :data="$byStatus" />
            <x-chart-card title="Leads created per month" type="line" :data="$perMonth" class="lg:col-span-2" />
            <x-chart-card title="Lead-to-customer conversion per month" type="line" :data="$conversionPerMonth" empty="No leads to chart yet." class="lg:col-span-2" />
            <x-chart-card title="Call outcomes (last 30 days)" type="pie" :data="$callOutcomes" empty="No calls logged in the last 30 days." />
            @if ($callsPerUser)
                <x-chart-card title="Calls per user (last 30 days)" type="column" :data="$callsPerUser" empty="No calls logged in the last 30 days." />
            @endif
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ($widgets as $widget)
                <section class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
                    <h3 class="flex items-center justify-between text-lg font-semibold">
                        {{ $widget['title'] }}
                        <span class="rounded-full px-3 py-1 text-xs font-medium {{ $widget['overdue'] && $widget['total'] ? 'bg-danger-light text-danger-strong' : 'bg-secondary-light text-text' }}">
                            {{ $widget['total'] }}
                        </span>
                    </h3>

                    <ul class="mt-3 divide-y divide-border">
                        @forelse ($widget['followUps'] as $followUp)
                            <li class="flex items-center justify-between gap-4 py-3 text-sm">
                                <div>
                                    <a href="{{ route($followUp->routePrefix().'.show', $followUp->followable) }}" class="font-medium text-primary hover:underline">{{ $followUp->followable->name }}</a>
                                    <p>{{ $followUp->title }}</p>
                                    <p class="{{ $widget['overdue'] ? 'text-danger-strong' : 'text-muted' }}">
                                        {{ $followUp->due_at->format($widget['overdue'] ? 'd M, H:i' : 'H:i') }}
                                    </p>
                                </div>
                                <form method="POST" action="{{ route($followUp->routePrefix().'.follow-ups.complete', [$followUp->followable, $followUp]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="shrink-0 text-primary hover:underline">Done</button>
                                </form>
                            </li>
                        @empty
                            <li class="py-3 text-sm text-muted">Nothing here.</li>
                        @endforelse
                    </ul>

                    @if ($widget['total'] > $widget['followUps']->count())
                        <p class="mt-2 text-xs text-muted">Showing the oldest {{ $widget['followUps']->count() }} of {{ $widget['total'] }}.</p>
                    @endif
                </section>
            @endforeach
        </div>
    </div>
</x-layouts.app>

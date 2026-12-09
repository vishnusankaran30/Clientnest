<x-layouts.app title="Pipeline">
    <div data-board>
        <p class="mb-4 text-sm text-muted">Drag a card to another column to change its status.</p>

        {{-- Filled by board.js when a save fails. --}}
        <p data-board-error role="alert" hidden
           class="mb-4 rounded-lg bg-danger-light px-4 py-3 text-sm text-danger-strong ring-1 ring-danger/40"></p>

        <div class="flex gap-4 overflow-x-auto pb-4">
            @foreach ($columns as $column)
                <section class="flex w-64 shrink-0 flex-col rounded-xl bg-page p-3" data-column="{{ $column['status']->value }}">
                    <header class="mb-3">
                        <div class="flex items-center justify-between">
                            <h3 class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $column['status']->badgeClasses() }}">
                                {{ $column['status']->label() }}
                            </h3>
                            <span class="text-sm font-medium text-muted" data-count>{{ $column['count'] }}</span>
                        </div>
                        <p class="mt-1 text-xs text-muted">Value: <span data-total>{{ number_format($column['total'], 2) }}</span></p>
                    </header>

                    <ul class="min-h-40 flex-1 space-y-2" data-cards data-status="{{ $column['status']->value }}">
                        @foreach ($column['leads'] as $lead)
                            <li class="cursor-grab rounded-lg bg-card p-3 text-sm shadow-sm ring-1 ring-border"
                                data-url="{{ route('leads.status', $lead) }}">
                                <a href="{{ route('leads.show', $lead) }}" class="font-medium text-primary hover:underline">{{ $lead->name }}</a>
                                <p class="tabular-nums text-muted">{{ number_format((float) $lead->value, 2) }}</p>
                                @if (auth()->user()->isAdmin())
                                    <p class="text-xs text-muted">{{ $lead->assignee?->name ?? 'Unassigned' }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    @if ($column['count'] > $column['leads']->count())
                        <a href="{{ route('leads.index', ['status' => $column['status']->value]) }}"
                           class="mt-3 text-xs text-primary hover:underline">
                            Showing the latest {{ $column['leads']->count() }}. View all
                        </a>
                    @endif
                </section>
            @endforeach
        </div>
    </div>
</x-layouts.app>

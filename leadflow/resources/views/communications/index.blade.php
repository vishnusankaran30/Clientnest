<x-layouts.app title="Calls & meetings">
    @php($enumOptions = fn (array $cases) => collect($cases)->mapWithKeys(fn ($case) => [$case->value => $case->label()]))

    <div class="space-y-4">
        <x-flash />

        @if ($errors->any())
            <div role="alert" class="rounded-lg bg-danger-light px-4 py-3 text-sm text-danger-strong ring-1 ring-danger/40">{{ $errors->first() }}</div>
        @endif

        @if ($meetings->isNotEmpty())
            <div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
                <h2 class="text-lg font-semibold">Upcoming meetings</h2>
                <ul class="mt-3 divide-y divide-border text-sm">
                    @foreach ($meetings as $meeting)
                        @continue(! auth()->user()->can('view', $meeting))
                        <li class="flex flex-wrap justify-between gap-2 py-2">
                            <a href="{{ route('meetings.show', $meeting) }}" class="text-primary hover:underline">{{ $meeting->title }}</a>
                            <span class="text-muted">{{ $meeting->meetable->name }} · {{ $meeting->scheduled_at->format('d M Y, H:i') }} · {{ $meeting->user?->name }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex items-center justify-between gap-4">
            <p class="text-sm text-muted">{{ $calls->total() }} {{ \Illuminate\Support\Str::plural('log', $calls->total()) }}</p>
            <a href="{{ route('communications.export', array_filter($filters)) }}" class="text-sm font-medium text-primary hover:underline">Export CSV</a>
        </div>

        <form method="GET" action="{{ route('communications.index') }}"
              class="grid gap-3 rounded-xl bg-card p-4 shadow-sm ring-1 ring-border sm:grid-cols-3 lg:grid-cols-5">
            @if ($users->isNotEmpty())
                <x-form.select name="user_id" label="User" placeholder="Anyone" :selected="$filters['user_id'] ?? null" :options="$users" />
            @endif
            <x-form.select name="channel" label="Channel" placeholder="All" :selected="$filters['channel'] ?? null"
                           :options="$enumOptions(\App\Enums\CallChannel::cases())" />
            <x-form.select name="outcome" label="Outcome" placeholder="All" :selected="$filters['outcome'] ?? null"
                           :options="$enumOptions(\App\Enums\CallOutcome::cases())" />
            <x-form.input name="from" label="From" type="date" :value="$filters['from'] ?? null" />
            <x-form.input name="to" label="To" type="date" :value="$filters['to'] ?? null" />
            <div class="col-span-full flex items-center gap-4">
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">Apply filters</button>
                <a href="{{ route('communications.index') }}" class="text-sm text-muted hover:underline">Clear</a>
            </div>
        </form>

        <div class="overflow-x-auto rounded-xl bg-card shadow-sm ring-1 ring-border">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-border text-muted">
                    <tr>
                        <th class="px-4 py-3 font-medium">Date</th>
                        <th class="px-4 py-3 font-medium">User</th>
                        <th class="px-4 py-3 font-medium">Record</th>
                        <th class="px-4 py-3 font-medium">Channel</th>
                        <th class="px-4 py-3 font-medium">Outcome</th>
                        <th class="px-4 py-3 font-medium">Duration</th>
                        <th class="px-4 py-3 font-medium">Notes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($calls as $call)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3">{{ $call->started_at->format('d M Y, H:i') }}</td>
                            <td class="px-4 py-3">{{ $call->user?->name }}</td>
                            <td class="px-4 py-3">
                                @if ($call->callable && auth()->user()->can('view', $call->callable))
                                    <a href="{{ route($call->callable_type.'s.show', [$call->callable, 'tab' => 'calls']) }}" class="text-primary hover:underline">{{ $call->callable->name }}</a>
                                @else
                                    <span class="text-muted">Not available</span>
                                @endif
                                <div class="text-muted">{{ $call->phone }}</div>
                            </td>
                            <td class="px-4 py-3">{{ $call->channel->label() }}</td>
                            <td class="px-4 py-3">{{ $call->outcome?->label() ?? '—' }}</td>
                            <td class="px-4 py-3 tabular-nums">{{ $call->duration_seconds ? gmdate('G:i:s', $call->duration_seconds) : '—' }}</td>
                            <td class="max-w-xs truncate px-4 py-3" title="{{ $call->notes }}">{{ $call->notes }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-muted">No calls found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $calls->links() }}
    </div>
</x-layouts.app>

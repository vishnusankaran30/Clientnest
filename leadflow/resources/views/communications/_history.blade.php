{{-- Needs $subject, $calls and $meetings. --}}
@can('update', $subject)
    <div class="flex flex-wrap items-center gap-3 rounded-xl bg-card p-4 shadow-sm ring-1 ring-border">
        <button type="button" @click="openMeeting" class="rounded-lg bg-secondary px-4 py-2 text-sm font-semibold text-black hover:opacity-90">Schedule meeting</button>
        @foreach (\App\Support\SubjectContacts::phones($subject) as $number => $name)
            <div class="text-sm">
                <span class="text-muted">{{ $name }} · {{ $number }}</span>
                <x-phone-actions :subject="$subject" :phone="$number" />
            </div>
        @endforeach
    </div>
@endcan

<div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
    <h3 class="text-lg font-semibold">Meetings</h3>
    <ul class="mt-3 divide-y divide-border text-sm">
        @forelse ($meetings as $meeting)
            <li class="flex flex-wrap justify-between gap-2 py-2">
                <a href="{{ route('meetings.show', $meeting) }}" class="text-primary hover:underline">{{ $meeting->title }}</a>
                <span class="text-muted">{{ $meeting->status->label() }} · {{ $meeting->scheduled_at->format('d M Y, H:i') }}</span>
            </li>
        @empty
            <li class="py-2 text-muted">No meetings scheduled.</li>
        @endforelse
    </ul>
</div>

<div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
    <h3 class="text-lg font-semibold">Calls and messages</h3>
    <ul class="mt-3 divide-y divide-border text-sm">
        @forelse ($calls as $call)
            <li class="py-2">
                <div class="flex flex-wrap justify-between gap-2">
                    <span class="font-medium">{{ $call->channel->label() }}{{ $call->outcome ? ' · '.$call->outcome->label() : '' }}{{ $call->duration_seconds ? ' · '.gmdate('G:i:s', $call->duration_seconds) : '' }}</span>
                    <span class="text-muted">{{ $call->started_at->format('d M Y, H:i') }} · {{ $call->user?->name ?? 'System' }}</span>
                </div>
                @if ($call->notes)<p class="mt-1 whitespace-pre-line break-words text-muted">{{ $call->notes }}</p>@endif
            </li>
        @empty
            <li class="py-2 text-muted">Nothing logged.</li>
        @endforelse
    </ul>
</div>

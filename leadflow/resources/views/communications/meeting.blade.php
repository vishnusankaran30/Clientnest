<x-layouts.app title="Meeting">
    @php
        $prefix = $subject instanceof \App\Models\Lead ? 'leads' : 'customers';
        $message = "{$meeting->title} on {$meeting->scheduled_at->format('d M Y, H:i')}. Join here: {$meeting->meeting_link}";
        $logUrl = auth()->user()->can('update', $subject) ? route($prefix.'.whatsapp.store', $subject) : '';
    @endphp

    <div class="max-w-2xl space-y-6">
        <x-flash />
        @error('email')<div role="alert" class="rounded-lg bg-danger-light px-4 py-3 text-sm text-danger-strong">{{ $message }}</div>@enderror

        <div x-data="meetingShare" data-link="{{ $meeting->meeting_link }}" class="space-y-5 rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
            <div>
                <h2 class="text-xl font-semibold">{{ $meeting->title }}</h2>
                <p class="text-sm text-muted">
                    {{ $meeting->scheduled_at->format('d M Y, H:i') }} ({{ config('app.timezone') }}) · {{ $meeting->duration_minutes }} minutes · {{ $meeting->status->label() }}
                </p>
                <a href="{{ route($prefix.'.show', [$subject, 'tab' => 'calls']) }}" class="text-sm text-primary hover:underline">{{ $subject->name }}</a>
            </div>

            @if ($isOpen)
                <div>
                    <label for="link" class="block text-sm font-medium">Meeting link</label>
                    <div class="mt-1 flex flex-wrap gap-2">
                        <input id="link" x-ref="link" readonly value="{{ $meeting->meeting_link }}" class="min-w-0 flex-1 rounded-lg border-0 bg-page px-3 py-2 text-sm ring-1 ring-inset ring-border">
                        <button type="button" @click="copy" x-text="copyLabel" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">Copy link</button>
                        <a href="{{ $meeting->meeting_link }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-secondary px-4 py-2 text-sm font-semibold text-black hover:opacity-90">Join</a>
                    </div>
                </div>

                <div>
                    <h3 class="text-sm font-medium">Send on WhatsApp</h3>
                    <div class="mt-1 flex flex-wrap gap-2">
                        @forelse ($phones as $number => $name)
                            <a href="https://wa.me/{{ ltrim($number, '+') }}?text={{ rawurlencode($message) }}" target="_blank" rel="noopener noreferrer"
                               @click="shared" data-log-url="{{ $logUrl }}" data-phone="{{ $number }}" data-message="{{ $message }}"
                               class="rounded-lg bg-success px-4 py-2 text-sm font-semibold text-black hover:opacity-90">{{ $name }} · {{ $number }}</a>
                        @empty
                            <p class="text-sm text-muted">No phone number on this record.</p>
                        @endforelse
                    </div>
                </div>

                <div>
                    <h3 class="text-sm font-medium">Send by email</h3>
                    @if ($emails)
                        <form method="POST" action="{{ route('meetings.email', $meeting) }}" class="mt-1 flex flex-wrap gap-2">
                            @csrf
                            <select name="email" aria-label="Recipient" class="min-w-0 flex-1 rounded-lg border-0 bg-card px-3 py-2 text-sm ring-1 ring-inset ring-border">
                                @foreach ($emails as $email => $name)
                                    <option value="{{ $email }}">{{ $name }} · {{ $email }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">Send invitation</button>
                        </form>
                    @else
                        <p class="mt-1 text-sm text-muted">No email address on this record.</p>
                    @endif
                </div>

                <form method="POST" action="{{ route('meetings.cancel', $meeting) }}" data-confirm="Cancel this meeting?">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="text-sm text-danger-strong hover:underline">Cancel meeting</button>
                </form>
            @else
                <p class="text-sm text-muted">This meeting is {{ strtolower($meeting->status->label()) }}.</p>
            @endif
        </div>
    </div>
</x-layouts.app>

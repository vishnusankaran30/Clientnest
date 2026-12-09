<div class="grid gap-6 md:grid-cols-2">
    <form method="POST" action="{{ route('customers.notes.store', $customer) }}" class="space-y-3 rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
        @csrf
        <label for="body" class="block text-lg font-semibold">Add a note</label>
        <textarea id="body" name="body" rows="4" maxlength="5000" required
                  class="block w-full rounded-lg border-0 px-3 py-2 text-sm shadow-sm ring-1 ring-inset focus:ring-2 focus:ring-primary {{ $errors->has('body') ? 'ring-danger' : 'ring-border' }}">{{ old('body') }}</textarea>
        @error('body')<p class="text-sm text-danger-strong">{{ $message }}</p>@enderror
        <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">Save note</button>
    </form>

    <form method="POST" action="{{ route('customers.follow-ups.store', $customer) }}" class="space-y-3 rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
        @csrf
        <h3 class="text-lg font-semibold">Schedule a follow-up</h3>
        <x-form.input name="title" label="What to do" maxlength="255" required />
        <x-form.input name="due_at" label="When ({{ config('app.timezone') }})" type="datetime-local" required />
        <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">Schedule</button>
    </form>
</div>

<div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
    <h3 class="text-lg font-semibold">Timeline</h3>

    <ol class="mt-4 space-y-5 border-l border-border pl-5 text-sm">
        @forelse ($timeline as $entry)
            @php($record = $entry['record'])
            <li>
                <p class="text-xs text-muted">
                    {{ $entry['at']->format('d M Y, H:i') }} · {{ $record->user?->name ?? 'System' }}
                    @if ($entry['origin'] === 'lead') · <span class="rounded bg-page px-1.5 py-0.5">Lead history</span> @endif
                </p>

                @if ($entry['type'] === 'note')
                    <p class="mt-1 whitespace-pre-line break-words">{{ $record->body }}</p>
                @elseif ($entry['type'] === 'follow_up')
                    <p class="mt-1">
                        <span class="font-medium">Follow-up:</span> {{ $record->title }}
                        <span class="{{ $record->isOverdue() ? 'text-danger-strong' : 'text-muted' }}">(due {{ $record->due_at->format('d M Y, H:i') }}{{ $record->isOverdue() ? ', overdue' : '' }})</span>
                        @if ($record->isCompleted())<span class="text-success-strong">Done {{ $record->completed_at->format('d M, H:i') }}</span>@endif
                    </p>
                @elseif ($record->type === \App\Models\ActivityLog::STATUS_CHANGED)
                    <p class="mt-1">Status changed from <strong>{{ \App\Enums\LeadStatus::from($record->properties['from'])->label() }}</strong>
                        to <strong>{{ \App\Enums\LeadStatus::from($record->properties['to'])->label() }}</strong></p>
                @elseif ($record->type === \App\Models\ActivityLog::CONVERTED)
                    <p class="mt-1">Converted from lead to customer</p>
                @else
                    <p class="mt-1 break-words">{{ $record->properties['text'] ?? '' }}</p>
                @endif

                {{-- Lead entries are history; only this customer's own entries can be changed. --}}
                @if (in_array($entry['type'], ['note', 'follow_up'], true))
                    <div class="mt-1 flex gap-4">
                        @if ($entry['type'] === 'follow_up' && ! $record->isCompleted())
                            @can('complete', $record)
                                <form method="POST" action="{{ route($record->routePrefix().'.follow-ups.complete', [$record->followable, $record]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-primary hover:underline">Mark done</button>
                                </form>
                            @endcan
                        @endif
                        @if ($entry['origin'] === 'customer')
                            @can('delete', $record)
                                <form method="POST" data-confirm="Delete this entry?"
                                      action="{{ route($entry['type'] === 'note' ? 'customers.notes.destroy' : 'customers.follow-ups.destroy', [$customer, $record]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-danger-strong hover:underline">Delete</button>
                                </form>
                            @endcan
                        @endif
                    </div>
                @endif
            </li>
        @empty
            <li class="text-muted">Nothing yet.</li>
        @endforelse
    </ol>
</div>

<div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
    <dl class="grid gap-4 text-sm sm:grid-cols-2">
        <div><dt class="text-muted">Email</dt><dd class="break-words">{{ $customer->email ?? '—' }}</dd></div>
        <div><dt class="text-muted">Phone</dt><dd>{{ $customer->phone ?? '—' }}<x-phone-actions :subject="$customer" :phone="$customer->phone" /></dd></div>
        <div><dt class="text-muted">GST number</dt><dd>{{ $customer->gst_number ?? '—' }}</dd></div>
        <div><dt class="text-muted">City</dt><dd>{{ $customer->city ?? '—' }}</dd></div>
        <div><dt class="text-muted">Address</dt><dd class="whitespace-pre-line">{{ $customer->address ?? '—' }}</dd></div>
        <div><dt class="text-muted">Tags</dt><dd>{{ implode(', ', $customer->tags ?? []) ?: '—' }}</dd></div>
        <div><dt class="text-muted">Owner</dt><dd>{{ $customer->owner?->name ?? 'Unassigned' }}</dd></div>
        <div><dt class="text-muted">Lifetime value</dt><dd class="font-semibold tabular-nums">{{ number_format((float) $customer->lifetime_value, 2) }}</dd></div>
    </dl>

    <div class="mt-6 flex flex-wrap items-center gap-4">
        <a href="{{ route('customers.edit', $customer) }}" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">Edit</a>
        @if ($customer->lead)
            @can('view', $customer->lead)
                <a href="{{ route('leads.show', $customer->lead) }}" class="text-sm text-primary hover:underline">View the original lead</a>
            @endcan
        @endif
        @can('delete', $customer)
            <form method="POST" action="{{ route('customers.destroy', $customer) }}" class="ml-auto" data-confirm="Delete this customer?">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-sm text-danger-strong hover:underline">Delete</button>
            </form>
        @endcan
    </div>
</div>

@if ($followUps->isNotEmpty())
    <div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
        <h3 class="text-lg font-semibold">Open follow-ups</h3>
        <ul class="mt-3 divide-y divide-border text-sm">
            @foreach ($followUps as $followUp)
                <li class="flex justify-between gap-4 py-2">
                    <span>{{ $followUp->title }}</span>
                    <span class="{{ $followUp->isOverdue() ? 'text-danger-strong' : 'text-muted' }}">{{ $followUp->due_at->format('d M Y, H:i') }}</span>
                </li>
            @endforeach
        </ul>
    </div>
@endif

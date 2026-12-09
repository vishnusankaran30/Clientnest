<div class="overflow-x-auto rounded-xl bg-card shadow-sm ring-1 ring-border">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-border text-muted">
            <tr><th class="px-4 py-3 font-medium">Title</th><th class="px-4 py-3 text-right font-medium">Amount</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3 font-medium">Expected close</th><th class="px-4 py-3 font-medium">Renewal</th><th class="px-4 py-3"></th></tr>
        </thead>
        <tbody class="divide-y divide-border">
            @forelse ($deals as $record)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $record->title }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $record->amount, 2) }}</td>
                    <td class="px-4 py-3">{{ $record->status->label() }}</td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $record->expected_close_date?->format('d M Y') ?? '—' }}</td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $record->renewal_date?->format('d M Y') ?? '—' }}</td>
                    <td class="px-4 py-3">@include('customers.tabs._actions', ['name' => 'deals'])</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-6 text-center text-muted">No deals yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<form method="POST" action="{{ $editing ? route('customers.deals.update', [$customer, $editing]) : route('customers.deals.store', $customer) }}"
      class="space-y-4 rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
    @csrf
    @if ($editing) @method('PUT') @endif
    <h3 class="text-lg font-semibold">{{ $editing ? 'Edit deal' : 'Add a deal' }}</h3>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-form.input name="title" label="Title" :value="$editing?->title" maxlength="255" required />
        <x-form.input name="amount" label="Amount" type="number" min="0" step="0.01" :value="$editing?->amount" required />
        <x-form.select name="status" label="Status" :selected="$editing?->status->value ?? 'open'"
                       :options="collect(\App\Enums\DealStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])" />
        <x-form.input name="expected_close_date" label="Expected close date" type="date" :value="$editing?->expected_close_date?->format('Y-m-d')" />
        <x-form.input name="renewal_date" label="Renewal date" type="date" :value="$editing?->renewal_date?->format('Y-m-d')" hint="The owner is emailed 7 days before" />
    </div>
    @include('customers.tabs._submit')
</form>

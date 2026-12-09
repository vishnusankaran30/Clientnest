<div class="overflow-x-auto rounded-xl bg-card shadow-sm ring-1 ring-border">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-border text-muted">
            <tr><th class="px-4 py-3 font-medium">Deal</th><th class="px-4 py-3 text-right font-medium">Amount</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3 font-medium">Due</th><th class="px-4 py-3 font-medium">Paid on</th><th class="px-4 py-3 font-medium">Method / reference</th><th class="px-4 py-3"></th></tr>
        </thead>
        <tbody class="divide-y divide-border">
            @forelse ($payments as $record)
                <tr>
                    <td class="px-4 py-3">{{ $record->deal->title }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $record->amount, 2) }}</td>
                    <td class="px-4 py-3">
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ match ($record->status) {
                            \App\Enums\PaymentStatus::Paid => 'bg-success text-black',
                            \App\Enums\PaymentStatus::Pending => 'bg-secondary text-text',
                            \App\Enums\PaymentStatus::Overdue => 'bg-danger text-black',
                        } }}">{{ $record->status->label() }}</span>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $record->due_date?->format('d M Y') ?? '—' }}</td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $record->paid_on?->format('d M Y') ?? '—' }}</td>
                    <td class="px-4 py-3">{{ collect([\App\Enums\PaymentMethod::tryFrom((string) $record->method)?->label(), $record->reference])->filter()->implode(' · ') }}</td>
                    <td class="px-4 py-3">@include('customers.tabs._actions', ['name' => 'payments'])</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-6 text-center text-muted">No payments yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $payments->links() }}

@if ($deals->isEmpty())
    <p class="text-sm text-muted">Add a deal first: every payment belongs to a deal.</p>
@else
    <form method="POST" action="{{ $editing ? route('customers.payments.update', [$customer, $editing]) : route('customers.payments.store', $customer) }}"
          class="space-y-4 rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
        @csrf
        @if ($editing) @method('PUT') @endif
        <h3 class="text-lg font-semibold">{{ $editing ? 'Edit payment' : 'Add a payment' }}</h3>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.select name="deal_id" label="Deal" :selected="$editing?->deal_id" :options="$deals->pluck('title', 'id')" />
            <x-form.input name="amount" label="Amount" type="number" min="0.01" step="0.01" :value="$editing?->amount" required />
            <x-form.select name="paid" label="Paid?" :selected="$editing?->status === \App\Enums\PaymentStatus::Paid ? '1' : '0'"
                           :options="['0' => 'Not paid yet', '1' => 'Paid']" />
            <x-form.input name="due_date" label="Due date" type="date" :value="$editing?->due_date?->format('Y-m-d')" hint="Needed if not paid" />
            <x-form.input name="paid_on" label="Paid on" type="date" :value="$editing?->paid_on?->format('Y-m-d')" hint="Today if left empty" />
            <x-form.select name="method" label="Method" placeholder="—" :selected="$editing?->method"
                           :options="collect(\App\Enums\PaymentMethod::cases())->mapWithKeys(fn ($m) => [$m->value => $m->label()])" />
            <x-form.input name="reference" label="Reference" :value="$editing?->reference" maxlength="100" />
        </div>
        @include('customers.tabs._submit')
    </form>
@endif

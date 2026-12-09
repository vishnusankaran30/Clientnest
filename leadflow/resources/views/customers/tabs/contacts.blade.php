<div class="overflow-x-auto rounded-xl bg-card shadow-sm ring-1 ring-border">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-border text-muted">
            <tr><th class="px-4 py-3 font-medium">Name</th><th class="px-4 py-3 font-medium">Designation</th><th class="px-4 py-3 font-medium">Email</th><th class="px-4 py-3 font-medium">Phone</th><th class="px-4 py-3"></th></tr>
        </thead>
        <tbody class="divide-y divide-border">
            @forelse ($contacts as $record)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $record->name }} @if ($record->is_primary)<span class="text-xs text-success-strong">Primary</span>@endif</td>
                    <td class="px-4 py-3">{{ $record->designation }}</td>
                    <td class="px-4 py-3">{{ $record->email }}</td>
                    <td class="px-4 py-3">{{ $record->phone }}<x-phone-actions :subject="$customer" :phone="$record->phone" /></td>
                    <td class="px-4 py-3">@include('customers.tabs._actions', ['name' => 'contacts'])</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-muted">No contacts yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<form method="POST" action="{{ $editing ? route('customers.contacts.update', [$customer, $editing]) : route('customers.contacts.store', $customer) }}"
      class="space-y-4 rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
    @csrf
    @if ($editing) @method('PUT') @endif
    <h3 class="text-lg font-semibold">{{ $editing ? 'Edit contact' : 'Add a contact' }}</h3>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-form.input name="name" label="Name" :value="$editing?->name" maxlength="255" required />
        <x-form.input name="designation" label="Designation" :value="$editing?->designation" maxlength="100" />
        <x-form.input name="email" label="Email" type="email" :value="$editing?->email" />
        <x-form.input name="phone" label="Phone" type="tel" :value="$editing?->phone" />
    </div>
    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_primary" value="1" @checked(old('is_primary', $editing?->is_primary)) class="rounded border-border text-primary">
        Primary contact
    </label>
    @include('customers.tabs._submit')
</form>

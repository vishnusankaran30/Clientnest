<x-layouts.app title="Edit customer">
    <form method="POST" action="{{ route('customers.update', $customer) }}" class="max-w-2xl space-y-4 rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
        @csrf
        @method('PUT')
        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.input name="name" label="Name" :value="$customer->name" maxlength="255" required />
            <x-form.input name="company_name" label="Company name" :value="$customer->company_name" maxlength="255" />
            <x-form.input name="email" label="Email" type="email" :value="$customer->email" />
            <x-form.input name="phone" label="Phone" type="tel" :value="$customer->phone" />
            <x-form.input name="gst_number" label="GST number" :value="$customer->gst_number" maxlength="15" />
            <x-form.input name="city" label="City" :value="$customer->city" maxlength="100" />
            <x-form.input name="tags" label="Tags" hint="Separate with commas"
                          :value="is_array(old('tags')) ? '' : implode(', ', $customer->tags ?? [])" />
            <x-form.select name="status" label="Status" :selected="$customer->status->value"
                           :options="collect(\App\Enums\CustomerStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])" />
            @if (auth()->user()->isAdmin())
                <x-form.select name="owner_id" label="Owner" :selected="$customer->owner_id" :options="$owners->pluck('name', 'id')" />
            @endif
        </div>
        <div>
            <label for="address" class="block text-sm font-medium text-text">Address</label>
            <textarea id="address" name="address" rows="3" maxlength="1000"
                      class="mt-1 block w-full rounded-lg border-0 px-3 py-2 text-sm shadow-sm ring-1 ring-inset ring-border focus:ring-2 focus:ring-primary">{{ old('address', $customer->address) }}</textarea>
        </div>
        @if ($errors->any())
            <p role="alert" class="text-sm text-danger-strong">{{ $errors->first() }}</p>
        @endif
        <div class="flex items-center gap-4">
            <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">Save changes</button>
            <a href="{{ route('customers.show', $customer) }}" class="text-sm text-muted hover:underline">Cancel</a>
        </div>
    </form>
</x-layouts.app>

{{-- "Convert to customer" button and its modal, prefilled from the lead. --}}
<x-modal title="Convert to customer" button="Convert to customer" :open="$errors->convert->any()">
    <form method="POST" action="{{ route('leads.convert', $lead) }}" class="space-y-4">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.input name="name" label="Contact name" bag="convert" :value="$lead->name" maxlength="255" required />
            <x-form.input name="designation" label="Designation" bag="convert" maxlength="100" />
            <x-form.input name="company_name" label="Company name" bag="convert" maxlength="255" />
            <x-form.input name="gst_number" label="GST number" bag="convert" maxlength="15" />
            <x-form.input name="email" label="Email" type="email" bag="convert" :value="$lead->email" />
            <x-form.input name="phone" label="Phone" type="tel" bag="convert" :value="$lead->phone" />
            <x-form.input name="city" label="City" bag="convert" maxlength="100" />
            <x-form.input name="tags" label="Tags" bag="convert" hint="Separate with commas" />
        </div>

        <div>
            <label for="address" class="block text-sm font-medium text-text">Address</label>
            <textarea id="address" name="address" rows="2" maxlength="1000"
                      class="mt-1 block w-full rounded-lg border-0 px-3 py-2 text-sm shadow-sm ring-1 ring-inset focus:ring-2 focus:ring-primary {{ $errors->convert->has('address') ? 'ring-danger' : 'ring-border' }}">{{ old('address') }}</textarea>
            @error('address', 'convert')<p class="mt-1 text-sm text-danger-strong">{{ $message }}</p>@enderror
        </div>

        <x-form.input name="deal_title" label="First deal title" bag="convert" :value="'Deal with '.$lead->name" maxlength="255" required
                      :hint="'Saved as won, amount '.number_format((float) $lead->value, 2)" />

        @if ($errors->convert->has('tags') || $errors->convert->has('tags.*'))
            <p class="text-sm text-danger-strong">{{ $errors->convert->first('tags') ?: $errors->convert->first('tags.*') }}</p>
        @endif

        <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">Create customer</button>
    </form>
</x-modal>

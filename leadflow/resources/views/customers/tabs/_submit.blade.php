<div class="flex items-center gap-4">
    <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">{{ $editing ? 'Save changes' : 'Add' }}</button>
    @if ($editing)
        <a href="{{ route('customers.show', [$customer, 'tab' => $tab]) }}" class="text-sm text-muted hover:underline">Cancel</a>
    @endif
</div>

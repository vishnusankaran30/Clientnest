{{-- $tab, $name (route segment) and $record come from the including view. --}}
<div class="flex justify-end gap-3">
    <a href="{{ route('customers.show', [$customer, 'tab' => $tab, 'edit' => $record->id]) }}" class="text-primary hover:underline">Edit</a>
    <form method="POST" action="{{ route("customers.{$name}.destroy", [$customer, $record]) }}" data-confirm="Delete this entry?">
        @csrf
        @method('DELETE')
        <button type="submit" class="text-danger-strong hover:underline">Delete</button>
    </form>
</div>

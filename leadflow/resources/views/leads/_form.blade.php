{{-- Fields shared by create and edit. --}}
@csrf

<x-form.input name="name" label="Name" :value="$lead->name" maxlength="255" required />
<div class="grid gap-4 sm:grid-cols-2">
    <x-form.input name="email" label="Email" type="email" :value="$lead->email" />
    <x-form.input name="phone" label="Phone" type="tel" :value="$lead->phone" />
    <x-form.select name="status" label="Status" :selected="$lead->status->value"
                   :options="collect(\App\Enums\LeadStatus::selectable())->mapWithKeys(fn ($s) => [$s->value => $s->label()])" />
    <x-form.input name="value" label="Value" type="number" min="0" step="0.01" :value="$lead->value" />
    @if (auth()->user()->isAdmin())
        <x-form.select name="assigned_to" label="Assigned to" placeholder="Unassigned" :selected="$lead->assigned_to"
                       :options="$owners->pluck('name', 'id')" />
    @endif
</div>

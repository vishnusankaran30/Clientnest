<x-layouts.app title="Edit lead">
    <div class="max-w-2xl rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
        <form method="POST" action="{{ route('leads.update', $lead) }}" class="space-y-4" novalidate>
            @method('PUT')
            @include('leads._form')

            <div class="flex items-center gap-4">
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">Save</button>
                <a href="{{ route('leads.show', $lead) }}" class="text-sm text-muted hover:underline">Cancel</a>
            </div>
        </form>
    </div>
</x-layouts.app>

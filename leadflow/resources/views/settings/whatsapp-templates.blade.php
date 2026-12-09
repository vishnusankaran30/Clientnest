<x-layouts.app title="WhatsApp templates">
    <div class="max-w-3xl space-y-6">
        <x-flash />

        <div class="divide-y divide-border rounded-xl bg-card shadow-sm ring-1 ring-border">
            @forelse ($templates as $template)
                <div class="flex items-start justify-between gap-4 p-4 text-sm">
                    <div class="min-w-0">
                        <p class="font-medium">{{ $template->name }}</p>
                        <p class="mt-1 whitespace-pre-line break-words text-muted">{{ $template->body }}</p>
                    </div>
                    <div class="flex gap-3">
                        <a href="{{ route('whatsapp-templates.index', ['edit' => $template->id]) }}" class="text-primary hover:underline">Edit</a>
                        <form method="POST" action="{{ route('whatsapp-templates.destroy', $template) }}" data-confirm="Delete this template?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-danger-strong hover:underline">Delete</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="p-4 text-sm text-muted">No templates yet.</p>
            @endforelse
        </div>

        <form method="POST" action="{{ $editing ? route('whatsapp-templates.update', $editing) : route('whatsapp-templates.store') }}"
              class="space-y-4 rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
            @csrf
            @if ($editing) @method('PUT') @endif
            <h2 class="text-lg font-semibold">{{ $editing ? 'Edit template' : 'Add a template' }}</h2>
            <x-form.input name="name" label="Name" :value="$editing?->name" maxlength="100" required />
            <div>
                <label for="body" class="block text-sm font-medium">Message</label>
                <textarea id="body" name="body" rows="5" maxlength="1000" required
                          class="mt-1 block w-full rounded-lg border-0 px-3 py-2 text-sm shadow-sm ring-1 ring-inset focus:ring-2 focus:ring-primary {{ $errors->has('body') ? 'ring-danger' : 'ring-border' }}">{{ old('body', $editing?->body) }}</textarea>
                @error('body')<p class="mt-1 text-sm text-danger-strong">{{ $message }}</p>@enderror
                <p class="mt-1 text-xs text-muted">
                    Placeholders:
                    @foreach ($placeholders as $placeholder => $meaning)
                        <code>{{ $placeholder }}</code> {{ $meaning }}{{ $loop->last ? '.' : ', ' }}
                    @endforeach
                </p>
            </div>
            <div class="flex items-center gap-4">
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">{{ $editing ? 'Save changes' : 'Add' }}</button>
                @if ($editing)<a href="{{ route('whatsapp-templates.index') }}" class="text-sm text-muted hover:underline">Cancel</a>@endif
            </div>
        </form>
    </div>
</x-layouts.app>

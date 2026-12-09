<x-layouts.app title="Import leads">
    <div class="max-w-3xl space-y-6">
        <x-flash />

        <div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
            <h3 class="text-lg font-semibold">Upload a CSV file</h3>
            <p class="mt-1 text-sm text-muted">
                Columns: name, email, phone, status, value. Up to {{ \App\Services\Intake\CsvLeadParser::MAX_ROWS }} rows and 1 MB.
                <a href="{{ route('leads.import.sample') }}" class="text-primary hover:underline">Download a sample</a>
            </p>

            <form method="POST" action="{{ route('leads.import.store') }}" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-center gap-3">
                @csrf
                <input type="file" name="file" accept=".csv" required aria-label="CSV file" class="text-sm">
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">Preview</button>
            </form>
            @error('file')<p class="mt-2 text-sm text-danger-strong">{{ $message }}</p>@enderror
        </div>

        @if ($imports->isNotEmpty())
            <div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
                <h3 class="text-lg font-semibold">Recent imports</h3>
                <ul class="mt-2 divide-y divide-border text-sm">
                    @foreach ($imports as $import)
                        <li class="flex justify-between gap-4 py-2">
                            <a href="{{ route('leads.import.show', $import) }}" class="text-primary hover:underline">{{ $import->original_name }}</a>
                            <span class="text-muted">{{ ucfirst($import->status) }} · {{ $import->created_at->format('d M, H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</x-layouts.app>

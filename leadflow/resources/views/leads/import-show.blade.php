<x-layouts.app title="Import preview">
    <div class="max-w-4xl space-y-6">
        <x-flash />

        <div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
            <h3 class="text-lg font-semibold">{{ $import->original_name }}</h3>

            @if ($import->status === \App\Models\LeadImport::PREVIEW)
                <p class="mt-1 text-sm text-muted">
                    <strong class="text-success-strong">{{ count($result['valid']) }}</strong> rows ready,
                    <strong class="text-danger-strong">{{ count($result['errors']) }}</strong> will be skipped.
                </p>
                @if ($result['valid'])
                    <form method="POST" action="{{ route('leads.import.confirm', $import) }}" class="mt-4">
                        @csrf
                        <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">
                            Import {{ count($result['valid']) }} rows
                        </button>
                    </form>
                @endif
            @elseif ($import->status === \App\Models\LeadImport::QUEUED)
                <p class="mt-2 text-sm text-muted">Waiting for the queue worker. Refresh this page in a moment.</p>
            @elseif ($import->status === \App\Models\LeadImport::COMPLETED)
                <p class="mt-2 text-sm text-success-strong">Done: {{ $import->imported_count }} imported, {{ $import->skipped_count }} skipped.</p>
            @else
                <p class="mt-2 text-sm text-danger-strong">The import failed and no leads were added. Upload the file again.</p>
            @endif

            <a href="{{ route('leads.import.create') }}" class="mt-4 inline-block text-sm text-muted hover:underline">Back to imports</a>
        </div>

        @if ($result && $result['errors'])
            <div class="rounded-xl bg-danger-light p-6 text-sm ring-1 ring-danger/40">
                <h3 class="font-semibold text-danger-strong">Rows that will be skipped</h3>
                <ul class="mt-2 space-y-1 text-danger-strong">
                    @foreach (array_slice($result['errors'], 0, $previewErrors) as $error)
                        <li>Line {{ $error['line'] }}: {{ $error['message'] }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($result && $result['valid'])
            <div class="overflow-x-auto rounded-xl bg-card shadow-sm ring-1 ring-border">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-border text-muted">
                        <tr>@foreach (['Name', 'Email', 'Phone', 'Status', 'Value'] as $heading)<th class="px-4 py-3 font-medium">{{ $heading }}</th>@endforeach</tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach (array_slice($result['valid'], 0, $previewRows) as $row)
                            <tr>@foreach (['name', 'email', 'phone', 'status', 'value'] as $column)<td class="px-4 py-2">{{ $row[$column] }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.app>

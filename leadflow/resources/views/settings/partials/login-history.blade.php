<div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
    <h3 class="text-lg font-semibold">Login history</h3>

    <div class="mt-4 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-border text-muted">
                <tr>
                    <th class="py-2 pr-4 font-medium">When ({{ config('app.timezone') }})</th>
                    <th class="py-2 pr-4 font-medium">Device</th>
                    <th class="py-2 pr-4 font-medium">IP address</th>
                    <th class="py-2 font-medium">Result</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($loginHistory as $entry)
                    <tr>
                        <td class="whitespace-nowrap py-2 pr-4">{{ $entry->created_at->format('d M Y, H:i') }}</td>
                        <td class="py-2 pr-4">{{ \App\Support\DeviceName::from($entry->user_agent) }}</td>
                        <td class="py-2 pr-4">{{ $entry->ip_address }}</td>
                        <td class="py-2 {{ $entry->successful ? 'text-success-strong' : 'text-danger-strong' }}">
                            {{ $entry->successful ? 'Success' : 'Failed' }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-3 text-muted">No sign-ins recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $loginHistory->links() }}</div>
</div>

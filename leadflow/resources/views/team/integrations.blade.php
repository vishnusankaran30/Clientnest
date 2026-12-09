<x-layouts.app title="Integrations">
    <div class="max-w-3xl space-y-6">
        <x-flash />

        <div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
            <h3 class="text-lg font-semibold">Website quote form</h3>
            <p class="mt-1 text-sm text-muted">Leads sent from this demo page arrive unassigned.</p>
            <a href="{{ route('quote.create', $company->public_key) }}" target="_blank" rel="noopener"
               class="mt-3 block break-all text-sm text-primary hover:underline">{{ route('quote.create', $company->public_key) }}</a>
        </div>

        <div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
            <h3 class="text-lg font-semibold">Webhook</h3>
            <dl class="mt-3 space-y-2 text-sm">
                <div><dt class="text-muted">URL (POST, JSON)</dt><dd class="break-all font-mono">{{ route('webhooks.leads') }}</dd></div>
                <div><dt class="text-muted">X-Company-Key</dt><dd class="font-mono">{{ $company->public_key }}</dd></div>
                <div><dt class="text-muted">Idempotency-Key</dt><dd>A unique value per lead, 8 to 100 characters. Reuse it when retrying.</dd></div>
                <div><dt class="text-muted">X-Signature</dt><dd class="font-mono">hex HMAC-SHA256 of "&lt;Idempotency-Key&gt;.&lt;raw body&gt;" using your secret</dd></div>
            </dl>

            @if ($newSecret)
                <div class="mt-4 rounded-lg bg-secondary-light p-4 text-sm ring-1 ring-secondary">
                    <p class="font-semibold text-text">Copy this secret now. It will not be shown again.</p>
                    <code class="mt-2 block break-all font-mono">{{ $newSecret }}</code>
                </div>
            @endif

            <form method="POST" action="{{ route('integrations.secret') }}" class="mt-4"
                  @if ($company->webhook_secret) data-confirm="The old secret will stop working. Continue?" @endif>
                @csrf
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">
                    {{ $company->webhook_secret ? 'Replace secret' : 'Generate secret' }}
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>

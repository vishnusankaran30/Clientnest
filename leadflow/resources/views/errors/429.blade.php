<x-layouts.guest title="Too many attempts">
    @php
        $retryAfter = (int) ($exception->getHeaders()['Retry-After'] ?? 60);
    @endphp
    <h2 class="text-xl font-semibold">Too many attempts</h2>
    <p class="mt-2 text-sm text-muted">
        Please wait {{ $retryAfter }} {{ \Illuminate\Support\Str::plural('second', $retryAfter) }} and try again.
    </p>
    <a href="{{ url('/') }}" data-back class="mt-6 inline-block text-sm font-medium text-primary hover:underline">Go back</a>
</x-layouts.guest>

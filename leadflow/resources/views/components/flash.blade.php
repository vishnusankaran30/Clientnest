{{-- Shows the one-time "status" message (set with ->with('status', ...)) and generic form errors. --}}
@if (session('status'))
    <div role="status" class="mb-4 rounded-lg bg-success-light px-4 py-3 text-sm text-success-strong ring-1 ring-success/40">
        {{ session('status') }}
    </div>
@endif

@error('form')
    <div role="alert" class="mb-4 rounded-lg bg-danger-light px-4 py-3 text-sm text-danger-strong ring-1 ring-danger/40">
        {{ $message }}
    </div>
@enderror

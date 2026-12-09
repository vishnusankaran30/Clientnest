<div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
    <h3 class="text-lg font-semibold">Active sessions</h3>
    <p class="mt-1 text-sm text-muted">Browsers currently signed in to your account.</p>

    <ul class="mt-4 divide-y divide-border">
        @forelse ($sessions as $session)
            <li class="flex items-center justify-between gap-4 py-3 text-sm">
                <div>
                    <p class="font-medium">{{ \App\Support\DeviceName::from($session->user_agent) }}</p>
                    <p class="text-muted">{{ $session->ip_address }} · active {{ $session->lastActiveAt()->diffForHumans() }}</p>
                </div>
                @if ($session->id === $currentSessionId)
                    <span class="shrink-0 rounded-full bg-success-light px-3 py-1 text-xs font-medium text-success-strong">This device</span>
                @endif
            </li>
        @empty
            <li class="py-3 text-sm text-muted">No sessions to show.</li>
        @endforelse
    </ul>

    <form method="POST" action="{{ route('security.sessions.destroy-others') }}" class="mt-4 flex flex-wrap items-start gap-2">
        @csrf
        @method('DELETE')
        <div class="w-56">
            <x-password-input name="current_password" id="sessions_current_password" label="Current password" bag="logoutDevices"
                              placeholder="Current password" hide-label required />
        </div>
        <button type="submit" class="rounded-lg bg-danger-strong px-4 py-2 text-sm font-semibold text-white hover:bg-danger-hover">
            Log out other devices
        </button>
    </form>
</div>

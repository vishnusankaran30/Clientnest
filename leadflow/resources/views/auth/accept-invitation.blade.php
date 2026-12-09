<x-layouts.guest title="Accept invitation">
    @if (! $invitation)
        <h2 class="text-xl font-semibold">Invitation not valid</h2>
        <p class="mt-2 text-sm text-muted">{{ \App\Services\Team\InvitationService::INVALID_LINK }}</p>
        <a href="{{ route('login') }}" class="mt-6 inline-block text-sm font-medium text-primary hover:underline">Go to sign in</a>
    @elseif ($signedIn)
        <h2 class="text-xl font-semibold">You are already signed in</h2>
        <p class="mt-2 text-sm text-muted">Log out, then open the invitation link from your email again.</p>
        <form method="POST" action="{{ route('logout') }}" class="mt-6">
            @csrf
            <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">Log out</button>
        </form>
    @else
        <h2 class="text-xl font-semibold">Join {{ $invitation->company->name }}</h2>
        <p class="mt-1 mb-6 text-sm text-muted">Creating an account for <strong>{{ $invitation->email }}</strong>.</p>

        <x-flash />

        <form method="POST" action="{{ route('invitations.accept', $token) }}" class="space-y-4" novalidate>
            @csrf

            <x-form.input name="name" label="Your name" autocomplete="name" required autofocus />
            <x-password-input name="password" label="Password" autocomplete="new-password" required
                          hint="At least 8 characters with upper and lower case letters, a number and a symbol." />
            <x-password-input name="password_confirmation" label="Confirm password" autocomplete="new-password" required />

            <button type="submit" class="w-full rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-hover">
                Create account
            </button>
        </form>
    @endif
</x-layouts.guest>

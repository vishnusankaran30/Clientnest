<x-layouts.guest title="Reset password">
    <h2 class="text-xl font-semibold">Choose a new password</h2>
    <p class="mt-1 mb-6 text-sm text-muted">You will be signed out on all devices.</p>

    <x-flash />

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-form.input name="email" label="Email" type="email" :value="$email" autocomplete="username" required />
        <x-password-input name="password" label="New password" autocomplete="new-password" strength required
                      hint="At least 8 characters with upper and lower case letters, a number and a symbol." />
        <x-password-input name="password_confirmation" label="Confirm new password" autocomplete="new-password" required />

        <button type="submit"
                class="w-full rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-hover focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
            Reset password
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-muted">
        <a href="{{ route('password.request') }}" class="hover:underline">Request a new link</a>
    </p>
</x-layouts.guest>

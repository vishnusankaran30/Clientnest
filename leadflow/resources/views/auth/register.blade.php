<x-layouts.guest title="Create account">
    <h2 class="text-xl font-semibold">Create your account</h2>
    <p class="mt-1 mb-6 text-sm text-muted">Start managing your leads in minutes.</p>

    <x-flash />

    {{-- novalidate: let the server show our own validation messages while testing. --}}
    <form method="POST" action="{{ route('register') }}" class="space-y-4" novalidate>
        @csrf
        <x-honeypot />

        <x-form.input name="name" label="Your name" autocomplete="name" required autofocus />
        <x-form.input name="company_name" label="Company name" autocomplete="organization" required />
        <x-form.input name="email" label="Email" type="email" autocomplete="email" required />
        <x-password-input name="password" label="Password" autocomplete="new-password" strength required
                      hint="At least 8 characters with upper and lower case letters, a number and a symbol." />
        <x-password-input name="password_confirmation" label="Confirm password" autocomplete="new-password" required />

        <button type="submit"
                class="w-full rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-hover focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
            Create account
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-muted">
        Already have an account?
        <a href="{{ route('login') }}" class="font-medium text-primary hover:underline">Sign in</a>
    </p>
</x-layouts.guest>

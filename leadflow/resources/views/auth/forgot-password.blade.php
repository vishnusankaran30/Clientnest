<x-layouts.guest title="Forgot password">
    <h2 class="text-xl font-semibold">Forgot your password?</h2>
    <p class="mt-1 mb-6 text-sm text-muted">Enter your email and we will send you a reset link.</p>

    <x-flash />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4" novalidate>
        @csrf
        <x-honeypot />

        <x-form.input name="email" label="Email" type="email" autocomplete="username" required autofocus />

        <button type="submit"
                class="w-full rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-hover focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
            Send reset link
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-muted">
        <a href="{{ route('login') }}" class="hover:underline">Back to sign in</a>
    </p>
</x-layouts.guest>

<x-layouts.guest title="Sign in">
    @php($retryAfter = (int) session('retry_after', 0))

    <h2 class="text-xl font-semibold">Sign in</h2>
    <p class="mt-1 mb-6 text-sm text-muted">Welcome back to {{ config('app.name') }}.</p>

    <x-flash />

    @if (config('demo.enabled'))
        {{-- Public demo: show the shared login so visitors can look around. --}}
        <div class="mb-4 rounded-lg bg-secondary-light px-4 py-3 text-sm text-text ring-1 ring-secondary">
            <p class="font-semibold">Try the demo</p>
            <p class="mt-1">Email: <span class="font-mono select-all">{{ config('demo.email') }}</span></p>
            <p>Password: <span class="font-mono select-all">{{ config('demo.password') }}</span></p>
        </div>
    @endif

    {{-- Alpine "countdown" (resources/js/components.js) disables the button while we are rate limited. --}}
    <form method="POST" action="{{ route('login') }}" class="space-y-4" novalidate
          x-data="countdown" data-retry-after="{{ $retryAfter }}">
        @csrf

        <x-form.input name="email" label="Email" type="email" autocomplete="username" required autofocus />
        <x-password-input name="password" label="Password" autocomplete="current-password" required />

        <div class="flex items-center justify-between">
            <label class="flex items-center gap-2 text-sm text-muted">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                       class="h-4 w-4 rounded border-border text-primary focus:ring-primary">
                Remember me
            </label>
            <a href="{{ route('password.request') }}" class="text-sm font-medium text-primary hover:underline">Forgot password?</a>
        </div>

        <p x-cloak x-show="waiting" class="rounded-lg bg-secondary-light px-3 py-2 text-sm text-text ring-1 ring-secondary">
            You can try again in <strong x-text="clock"></strong>.
        </p>

        <button type="submit" x-bind:disabled="waiting"
                class="w-full rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-hover focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
            Sign in
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-muted">
        New here?
        <a href="{{ route('register') }}" class="font-medium text-primary hover:underline">Create an account</a>
    </p>
</x-layouts.guest>

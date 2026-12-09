<x-layouts.guest title="Verify your email">
    <h2 class="text-xl font-semibold">Check your inbox</h2>
    <p class="mt-2 text-sm text-muted">
        We sent a verification link to <strong>{{ auth()->user()->email }}</strong>.
        Click it to activate your account. The link expires in 60 minutes.
    </p>

    <p class="mt-2 text-sm">
        <a href="{{ route('profile.edit') }}" class="font-medium text-primary hover:underline">Wrong email address? Change it</a>
    </p>

    <div class="mt-4">
        <x-flash />
    </div>

    <div class="mt-4 flex items-center justify-between gap-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit"
                    class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">
                Resend verification email
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-sm text-muted hover:underline">Log out</button>
        </form>
    </div>
</x-layouts.guest>

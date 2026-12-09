<x-layouts.guest title="Two-factor authentication">
    <h2 class="text-xl font-semibold">Two-factor authentication</h2>

    {{-- "recovery" toggles between the app-code form and the recovery-code form. --}}
    <div x-data="twoFactorForm" data-recovery="{{ $errors->has('recovery_code') ? '1' : '0' }}">
        <p class="mt-1 mb-6 text-sm text-muted">
            <span x-show="usingCode">Enter the 6-digit code from your authenticator app.</span>
            <span x-cloak x-show="recovery">Enter one of your saved recovery codes. Each code works once.</span>
        </p>

        <x-flash />

        <form method="POST" action="{{ route('two-factor.challenge') }}" class="space-y-4" novalidate>
            @csrf

            <div x-show="usingCode">
                <label for="code" class="block text-sm font-medium text-text">Authentication code</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                       maxlength="10" x-bind:disabled="recovery" autofocus
                       class="mt-1 block w-full rounded-lg border-0 px-3 py-2 text-sm tracking-widest shadow-sm ring-1 ring-inset focus:ring-2 focus:ring-primary {{ $errors->has('code') ? 'ring-danger' : 'ring-border' }}">
                @error('code')<p class="mt-1 text-sm text-danger-strong">{{ $message }}</p>@enderror
            </div>

            <div x-cloak x-show="recovery">
                <label for="recovery_code" class="block text-sm font-medium text-text">Recovery code</label>
                <input id="recovery_code" name="recovery_code" type="text" autocomplete="off" maxlength="20"
                       x-bind:disabled="usingCode" placeholder="xxxxx-xxxxx"
                       class="mt-1 block w-full rounded-lg border-0 px-3 py-2 text-sm shadow-sm ring-1 ring-inset focus:ring-2 focus:ring-primary {{ $errors->has('recovery_code') ? 'ring-danger' : 'ring-border' }}">
                @error('recovery_code')<p class="mt-1 text-sm text-danger-strong">{{ $message }}</p>@enderror
            </div>

            <button type="submit"
                    class="w-full rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-hover">
                Verify
            </button>
        </form>

        <button type="button" x-on:click="toggle" class="mt-4 text-sm font-medium text-primary hover:underline">
            <span x-show="usingCode">Use a recovery code instead</span>
            <span x-cloak x-show="recovery">Use an authenticator code instead</span>
        </button>
    </div>

    <p class="mt-6 text-center text-sm text-muted">
        <a href="{{ route('login') }}" class="hover:underline">Back to sign in</a>
    </p>
</x-layouts.guest>

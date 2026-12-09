<x-layouts.app title="Security">
    <div class="max-w-2xl space-y-6">
        <x-flash />

        {{-- Recovery codes: shown ONCE, right after 2FA is confirmed. --}}
        @if ($recoveryCodes)
            <div class="rounded-xl bg-secondary-light p-6 ring-1 ring-secondary">
                <h3 class="font-semibold text-text">Save your recovery codes</h3>
                <p class="mt-1 text-sm text-text">
                    If you lose your phone, each of these codes lets you sign in once. Store them somewhere safe.
                    <strong>They will not be shown again.</strong>
                </p>
                <ul class="mt-4 grid grid-cols-2 gap-2 font-mono text-sm">
                    @foreach ($recoveryCodes as $code)
                        <li class="rounded bg-card px-3 py-1.5 ring-1 ring-secondary">{{ $code }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
            <h3 class="text-lg font-semibold">Change password</h3>
            <p class="mt-1 text-sm text-muted">Changing it signs you out on all other devices.</p>

            <form method="POST" action="{{ route('security.password.update') }}" class="mt-4 max-w-sm space-y-4" novalidate>
                @csrf
                @method('PUT')

                <x-password-input name="current_password" label="Current password" bag="updatePassword"
                              autocomplete="current-password" required />
                <x-password-input name="password" label="New password" bag="updatePassword"
                              autocomplete="new-password" required
                              hint="At least 8 characters with upper and lower case letters, a number and a symbol." />
                <x-password-input name="password_confirmation" label="Confirm new password" bag="updatePassword"
                              autocomplete="new-password" required />

                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">
                    Change password
                </button>
            </form>
        </div>

        <div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-semibold">Two-factor authentication</h3>
                    <p class="mt-1 text-sm text-muted">
                        Add a second step at sign-in using an authenticator app such as Google Authenticator.
                    </p>
                </div>
                <span class="shrink-0 rounded-full px-3 py-1 text-xs font-medium {{ $user->hasTwoFactorEnabled() ? 'bg-success-light text-success-strong' : 'bg-page text-text' }}">
                    {{ $user->hasTwoFactorEnabled() ? 'Enabled' : 'Disabled' }}
                </span>
            </div>

            {{-- State 1: not enabled --}}
            @if (! $user->hasTwoFactorEnabled() && ! $setupPending)
                <form method="POST" action="{{ route('security.two-factor.enable') }}" class="mt-6">
                    @csrf
                    <div class="w-56 mb-2">
                        <x-password-input name="current_password" id="two_factor_password_1" label="Current password" bag="enableTwoFactor"
                                          placeholder="Current password" hide-label required />
                    </div>
                    <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">
                        Enable two-factor authentication
                    </button>
                </form>
            @endif

            {{-- State 2: setup in progress --}}
            @if ($setupPending)
                <ol class="mt-6 list-decimal space-y-4 pl-5 text-sm text-text">
                    <li>
                        Scan this QR code with your authenticator app.
                        <div class="mt-3 inline-block rounded-lg bg-card p-2 ring-1 ring-border">{!! $qrSvg !!}</div>
                        <p class="mt-2 text-xs text-muted">
                            Can't scan? Enter this key manually:
                            <code class="rounded bg-page px-1.5 py-0.5 font-mono text-text">{{ $secret }}</code>
                        </p>
                    </li>
                    <li>
                        Enter the 6-digit code the app shows to finish.
                        <form method="POST" action="{{ route('security.two-factor.confirm') }}" class="mt-2 flex items-start gap-2">
                            @csrf
                            <div>
                                <input name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="10"
                                       placeholder="123456"
                                       class="w-40 rounded-lg border-0 px-3 py-2 text-sm tracking-widest shadow-sm ring-1 ring-inset focus:ring-2 focus:ring-primary {{ $errors->has('code') ? 'ring-danger' : 'ring-border' }}">
                                @error('code')<p class="mt-1 text-sm text-danger-strong">{{ $message }}</p>@enderror
                            </div>
                            <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">
                                Confirm
                            </button>
                        </form>
                    </li>
                </ol>
                <form method="POST" action="{{ route('security.two-factor.enable') }}" class="mt-4">
                    @csrf
                    <div class="w-56 mb-2">
                        <x-password-input name="current_password" id="two_factor_password_2" label="Current password" bag="enableTwoFactor"
                                          placeholder="Current password" hide-label required />
                    </div>
                    <button type="submit" class="text-xs text-muted hover:underline">Start over with a new QR code</button>
                </form>
            @endif

            {{-- State 3: enabled --}}
            @if ($user->hasTwoFactorEnabled())
                <p class="mt-4 text-sm text-muted">
                    Recovery codes remaining: <strong>{{ $recoveryCodesRemaining }}</strong>
                </p>

                <form method="POST" action="{{ route('security.two-factor.disable') }}" class="mt-6 flex items-start gap-2">
                    @csrf
                    @method('DELETE')
                    <div>
                        <div class="w-56">
                            <x-password-input name="current_password" id="two_factor_password_3" label="Current password"
                                              placeholder="Current password" hide-label required />
                        </div>
                    </div>
                    <button type="submit" class="rounded-lg bg-danger-strong px-4 py-2 text-sm font-semibold text-white hover:bg-danger-hover">
                        Disable
                    </button>
                </form>
            @endif
        </div>

        @include('settings.partials.sessions')
        @include('settings.partials.login-history')
    </div>
</x-layouts.app>

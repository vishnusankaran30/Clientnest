<?php

namespace App\Services\Auth;

use App\Enums\LoginOutcome;
use App\Models\User;
use App\Notifications\NewDeviceLoginNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginService
{
    /** One message for every failure reason, so attackers learn nothing. */
    public const INVALID_CREDENTIALS = 'Invalid credentials.';

    private const SESSION_KEY = 'two_factor.pending';

    private const PENDING_MINUTES = 10;

    public function __construct(
        private readonly LoginAttemptGuard $guard,
        private readonly TwoFactorService $twoFactor,
    ) {
    }

    /**
     * Step 1: email + password.
     *
     * @throws ValidationException
     */
    public function attempt(string $email, string $password, bool $remember, Request $request): LoginOutcome
    {
        $user = $this->checkCredentials($email, $password, $request);

        if ($user->hasTwoFactorEnabled()) {
            // Not logged in yet: remember who passed step 1 and ask for the 2FA code.
            $request->session()->put(self::SESSION_KEY, [
                'user_id' => $user->id,
                'remember' => $remember,
                'password_fingerprint' => $this->passwordFingerprint($user),
                'expires_at' => now()->addMinutes(self::PENDING_MINUTES)->timestamp,
            ]);

            return LoginOutcome::TwoFactorRequired;
        }

        $this->guard->clear($user->email, (string) $request->ip());
        $this->completeLogin($user, $remember, $request);

        return LoginOutcome::Authenticated;
    }

    /**
     * API login: password and (if enabled) 2FA in one request. No session is
     * created; the caller issues a token.
     *
     * @throws ValidationException
     */
    public function authenticateForToken(
        string $email,
        string $password,
        ?string $code,
        ?string $recoveryCode,
        Request $request,
    ): User {
        $user = $this->checkCredentials($email, $password, $request);

        // Said only to someone who already proved they know the password.
        if (! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages(['email' => 'Verify your email address before using the API.']);
        }

        if ($user->hasTwoFactorEnabled()) {
            if (blank($code) && blank($recoveryCode)) {
                throw ValidationException::withMessages(['code' => 'A two-factor code is required.']);
            }

            $this->checkSecondFactor($user, $code, $recoveryCode, $request);
        }

        $this->guard->clear($user->email, (string) $request->ip());
        $this->recordSuccess($user, $request, $this->isNewDevice($user, $request));

        return $user;
    }

    /** The user who passed step 1 and still owes a 2FA code, if the pending state is valid. */
    public function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get(self::SESSION_KEY);

        if (! is_array($pending) || ($pending['expires_at'] ?? 0) < time()) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        $user = User::find($pending['user_id']);

        // Deactivation, or a password reset or change since step 1, cancels the pending login.
        if ($user === null || ! $user->isActive() || ($pending['password_fingerprint'] ?? '') !== $this->passwordFingerprint($user)) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return $user;
    }

    /**
     * Step 2: 2FA code or recovery code.
     *
     * @throws ValidationException
     */
    public function completeChallenge(Request $request, User $user, ?string $code, ?string $recoveryCode): void
    {
        $ip = (string) $request->ip();

        $this->checkSecondFactor($user, $code, $recoveryCode, $request);

        $remember = (bool) ($request->session()->get(self::SESSION_KEY.'.remember') ?? false);
        $request->session()->forget(self::SESSION_KEY);

        $this->guard->clear($user->email, $ip);
        $this->completeLogin($user, $remember, $request);
    }

    /** Actually log the user in. Shared by the plain and the 2FA paths. */
    private function completeLogin(User $user, bool $remember, Request $request): void
    {
        $isNewDevice = $this->isNewDevice($user, $request);

        Auth::login($user, $remember);
        $request->session()->regenerate(); // new session ID: prevents session fixation

        $this->recordSuccess($user, $request, $isNewDevice);
    }

    /**
     * Email + password with rate limiting and lockout.
     *
     * @throws ValidationException
     */
    private function checkCredentials(string $email, string $password, Request $request): User
    {
        $email = Str::lower(trim($email));
        $ip = (string) $request->ip();

        $this->guard->ensureNotBlocked($email, $ip);

        $user = User::where('email', $email)->first();

        // Always run one bcrypt comparison, even for unknown emails, so the
        // response time doesn't reveal whether the account exists.
        $passwordMatches = Hash::check($password, $user?->password ?? $this->dummyHash());

        if ($user === null || ! $passwordMatches || ! $user->isActive()) {
            $this->guard->recordFailure($email, $ip, $user);

            if ($user !== null) {
                $this->recordHistory($user, $request, successful: false);
            }

            throw ValidationException::withMessages(['email' => self::INVALID_CREDENTIALS]);
        }

        return $user;
    }

    /**
     * @throws ValidationException
     */
    private function checkSecondFactor(User $user, ?string $code, ?string $recoveryCode, Request $request): void
    {
        $ip = (string) $request->ip();

        $this->guard->ensureNotBlocked($user->email, $ip, field: 'code');

        $valid = filled($code)
            ? $this->twoFactor->verifyCode($user, $code)
            : $this->twoFactor->consumeRecoveryCode($user, (string) $recoveryCode);

        if (! $valid) {
            $this->guard->recordFailure($user->email, $ip, $user);
            $this->recordHistory($user, $request, successful: false);

            throw ValidationException::withMessages([
                filled($code) ? 'code' : 'recovery_code' => 'The code is invalid or has expired.',
            ]);
        }
    }

    private function recordSuccess(User $user, Request $request, bool $isNewDevice): void
    {
        $this->recordHistory($user, $request, successful: true);

        if ($isNewDevice) {
            $user->notify(new NewDeviceLoginNotification(
                ip: (string) $request->ip(),
                device: $this->userAgent($request),
                at: now(),
            ));
        }
    }

    /**
     * "New" = the user has logged in before, but never from this IP + browser combination.
     * (A user's very first login is not flagged; there is nothing to compare with.)
     */
    private function isNewDevice(User $user, Request $request): bool
    {
        $successful = $user->loginHistories()->where('successful', true);

        if (! $successful->exists()) {
            return false;
        }

        return ! $successful
            ->where('ip_address', (string) $request->ip())
            ->where('user_agent', $this->userAgent($request))
            ->exists();
    }

    private function recordHistory(User $user, Request $request, bool $successful): void
    {
        $user->loginHistories()->create([
            'ip_address' => (string) $request->ip(),
            'user_agent' => $this->userAgent($request),
            'successful' => $successful,
        ]);
    }

    private function userAgent(Request $request): string
    {
        return Str::limit((string) $request->userAgent(), 255, '');
    }

    private function passwordFingerprint(User $user): string
    {
        return hash('sha256', $user->password);
    }

    private function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make(Str::random(32));
    }
}

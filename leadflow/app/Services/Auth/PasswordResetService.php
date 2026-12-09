<?php

namespace App\Services\Auth;

use App\Models\PasswordResetToken;
use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use App\Notifications\ResetPasswordNotification;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * "Forgot password" tokens.
 *
 * The plain token exists only inside the emailed link. We store its hash, so
 * someone who reads the database still cannot reset anybody's password.
 */
class PasswordResetService
{
    public const INVALID_LINK = 'This password reset link is invalid or has expired. Please request a new one.';

    public function __construct(
        private readonly SessionRevoker $sessions,
        private readonly LoginAttemptGuard $guard,
    ) {
    }

    /**
     * Email a reset link, if the address belongs to an account.
     * Returns nothing on purpose: callers must not behave differently either way.
     */
    public function sendResetLink(string $email): void
    {
        $user = User::where('email', $email)->first();

        if ($user === null || ! $user->isActive()) {
            return;
        }

        $record = PasswordResetToken::find($user->email) ?? new PasswordResetToken();

        // At most one email per address per cooldown, however many IPs ask.
        if ($record->exists && $record->created_at->gt(now()->subSeconds($this->cooldownSeconds()))) {
            return;
        }

        $token = Str::random(64); // cryptographically secure

        // Saving over the old row means only the newest link works.
        $record->email = $user->email;
        $record->token = Hash::make($token);
        $record->created_at = now();
        $record->save();

        $user->notify(new ResetPasswordNotification($token, $this->expiryMinutes()));
    }

    /**
     * Use a token to set a new password.
     *
     * @throws ValidationException
     */
    public function reset(string $email, string $token, string $password, string $ip): void
    {
        $user = DB::transaction(function () use ($email, $token, $password) {
            // lockForUpdate: two simultaneous submits cannot both use one token.
            $record = PasswordResetToken::whereKey($email)->lockForUpdate()->first();
            $user = User::where('email', $email)->first();

            if ($record === null || $user === null || $this->isExpired($record) || ! Hash::check($token, $record->token)) {
                return null;
            }

            $user->password = Hash::make($password);
            $user->save();

            $record->delete(); // single use

            return $user;
        });

        if ($user === null) {
            // One message for every reason, so this form reveals nothing either.
            throw ValidationException::withMessages(['form' => self::INVALID_LINK]);
        }

        $this->sessions->revoke($user);

        // Lift a login lockout so the owner can sign in with the new password.
        // Not with 2FA: the lock also limits guessing of 6-digit codes.
        if (! $user->hasTwoFactorEnabled()) {
            $this->guard->unlock($user->email);
        }

        Audit::log('password.reset', ['user_id' => $user->id]);

        $user->notify(new PasswordChangedNotification($ip, now()));
    }

    private function isExpired(PasswordResetToken $record): bool
    {
        return $record->created_at->lte(now()->subMinutes($this->expiryMinutes()));
    }

    // Both values live in config/auth.php under passwords.users.
    private function expiryMinutes(): int
    {
        return (int) config('auth.passwords.users.expire', 60);
    }

    private function cooldownSeconds(): int
    {
        return (int) config('auth.passwords.users.throttle', 60);
    }
}

<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Notifications\AccountLockedNotification;
use App\Support\Audit;
use Carbon\CarbonInterval;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Brute-force protection for logins. Two layers:
 *
 *  1. Rate limit:  5 failed attempts per (email + IP) per minute.
 *  2. Lockout:     10 consecutive failures for an email locks it for 15 minutes.
 *
 * Both layers are keyed by the email the visitor TYPED, and they behave
 * identically whether or not an account with that email exists. That is what
 * stops attackers from using the error messages to discover valid emails.
 */
class LoginAttemptGuard
{
    public const MAX_ATTEMPTS_PER_MINUTE = 5;

    public const LOCKOUT_THRESHOLD = 10;

    public const LOCKOUT_MINUTES = 15;

    /**
     * Throw a validation error if this visitor is locked out or rate limited.
     *
     * @param  string  $field  the form field the error message is attached to
     */
    public function ensureNotBlocked(string $email, string $ip, string $field = 'email'): void
    {
        $lockedFor = $this->lockedForSeconds($email);

        if ($lockedFor > 0) {
            $this->reject(
                'Too many failed attempts. This account is temporarily locked. Please try again in '
                .$this->humanize($lockedFor).'.',
                $lockedFor,
                $field,
            );
        }

        $key = $this->throttleKey($email, $ip);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS_PER_MINUTE)) {
            $seconds = RateLimiter::availableIn($key);

            $this->reject(
                'Too many login attempts. Please try again in '.$this->humanize($seconds).'.',
                $seconds,
                $field,
            );
        }
    }

    /**
     * Count a failed attempt. $user is null when the email is unknown; we still
     * count it so unknown and known emails behave the same.
     */
    public function recordFailure(string $email, string $ip, ?User $user): void
    {
        RateLimiter::hit($this->throttleKey($email, $ip), 60);

        $counterKey = $this->counterKey($email);
        Cache::add($counterKey, 0, now()->addDay());
        $failures = (int) Cache::increment($counterKey);

        if ($failures >= self::LOCKOUT_THRESHOLD) {
            Cache::put(
                $this->lockKey($email),
                now()->addMinutes(self::LOCKOUT_MINUTES)->timestamp,
                now()->addMinutes(self::LOCKOUT_MINUTES),
            );
            Cache::forget($counterKey);

            Audit::log('login.locked', ['user_id' => $user?->id]);

            $user?->notify(new AccountLockedNotification(self::LOCKOUT_MINUTES));
        }
    }

    /** Reset counters after a fully successful login. */
    public function clear(string $email, string $ip): void
    {
        RateLimiter::clear($this->throttleKey($email, $ip));
        Cache::forget($this->counterKey($email));
    }

    /** Remove a lockout and the failure count, e.g. after a password reset. */
    public function unlock(string $email): void
    {
        Cache::forget($this->lockKey($email));
        Cache::forget($this->counterKey($email));
    }

    private function lockedForSeconds(string $email): int
    {
        $until = Cache::get($this->lockKey($email));

        return $until ? max(0, (int) $until - time()) : 0;
    }

    /**
     * @throws ValidationException
     */
    private function reject(string $message, int $seconds, string $field): never
    {
        // Lets the login page show a live countdown (see auth/login.blade.php).
        session()->flash('retry_after', $seconds);

        throw ValidationException::withMessages([$field => $message]);
    }

    private function humanize(int $seconds): string
    {
        return CarbonInterval::seconds(max(1, $seconds))->cascade()->forHumans(['parts' => 2]);
    }

    // Keys use a hash of the email so we never store raw addresses in the cache.
    private function throttleKey(string $email, string $ip): string
    {
        return 'login:throttle:'.sha1($email.'|'.$ip);
    }

    private function counterKey(string $email): string
    {
        return 'login:failures:'.sha1($email);
    }

    private function lockKey(string $email): string
    {
        return 'login:lock:'.sha1($email);
    }
}

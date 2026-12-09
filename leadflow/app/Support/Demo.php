<?php

namespace App\Support;

use App\Models\User;

/** Small helper so "is this the public demo?" is answered in one place. */
class Demo
{
    public static function enabled(): bool
    {
        return (bool) config('demo.enabled');
    }

    /** True for the shared demo login, which visitors must not lock or hijack. */
    public static function isDemoAccount(?User $user): bool
    {
        return self::enabled()
            && $user !== null
            && strtolower($user->email) === strtolower((string) config('demo.email'));
    }

    public static function avatarUploadsEnabled(): bool
    {
        return (bool) config('demo.avatar_uploads');
    }
}

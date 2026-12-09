<?php

namespace App\Enums;

/**
 * What happened after a correct email + password was submitted.
 */
enum LoginOutcome
{
    /** The user is now fully logged in. */
    case Authenticated;

    /** Password was right, but a 2FA code is still needed. */
    case TwoFactorRequired;
}

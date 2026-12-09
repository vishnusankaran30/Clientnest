<?php

namespace App\Services\Team;

use App\Models\PasswordResetToken;
use App\Models\User;
use App\Services\Auth\SessionRevoker;
use App\Support\Audit;

class UserStatusService
{
    public function __construct(private readonly SessionRevoker $sessions)
    {
    }

    /** Block sign-in and end every current session. Their data is kept. */
    public function deactivate(User $user, User $by): void
    {
        $user->deactivated_at = now();
        $user->save();

        $this->sessions->revoke($user);
        PasswordResetToken::whereKey($user->email)->delete();

        Audit::log('user.deactivated', ['user_id' => $user->id]);
    }

    public function activate(User $user, User $by): void
    {
        $user->deactivated_at = null;
        $user->save();

        Audit::log('user.activated', ['user_id' => $user->id]);
    }
}

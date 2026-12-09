<?php

namespace App\Services\Auth;

use App\Models\PasswordResetToken;
use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Password change by a signed-in user (the form has already checked the current password).
 */
class PasswordChangeService
{
    public function __construct(private readonly SessionRevoker $sessions)
    {
    }

    public function change(User $user, string $newPassword, Request $request): void
    {
        $user->password = Hash::make($newPassword);
        $user->save();

        // A reset link requested earlier must not outlive this change.
        PasswordResetToken::whereKey($user->email)->delete();

        $this->sessions->revokeOthers($user, $request);

        Audit::log('password.changed', ['user_id' => $user->id]);

        $user->notify(new PasswordChangedNotification((string) $request->ip(), now()));
    }
}

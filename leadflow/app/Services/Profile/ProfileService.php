<?php

namespace App\Services\Profile;

use App\Models\PasswordResetToken;
use App\Models\User;
use App\Notifications\EmailChangedNotification;
use App\Support\Audit;
use Illuminate\Support\Facades\Notification;

class ProfileService
{
    /**
     * Save name and email. A new email must be verified again.
     *
     * @return bool true if the email changed
     */
    public function update(User $user, string $name, string $email): bool
    {
        $oldEmail = $user->email;
        $user->name = $name;
        $user->email = $email;
        $emailChanged = $user->isDirty('email');

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            // A reset link sent to the old address must stop working.
            PasswordResetToken::whereKey($oldEmail)->delete();

            $user->sendEmailVerificationNotification(); // to the new address

            // Warn the old address, so a hijacker cannot move the account silently.
            Notification::route('mail', $oldEmail)->notify(new EmailChangedNotification($email));

            Audit::log('email.changed', ['user_id' => $user->id]);
        }

        return $emailChanged;
    }
}

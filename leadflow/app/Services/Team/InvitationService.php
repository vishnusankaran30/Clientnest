<?php

namespace App\Services\Team;

use App\Enums\UserRole;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\InvitationNotification;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvitationService
{
    public const VALID_DAYS = 7;

    public const INVALID_LINK = 'This invitation is invalid or has expired. Ask your administrator for a new one.';

    /** Invite an email address, replacing any earlier invitation to it. */
    public function invite(User $admin, string $email): Invitation
    {
        $invitation = Invitation::where('company_id', $admin->company_id)->where('email', $email)->first()
            ?? new Invitation();

        $invitation->company_id = $admin->company_id; // from the admin, never from the request
        $invitation->email = $email;
        $invitation->invited_by = $admin->id;

        $this->send($invitation, $admin);

        Audit::log('invitation.sent', ['invitation_id' => $invitation->id]);

        return $invitation;
    }

    /** New token and expiry; the old link stops working. */
    public function resend(Invitation $invitation, User $admin): void
    {
        $this->send($invitation, $admin);
    }

    /** The invitation for a token from an emailed link, if it can still be used. */
    public function findUsable(string $token): ?Invitation
    {
        $invitation = Invitation::where('token_hash', $this->hash($token))->first();

        return $invitation === null || $invitation->isExpired() ? null : $invitation;
    }

    /**
     * Create the invited user. The token works once.
     *
     * @throws ValidationException
     */
    public function accept(string $token, string $name, string $password): User
    {
        return DB::transaction(function () use ($token, $name, $password) {
            // lockForUpdate: a double submit cannot create two accounts.
            $invitation = Invitation::where('token_hash', $this->hash($token))->lockForUpdate()->first();

            if ($invitation === null || $invitation->isExpired() || User::where('email', $invitation->email)->exists()) {
                throw ValidationException::withMessages(['form' => self::INVALID_LINK]);
            }

            $user = $invitation->company->users()->make([
                'name' => $name,
                'email' => $invitation->email, // from the invitation, not the form
                'password' => Hash::make($password),
            ]);
            $user->role = UserRole::Sales;
            $user->email_verified_at = now(); // opening the emailed link proved ownership
            $user->save();

            $invitation->delete();

            Audit::log('invitation.accepted', ['user_id' => $user->id]);

            return $user;
        });
    }

    private function send(Invitation $invitation, User $admin): void
    {
        $token = Str::random(64);

        $invitation->token_hash = $this->hash($token);
        $invitation->expires_at = now()->addDays(self::VALID_DAYS);
        $invitation->save();

        Notification::route('mail', $invitation->email)->notify(
            new InvitationNotification($token, $admin->name, $admin->company->name, self::VALID_DAYS),
        );
    }

    // SHA-256 (not bcrypt) so we can look the row up by it. That is safe because
    // the token is 64 random characters, far too long to guess.
    private function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}

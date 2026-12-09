<?php

namespace App\Policies;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class InvitationPolicy
{
    public function create(User $actor): bool
    {
        return $actor->isAdmin();
    }

    /** Resend or revoke an invitation of your own company. */
    public function manage(User $actor, Invitation $invitation): Response
    {
        if ($actor->company_id !== $invitation->company_id) {
            return Response::denyAsNotFound();
        }

        return $actor->isAdmin() ? Response::allow() : Response::deny();
    }
}

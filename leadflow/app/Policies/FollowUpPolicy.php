<?php

namespace App\Policies;

use App\Models\FollowUp;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class FollowUpPolicy
{
    /** Mark as done: anyone who can see the record, even after conversion. */
    public function complete(User $user, FollowUp $followUp): Response
    {
        return $followUp->followable !== null && $user->can('view', $followUp->followable)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /** Delete: the creator or an admin. */
    public function delete(User $user, FollowUp $followUp): Response
    {
        $visible = $this->complete($user, $followUp);

        if ($visible->denied()) {
            return $visible;
        }

        if ($user->cannot('update', $followUp->followable)) {
            return Response::deny();
        }

        return $user->isAdmin() || $followUp->user_id === $user->id ? Response::allow() : Response::deny();
    }
}

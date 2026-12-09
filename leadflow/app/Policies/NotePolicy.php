<?php

namespace App\Policies;

use App\Models\Note;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class NotePolicy
{
    /** The author or an admin, and only on a record they can see. */
    public function delete(User $user, Note $note): Response
    {
        if ($note->notable === null || $user->cannot('view', $note->notable)) {
            return Response::denyAsNotFound();
        }

        // Nothing is removed from a read-only (converted) lead.
        if ($user->cannot('update', $note->notable)) {
            return Response::deny();
        }

        return $user->isAdmin() || $note->user_id === $user->id ? Response::allow() : Response::deny();
    }
}

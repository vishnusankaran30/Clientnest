<?php

namespace App\Policies;

use App\Models\Meeting;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** A meeting is visible to whoever can see its lead or customer. */
class MeetingPolicy
{
    public function view(User $user, Meeting $meeting): Response
    {
        $visible = $meeting->company_id === $user->company_id
            && $meeting->meetable !== null
            && $user->can('view', $meeting->meetable);

        return $visible ? Response::allow() : Response::denyAsNotFound();
    }

    /** Email or cancel it. */
    public function update(User $user, Meeting $meeting): Response
    {
        return $this->view($user, $meeting);
    }
}

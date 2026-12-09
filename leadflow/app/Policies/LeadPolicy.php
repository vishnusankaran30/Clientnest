<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Same rule as Lead::visibleTo(), applied to a single record. */
class LeadPolicy
{
    public function view(User $user, Lead $lead): Response
    {
        $visible = $lead->company_id === $user->company_id
            && ($user->isAdmin() || $lead->assigned_to === $user->id);

        // 404, not 403: do not confirm that a hidden lead exists.
        return $visible ? Response::allow() : Response::denyAsNotFound();
    }

    /** Also guards status changes, notes and follow-ups. */
    public function update(User $user, Lead $lead): Response
    {
        $view = $this->view($user, $lead);

        if ($view->denied()) {
            return $view;
        }

        // A converted lead is history; work continues on the customer.
        return $lead->isConverted()
            ? Response::deny('This lead has been converted and is read-only.')
            : Response::allow();
    }

    public function delete(User $user, Lead $lead): Response
    {
        $update = $this->update($user, $lead);

        if ($update->denied()) {
            return $update;
        }

        return $user->isAdmin() ? Response::allow() : Response::deny();
    }
}

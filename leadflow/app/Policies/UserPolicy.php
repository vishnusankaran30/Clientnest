<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * A Policy answers "may this user do X to that model?". Laravel finds it by
 * name (User model => UserPolicy).
 */
class UserPolicy
{
    /** Colleagues may see each other. Other companies get a 404, not a hint. */
    public function view(User $actor, User $target): Response
    {
        return $actor->company_id === $target->company_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /** Activate or deactivate: admins only, and never themselves or another admin. */
    public function changeStatus(User $actor, User $target): Response
    {
        if ($actor->company_id !== $target->company_id) {
            return Response::denyAsNotFound();
        }

        return $actor->isAdmin() && ! $target->isAdmin() && ! $actor->is($target)
            ? Response::allow()
            : Response::deny();
    }
}

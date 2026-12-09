<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Same rule as Customer::visibleTo(), applied to a single record. */
class CustomerPolicy
{
    public function view(User $user, Customer $customer): Response
    {
        $visible = $customer->company_id === $user->company_id
            && ($user->isAdmin() || $customer->owner_id === $user->id);

        // 404, not 403: do not confirm that a hidden customer exists.
        return $visible ? Response::allow() : Response::denyAsNotFound();
    }

    public function update(User $user, Customer $customer): Response
    {
        return $this->view($user, $customer);
    }

    /** Admins only. */
    public function delete(User $user, Customer $customer): Response
    {
        $view = $this->view($user, $customer);

        if ($view->denied()) {
            return $view;
        }

        return $user->isAdmin() ? Response::allow() : Response::deny();
    }
}

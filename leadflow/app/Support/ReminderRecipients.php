<?php

namespace App\Support;

use App\Models\Deal;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Who hears about a deal: its owner; if that person cannot sign in or can no longer
 * see the customer, the customer's owner; failing that, the company's admins.
 */
class ReminderRecipients
{
    /**
     * @return Collection<int, User>
     */
    public static function for(Deal $deal): Collection
    {
        $usable = fn (?User $user) => $user !== null
            && $user->isActive()
            && $user->hasVerifiedEmail()
            && $user->can('view', $deal->customer);

        foreach ([$deal->owner, $deal->customer->owner] as $owner) {
            if ($usable($owner)) {
                return collect([$owner]);
            }
        }

        return $deal->customer->company->users()->get()->filter(fn (User $user) => $user->isAdmin() && $usable($user))->values();
    }
}

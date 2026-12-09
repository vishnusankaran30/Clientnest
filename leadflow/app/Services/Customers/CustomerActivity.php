<?php

namespace App\Services\Customers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\User;

/** One line of customer history, shown on the Activity tab. */
class CustomerActivity
{
    public function log(?User $actor, Customer $customer, string $text): void
    {
        $entry = new ActivityLog();
        $entry->company_id = $customer->company_id;
        $entry->customer_id = $customer->id;
        $entry->user_id = $actor?->id;
        $entry->type = ActivityLog::CUSTOMER_EVENT;
        $entry->properties = ['text' => $text];
        $entry->save();
    }
}

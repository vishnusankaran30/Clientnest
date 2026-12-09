<?php

namespace App\Services\Customers;

use App\Enums\PaymentStatus;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;

/** lifetime_value = everything the customer has actually paid. */
class CustomerValueService
{
    public function refresh(Customer $customer): void
    {
        DB::transaction(function () use ($customer) {
            // Locked, so two payments saved at once cannot overwrite each other's total.
            $fresh = Customer::withTrashed()->lockForUpdate()->findOrFail($customer->id);

            // Recalculated from the rows each time, so it can never drift.
            $fresh->lifetime_value = $fresh->payments()->where('payments.status', PaymentStatus::Paid)->sum('payments.amount');
            $fresh->save();
        });

        $customer->refresh();
    }
}

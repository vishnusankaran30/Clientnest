<?php

namespace App\Services\Customers;

use App\Models\Customer;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CustomerService
{
    public function __construct(private readonly CustomerActivity $activity)
    {
    }

    /**
     * @param  array<string, mixed>  $data  validated by UpdateCustomerRequest
     */
    public function update(User $actor, Customer $customer, array $data): void
    {
        DB::transaction(function () use ($actor, $customer, $data) {
            $previousOwner = $customer->owner_id;
            $customer->fill(Arr::except($data, 'owner_id'));

            // Only admins reassign customers.
            if ($actor->isAdmin() && ! empty($data['owner_id'])) {
                $customer->owner_id = (int) $data['owner_id'];
            }

            $reassigned = $customer->owner_id !== $previousOwner;
            $customer->save();

            if ($reassigned) {
                // Deals move too, so reminders go to someone who can open the customer.
                $customer->deals()->update(['owner_id' => $customer->owner_id]);
                $this->activity->log($actor, $customer, 'Owner changed to '.$customer->owner()->first()?->name);
                Audit::log('customer.reassigned', ['customer_id' => $customer->id, 'to' => $customer->owner_id]);
            }
        });
    }

    public function delete(Customer $customer): void
    {
        $customer->delete(); // soft delete: payments and history are kept

        Audit::log('customer.deleted', ['customer_id' => $customer->id]);
    }
}

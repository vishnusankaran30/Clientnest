<?php

namespace App\Services\Customers;

use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** A customer with contacts always has exactly one primary contact. */
class ContactService
{
    public function __construct(private readonly CustomerActivity $activity)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(User $actor, Customer $customer, CustomerContact $contact, array $data): void
    {
        DB::transaction(function () use ($actor, $customer, $contact, $data) {
            $isNew = ! $contact->exists;
            $wasPrimary = $contact->is_primary;
            $hasOtherPrimary = $customer->contacts()->where('is_primary', true)->whereKeyNot($contact->id ?? 0)->exists();

            $contact->fill($data);
            // The only primary contact stays primary until another one is chosen.
            $contact->is_primary = $data['is_primary'] || $wasPrimary || ! $hasOtherPrimary;
            $contact->company_id = $customer->company_id;
            $customer->contacts()->save($contact);

            if ($data['is_primary']) {
                $customer->contacts()->whereKeyNot($contact->id)->update(['is_primary' => false]);
            }

            if ($isNew) {
                $this->activity->log($actor, $customer, 'Contact added: '.$contact->name);
            }
        });
    }

    public function delete(User $actor, Customer $customer, CustomerContact $contact): void
    {
        if ($contact->is_primary && $customer->contacts()->count() > 1) {
            throw ValidationException::withMessages(['form' => 'Choose another primary contact before deleting this one.']);
        }

        $contact->delete();
        $this->activity->log($actor, $customer, 'Contact removed: '.$contact->name);
    }
}

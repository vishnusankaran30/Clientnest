<?php

namespace App\Services\Customers;

use App\Enums\DealStatus;
use App\Models\Customer;
use App\Models\Deal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DealService
{
    public function __construct(private readonly CustomerActivity $activity)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(User $actor, Customer $customer, Deal $deal, array $data): void
    {
        DB::transaction(function () use ($actor, $customer, $deal, $data) {
            $isNew = ! $deal->exists;
            $deal->fill($data);

            if ($isNew) {
                $deal->company_id = $customer->company_id;
                $deal->owner_id = $customer->owner_id;
            }

            $statusChanged = ! $isNew && $deal->isDirty('status');

            if ($deal->status === DealStatus::Open) {
                $deal->closed_at = null;
            } else {
                $deal->closed_at ??= now();
            }

            if ($deal->isDirty('renewal_date')) {
                $deal->renewal_reminded_at = null; // a new date needs a new reminder
            }

            $customer->deals()->save($deal);

            if ($isNew) {
                $this->activity->log($actor, $customer, 'Deal added: '.$deal->title);
            } elseif ($statusChanged) {
                $this->activity->log($actor, $customer, "Deal \"{$deal->title}\" marked {$deal->status->value}");
            }
        });
    }

    public function delete(User $actor, Customer $customer, Deal $deal): void
    {
        // Payment records must not vanish along with a deal.
        if ($deal->payments()->exists()) {
            throw ValidationException::withMessages(['form' => 'This deal has payments. Delete them first.']);
        }

        $deal->delete();
        $this->activity->log($actor, $customer, 'Deal removed: '.$deal->title);
    }
}

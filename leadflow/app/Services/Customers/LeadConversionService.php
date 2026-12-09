<?php

namespace App\Services\Customers;

use App\Enums\DealStatus;
use App\Enums\LeadStatus;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Turns a won lead into a customer with a primary contact and a first deal. */
class LeadConversionService
{
    /**
     * @param  array<string, mixed>  $data  validated by ConvertLeadRequest
     *
     * @throws ValidationException when the lead is not won or was already converted
     */
    public function convert(User $actor, Lead $lead, array $data): Customer
    {
        // All or nothing: any failure undoes every insert.
        $customer = DB::transaction(function () use ($actor, $lead, $data) {
            // Locked re-read: a double click or two users cannot both get past the checks.
            $lead = Lead::query()->lockForUpdate()->findOrFail($lead->id);
            $this->ensureConvertible($lead);

            $customer = new Customer(Arr::only($data, [
                'name', 'company_name', 'email', 'phone', 'gst_number', 'address', 'city', 'tags',
            ]));
            $customer->company_id = $lead->company_id;
            $customer->lead_id = $lead->id;
            // The lead's owner keeps the customer, unless there is none who can sign in.
            $customer->owner_id = $lead->assignee?->isActive() ? $lead->assigned_to : $actor->id;
            $customer->save();

            $this->addPrimaryContact($customer, $data['designation'] ?? null);
            $this->addFirstDeal($customer, $lead, $data['deal_title']);

            $lead->status = LeadStatus::Converted;
            $lead->customer_id = $customer->id;
            $lead->save();

            $this->logConversion($actor, $lead, $customer);

            return $customer;
        });

        Audit::log('lead.converted', ['lead_id' => $lead->id, 'customer_id' => $customer->id]);

        return $customer;
    }

    private function ensureConvertible(Lead $lead): void
    {
        $problem = match (true) {
            $lead->customer_id !== null, $lead->isConverted() => 'This lead is already a customer.',
            $lead->status !== LeadStatus::Won => 'Only a won lead can be converted.',
            default => null,
        };

        if ($problem !== null) {
            throw ValidationException::withMessages(['form' => $problem]);
        }
    }

    private function addPrimaryContact(Customer $customer, ?string $designation): void
    {
        $contact = new CustomerContact([
            'name' => $customer->name,
            'designation' => $designation,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'is_primary' => true,
        ]);
        $contact->company_id = $customer->company_id;
        $customer->contacts()->save($contact);
    }

    private function addFirstDeal(Customer $customer, Lead $lead, string $title): void
    {
        $deal = new Deal(['title' => $title, 'amount' => $lead->value, 'status' => DealStatus::Won]);
        $deal->company_id = $customer->company_id;
        $deal->owner_id = $customer->owner_id;
        $deal->closed_at = now();
        $customer->deals()->save($deal);
    }

    private function logConversion(User $actor, Lead $lead, Customer $customer): void
    {
        $entry = new ActivityLog();
        $entry->company_id = $lead->company_id;
        $entry->lead_id = $lead->id;
        $entry->customer_id = $customer->id;
        $entry->user_id = $actor->id;
        $entry->type = ActivityLog::CONVERTED;
        $entry->properties = ['customer_name' => $customer->name];
        $entry->save();
    }
}

<?php

namespace App\Services\Customers;

use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(private readonly CustomerActivity $activity)
    {
    }

    /**
     * @param  array<string, mixed>  $data  validated by SavePaymentRequest
     */
    public function save(User $actor, Customer $customer, Payment $payment, array $data): void
    {
        DB::transaction(function () use ($actor, $customer, $payment, $data) {
            $wasPaid = $payment->exists && $payment->status === PaymentStatus::Paid;
            $paid = (bool) $data['paid'];

            $payment->fill([
                'amount' => $data['amount'],
                'due_date' => $data['due_date'] ?? null,
                'paid_on' => $paid ? ($data['paid_on'] ?? today()) : null,
                'method' => $data['method'] ?? null,
                'reference' => $data['reference'] ?? null,
            ]);
            // The user only says paid or not; "overdue" follows from the due date.
            $payment->status = match (true) {
                $paid => PaymentStatus::Paid,
                $payment->due_date !== null && $payment->due_date->lt(today()) => PaymentStatus::Overdue,
                default => PaymentStatus::Pending,
            };
            $payment->company_id = $customer->company_id;
            $payment->deal()->associate($data['deal_id']);
            $payment->save(); // PaymentObserver updates lifetime_value

            if ($paid && ! $wasPaid) {
                $this->activity->log($actor, $customer, 'Payment received: '.number_format((float) $payment->amount, 2));
            }
        });
    }

    public function delete(User $actor, Customer $customer, Payment $payment): void
    {
        $payment->delete();
        $this->activity->log($actor, $customer, 'Payment removed: '.number_format((float) $payment->amount, 2));
    }
}

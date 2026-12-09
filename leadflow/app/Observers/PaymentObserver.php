<?php

namespace App\Observers;

use App\Models\Customer;
use App\Models\Payment;
use App\Services\Customers\CustomerValueService;

/** Laravel calls these automatically whenever a Payment is saved or deleted. */
class PaymentObserver
{
    public function __construct(private readonly CustomerValueService $values)
    {
    }

    public function saved(Payment $payment): void
    {
        $this->refresh($payment);
    }

    public function deleted(Payment $payment): void
    {
        $this->refresh($payment);
    }

    private function refresh(Payment $payment): void
    {
        $customer = Customer::withTrashed()->find($payment->deal?->customer_id);

        if ($customer !== null) {
            $this->values->refresh($customer);
        }
    }
}

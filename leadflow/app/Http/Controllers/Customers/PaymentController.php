<?php

namespace App\Http\Controllers\Customers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customers\SavePaymentRequest;
use App\Models\Customer;
use App\Models\Payment;
use App\Services\Customers\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Routes use scopeBindings(), so $payment always belongs to $customer. */
class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $service)
    {
    }

    public function store(SavePaymentRequest $request, Customer $customer): RedirectResponse
    {
        $this->service->save($request->user(), $customer, new Payment(), $request->validated());

        return $this->back($customer, 'Payment added.');
    }

    public function update(SavePaymentRequest $request, Customer $customer, Payment $payment): RedirectResponse
    {
        $this->service->save($request->user(), $customer, $payment, $request->validated());

        return $this->back($customer, 'Payment updated.');
    }

    public function destroy(Request $request, Customer $customer, Payment $payment): RedirectResponse
    {
        Gate::authorize('update', $customer);

        $this->service->delete($request->user(), $customer, $payment);

        return $this->back($customer, 'Payment deleted.');
    }

    private function back(Customer $customer, string $message): RedirectResponse
    {
        return redirect()->route('customers.show', [$customer, 'tab' => 'payments'])->with('status', $message);
    }
}

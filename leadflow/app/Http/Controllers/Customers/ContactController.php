<?php

namespace App\Http\Controllers\Customers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customers\SaveContactRequest;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Services\Customers\ContactService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Routes use scopeBindings(), so $contact always belongs to $customer. */
class ContactController extends Controller
{
    public function __construct(private readonly ContactService $service)
    {
    }

    public function store(SaveContactRequest $request, Customer $customer): RedirectResponse
    {
        $this->service->save($request->user(), $customer, new CustomerContact(), $request->validated());

        return $this->back($customer, 'Contact added.');
    }

    public function update(SaveContactRequest $request, Customer $customer, CustomerContact $contact): RedirectResponse
    {
        $this->service->save($request->user(), $customer, $contact, $request->validated());

        return $this->back($customer, 'Contact updated.');
    }

    public function destroy(Request $request, Customer $customer, CustomerContact $contact): RedirectResponse
    {
        Gate::authorize('update', $customer);

        $this->service->delete($request->user(), $customer, $contact);

        return $this->back($customer, 'Contact deleted.');
    }

    private function back(Customer $customer, string $message): RedirectResponse
    {
        return redirect()->route('customers.show', [$customer, 'tab' => 'contacts'])->with('status', $message);
    }
}

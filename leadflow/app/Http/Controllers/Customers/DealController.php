<?php

namespace App\Http\Controllers\Customers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customers\SaveDealRequest;
use App\Models\Customer;
use App\Models\Deal;
use App\Services\Customers\DealService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Routes use scopeBindings(), so $deal always belongs to $customer. */
class DealController extends Controller
{
    public function __construct(private readonly DealService $service)
    {
    }

    public function store(SaveDealRequest $request, Customer $customer): RedirectResponse
    {
        $this->service->save($request->user(), $customer, new Deal(), $request->validated());

        return $this->back($customer, 'Deal added.');
    }

    public function update(SaveDealRequest $request, Customer $customer, Deal $deal): RedirectResponse
    {
        $this->service->save($request->user(), $customer, $deal, $request->validated());

        return $this->back($customer, 'Deal updated.');
    }

    public function destroy(Request $request, Customer $customer, Deal $deal): RedirectResponse
    {
        Gate::authorize('update', $customer);

        $this->service->delete($request->user(), $customer, $deal);

        return $this->back($customer, 'Deal deleted.');
    }

    private function back(Customer $customer, string $message): RedirectResponse
    {
        return redirect()->route('customers.show', [$customer, 'tab' => 'deals'])->with('status', $message);
    }
}

<?php

namespace App\Http\Controllers\Customers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customers\FilterCustomersRequest;
use App\Http\Requests\Customers\UpdateCustomerRequest;
use App\Models\Customer;
use App\Models\User;
use App\Services\Communication\CommunicationHistory;
use App\Services\Customers\CustomerService;
use App\Services\Customers\CustomerTimeline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CustomerController extends Controller
{
    private const TABS = [
        'overview' => 'Overview',
        'contacts' => 'Contacts',
        'deals' => 'Deals',
        'payments' => 'Payments',
        'calls' => 'Calls & meetings',
        'activity' => 'Activity',
    ];

    public function __construct(private readonly CustomerService $customers)
    {
    }

    public function index(FilterCustomersRequest $request): View
    {
        $user = $request->user();
        $filters = $request->validated();
        // Filter choices come only from customers this user may see.
        $visible = Customer::query()->visibleTo($user);

        return view('customers.index', [
            'customers' => (clone $visible)->filter($filters)->with('owner')->latest()->latest('id')
                ->paginate(15)->withQueryString(),
            'filters' => $filters,
            'owners' => $this->owners($user),
            'cities' => (clone $visible)->whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
            'tags' => (clone $visible)->whereNotNull('tags')->pluck('tags')->flatten()->unique()->sort()->values(),
        ]);
    }

    public function show(Request $request, Customer $customer, CustomerTimeline $timeline): View
    {
        Gate::authorize('view', $customer);

        $tab = (string) $request->query('tab');
        $tab = array_key_exists($tab, self::TABS) ? $tab : 'overview';
        $edit = (int) $request->query('edit');

        // Only the open tab's data is loaded.
        $data = match ($tab) {
            'overview' => ['followUps' => $customer->followUps()->whereNull('completed_at')->orderBy('due_at')->get()],
            'contacts' => [
                'contacts' => $customer->contacts()->orderByDesc('is_primary')->orderBy('name')->get(),
                'editing' => $customer->contacts()->find($edit),
            ],
            'deals' => ['deals' => $customer->deals()->latest('id')->get(), 'editing' => $customer->deals()->find($edit)],
            'payments' => [
                'payments' => $customer->payments()->with('deal')->latest('payments.id')->paginate(15)->withQueryString(),
                'deals' => $customer->deals()->orderBy('title')->get(),
                'editing' => $customer->payments()->find($edit),
            ],
            'calls' => app(CommunicationHistory::class)->for($customer),
            'activity' => ['timeline' => $timeline->for($customer)],
        };

        return view('customers.show', $data + [
            'customer' => $customer->load(['owner', 'lead']),
            'tabs' => self::TABS,
            'tab' => $tab,
        ]);
    }

    public function edit(Request $request, Customer $customer): View
    {
        Gate::authorize('update', $customer);

        $owners = $this->owners($request->user())->whereNull('deactivated_at');

        // Keep a deactivated current owner selectable, so saving doesn't move the customer.
        if ($request->user()->isAdmin() && $customer->owner && ! $owners->contains($customer->owner)) {
            $owners->push($customer->owner);
        }

        return view('customers.edit', ['customer' => $customer, 'owners' => $owners]);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $this->customers->update($request->user(), $customer, $request->validated());

        return redirect()->route('customers.show', $customer)->with('status', 'Customer updated.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        Gate::authorize('delete', $customer);

        $this->customers->delete($customer);

        return redirect()->route('customers.index')->with('status', 'Customer deleted.');
    }

    /**
     * Users an admin can pick from. Sales users get an empty list.
     *
     * @return Collection<int, User>
     */
    private function owners(User $user): Collection
    {
        return $user->isAdmin() ? $user->company->users()->orderBy('name')->get() : collect();
    }
}

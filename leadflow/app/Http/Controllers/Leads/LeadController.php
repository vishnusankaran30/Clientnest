<?php

namespace App\Http\Controllers\Leads;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leads\FilterLeadsRequest;
use App\Http\Requests\Leads\SaveLeadRequest;
use App\Models\Lead;
use App\Models\User;
use App\Services\Communication\CommunicationHistory;
use App\Services\Leads\LeadService;
use App\Services\Leads\LeadTimeline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function __construct(private readonly LeadService $leads)
    {
    }

    public function index(FilterLeadsRequest $request): View
    {
        $filters = $request->validated();

        return view('leads.index', [
            'leads' => Lead::query()
                ->visibleTo($request->user())
                ->filter($filters)
                ->with('assignee') // loads all owners in one query (avoids "N+1")
                ->latest()
                ->latest('id')
                ->paginate(15)
                ->withQueryString(), // page links keep the filters
            'filters' => $filters,
            'owners' => $this->owners($request->user()),
        ]);
    }

    public function create(Request $request): View
    {
        return view('leads.create', ['lead' => new Lead(), 'owners' => $this->owners($request->user(), activeOnly: true)]);
    }

    public function store(SaveLeadRequest $request): RedirectResponse
    {
        $lead = $this->leads->create($request->user(), $request->validated());

        return redirect()->route('leads.show', $lead)->with('status', 'Lead created.');
    }

    public function show(Request $request, Lead $lead, LeadTimeline $timeline, CommunicationHistory $history): View
    {
        Gate::authorize('view', $lead);

        $tab = $request->query('tab') === 'calls' ? 'calls' : 'overview';
        // Only the open tab's data is loaded.
        $data = $tab === 'calls' ? $history->for($lead) : ['timeline' => $timeline->for($lead)];

        return view('leads.show', $data + ['lead' => $lead->load(['assignee', 'customer']), 'tab' => $tab]);
    }

    public function edit(Request $request, Lead $lead): View
    {
        Gate::authorize('update', $lead);

        $owners = $this->owners($request->user(), activeOnly: true);

        // Keep a deactivated current owner selectable, so saving doesn't unassign them.
        if ($request->user()->isAdmin() && $lead->assignee && ! $owners->contains($lead->assignee)) {
            $owners->push($lead->assignee);
        }

        return view('leads.edit', ['lead' => $lead, 'owners' => $owners]);
    }

    public function update(SaveLeadRequest $request, Lead $lead): RedirectResponse
    {
        $this->leads->update($request->user(), $lead, $request->validated());

        return redirect()->route('leads.show', $lead)->with('status', 'Lead updated.');
    }

    public function destroy(Request $request, Lead $lead): RedirectResponse
    {
        Gate::authorize('delete', $lead);

        $this->leads->delete($request->user(), $lead);

        return redirect()->route('leads.index')->with('status', 'Lead deleted.');
    }

    /**
     * Users an admin can pick from. Sales users get an empty list.
     *
     * @return Collection<int, User>
     */
    private function owners(User $user, bool $activeOnly = false): Collection
    {
        if (! $user->isAdmin()) {
            return collect();
        }

        return $user->company->users()
            ->when($activeOnly, fn ($query) => $query->whereNull('deactivated_at'))
            ->orderBy('name')
            ->get();
    }
}

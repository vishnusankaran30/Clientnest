<?php

namespace App\Services\Dashboard;

use App\Enums\CallOutcome;
use App\Enums\MeetingStatus;
use App\Enums\PaymentStatus;
use App\Models\CallLog;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Meeting;
use App\Models\Payment;
use App\Models\User;

/**
 * Customer, payment, call and meeting numbers for the dashboard. Every query
 * starts at a visibleTo() scope, so each one is limited to the user's company
 * and, for sales users, to their own records.
 */
class CustomerDashboardStats
{
    private const MONTHS = 12;

    private const CALL_DAYS = 30;

    /**
     * @return array{customers: int, revenue: float, unpaid: float, overdue: int, calls_today: int, meetings: int}
     */
    public function cards(User $user): array
    {
        $unpaid = Payment::query()->visibleTo($user)
            ->whereIn('status', [PaymentStatus::Pending, PaymentStatus::Overdue]);

        return [
            'customers' => Customer::query()->visibleTo($user)->count(),
            'revenue' => (float) Payment::query()->visibleTo($user)
                ->where('status', PaymentStatus::Paid)
                ->whereBetween('paid_on', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->sum('amount'),
            'unpaid' => (float) (clone $unpaid)->sum('amount'),
            'overdue' => Payment::query()->visibleTo($user)->where('status', PaymentStatus::Overdue)->count(),
            'calls_today' => CallLog::query()->visibleTo($user)
                ->whereBetween('started_at', [now()->startOfDay(), now()->endOfDay()])->count(),
            'meetings' => Meeting::query()->visibleTo($user)
                ->where('status', MeetingStatus::Scheduled)->where('scheduled_at', '>=', now())->count(),
        ];
    }

    /**
     * Of the leads created in each month, the percentage that has become a customer
     * so far. A cohort rate: it can never go above 100%.
     *
     * @return array{labels: list<string>, values: list<float>, unit: string, label: string}
     */
    public function conversionPerMonth(User $user): array
    {
        $labels = [];
        $values = [];

        for ($ago = self::MONTHS - 1; $ago >= 0; $ago--) {
            $month = now()->startOfMonth()->subMonths($ago);
            $created = fn () => Lead::query()->visibleTo($user)
                ->whereBetween('created_at', [$month, $month->copy()->endOfMonth()]);

            $total = $created()->count();
            $converted = $created()->whereNotNull('customer_id')->count();

            $labels[] = $month->format('M Y');
            $values[] = $total === 0 ? 0.0 : round($converted / $total * 100, 1);
        }

        return ['labels' => $labels, 'values' => $values, 'unit' => '%', 'label' => 'Converted'];
    }

    /**
     * Call outcomes over the last 30 days.
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    public function callOutcomes(User $user): array
    {
        $counts = $this->recentCalls($user)
            ->toBase()
            ->select('outcome')
            ->selectRaw('count(*) as total')
            ->groupBy('outcome')
            ->pluck('total', 'outcome');

        $cases = CallOutcome::cases();

        return [
            'labels' => array_map(fn (CallOutcome $case) => $case->label(), $cases),
            'values' => array_map(fn (CallOutcome $case) => (int) ($counts[$case->value] ?? 0), $cases),
        ];
    }

    /**
     * Calls per team member over the last 30 days. Admin only; others get null.
     *
     * @return array{labels: list<string>, values: list<int>, label: string}|null
     */
    public function callsPerUser(User $user): ?array
    {
        if (! $user->isAdmin()) {
            return null;
        }

        $counts = $this->recentCalls($user)
            ->toBase()
            ->select('user_id')
            ->selectRaw('count(*) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $team = User::query()->where('company_id', $user->company_id)->orderBy('name')->get(['id', 'name']);

        return [
            'labels' => $team->pluck('name')->all(),
            'values' => $team->map(fn (User $member) => (int) ($counts[$member->id] ?? 0))->all(),
            'label' => 'Calls',
        ];
    }

    private function recentCalls(User $user)
    {
        return CallLog::query()->visibleTo($user)
            ->where('started_at', '>=', now()->subDays(self::CALL_DAYS)->startOfDay());
    }
}

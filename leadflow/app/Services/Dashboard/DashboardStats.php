<?php

namespace App\Services\Dashboard;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Numbers for the dashboard. Every query starts at Lead::visibleTo(), so sales
 * users see statistics for their own leads only.
 */
class DashboardStats
{
    private const MONTHS = 12;

    /**
     * @return array{total: int, new_this_week: int, conversion_rate: float, won_value: float}
     */
    public function cards(User $user): array
    {
        $total = $this->leads($user)->count();
        // A converted lead was won first, so it still counts.
        $won = $this->leads($user)->whereIn('status', [LeadStatus::Won, LeadStatus::Converted]);

        return [
            'total' => $total,
            'new_this_week' => $this->leads($user)->where('created_at', '>=', now()->startOfWeek())->count(),
            // Won leads as a share of all leads.
            'conversion_rate' => $total === 0 ? 0.0 : round((clone $won)->count() / $total * 100, 1),
            'won_value' => (float) $won->sum('value'),
        ];
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    public function bySource(User $user): array
    {
        return $this->countBy($user, 'source', LeadSource::cases());
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    public function byStatus(User $user): array
    {
        return $this->countBy($user, 'status', LeadStatus::cases());
    }

    /**
     * Leads created in each of the last 12 months, oldest first, including empty months.
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    public function perMonth(User $user): array
    {
        $labels = [];
        $values = [];

        for ($ago = self::MONTHS - 1; $ago >= 0; $ago--) {
            $month = now()->startOfMonth()->subMonths($ago);
            $labels[] = $month->format('M Y');
            $values[] = $this->leads($user)->whereBetween('created_at', [$month, $month->copy()->endOfMonth()])->count();
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * One grouped query; cases with no leads are filled in as zero.
     *
     * @param  list<LeadSource|LeadStatus>  $cases
     * @return array{labels: list<string>, values: list<int>}
     */
    private function countBy(User $user, string $column, array $cases): array
    {
        // $column is one of two fixed strings above, never user input.
        $counts = $this->leads($user)
            ->toBase()
            ->select($column)
            ->selectRaw('count(*) as total')
            ->groupBy($column)
            ->pluck('total', $column);

        return [
            'labels' => array_map(fn ($case) => $case->label(), $cases),
            'values' => array_map(fn ($case) => (int) ($counts[$case->value] ?? 0), $cases),
        ];
    }

    /**
     * @return Builder<Lead>
     */
    private function leads(User $user): Builder
    {
        return Lead::query()->visibleTo($user);
    }
}

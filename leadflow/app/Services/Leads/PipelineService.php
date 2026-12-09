<?php

namespace App\Services\Leads;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\User;

/** Data for the Kanban board, always limited to what the user may see. */
class PipelineService
{
    public const CARDS_PER_COLUMN = 50;

    /**
     * @return list<array{status: LeadStatus, leads: \Illuminate\Support\Collection<int, Lead>, count: int, total: float}>
     */
    public function columns(User $user): array
    {
        return array_map(fn (LeadStatus $status) => [
            'status' => $status,
            'leads' => $this->query($user, $status)
                ->with('assignee')
                ->latest('updated_at')
                ->latest('id')
                ->limit(self::CARDS_PER_COLUMN)
                ->get(),
            ...$this->summary($user, $status),
        ], LeadStatus::selectable());
    }

    /**
     * Counts and value totals for every column, keyed by status.
     *
     * @return array<string, array{count: int, total: float}>
     */
    public function summaries(User $user): array
    {
        $summaries = [];

        foreach (LeadStatus::selectable() as $status) {
            $summaries[$status->value] = $this->summary($user, $status);
        }

        return $summaries;
    }

    /**
     * @return array{count: int, total: float}
     */
    private function summary(User $user, LeadStatus $status): array
    {
        return [
            'count' => $this->query($user, $status)->count(),
            'total' => (float) $this->query($user, $status)->sum('value'),
        ];
    }

    private function query(User $user, LeadStatus $status)
    {
        return Lead::query()->visibleTo($user)->where('status', $status);
    }
}

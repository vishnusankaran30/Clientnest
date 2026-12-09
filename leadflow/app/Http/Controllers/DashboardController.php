<?php

namespace App\Http\Controllers;

use App\Models\FollowUp;
use App\Services\Dashboard\CustomerDashboardStats;
use App\Services\Dashboard\DashboardStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const WIDGET_LIMIT = 10;

    public function __invoke(Request $request, DashboardStats $stats, CustomerDashboardStats $customerStats): View
    {
        $user = $request->user()->load('company');
        $widgets = [];

        foreach (['Overdue' => 'overdue', "Today's follow-ups" => 'dueToday'] as $title => $scope) {
            $query = FollowUp::query()->visibleTo($user)->{$scope}();

            $widgets[] = [
                'title' => $title,
                'total' => $query->count(),
                'followUps' => $query->with('followable')->orderBy('due_at')->limit(self::WIDGET_LIMIT)->get(),
                'overdue' => $scope === 'overdue',
            ];
        }

        return view('dashboard', [
            'user' => $user,
            'widgets' => $widgets,
            'cards' => $stats->cards($user),
            'bySource' => $stats->bySource($user),
            'byStatus' => $stats->byStatus($user),
            'perMonth' => $stats->perMonth($user),
            'customerCards' => $customerStats->cards($user),
            'conversionPerMonth' => $customerStats->conversionPerMonth($user),
            'callOutcomes' => $customerStats->callOutcomes($user),
            'callsPerUser' => $customerStats->callsPerUser($user),
        ]);
    }
}

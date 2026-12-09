<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Enums\MeetingStatus;
use App\Http\Requests\Communication\FilterCallsRequest;
use App\Models\CallLog;
use App\Models\Meeting;
use App\Services\Communication\CallLogCsvExporter;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommunicationController extends Controller
{
    public function index(FilterCallsRequest $request): View
    {
        $user = $request->user();
        $filters = $request->validated();

        return view('communications.index', [
            'calls' => CallLog::query()->visibleTo($user)->filter($filters)->with(['user', 'callable'])
                ->latest('started_at')->latest('id')->paginate(20)->withQueryString(),
            'meetings' => Meeting::query()->where('company_id', $user->company_id)
                ->when(! $user->isAdmin(), fn ($query) => $query->where('user_id', $user->id))
                ->where('status', MeetingStatus::Scheduled)
                ->where('scheduled_at', '>=', now()->subHour())
                ->with(['user', 'meetable'])->orderBy('scheduled_at')->limit(10)->get(),
            'filters' => $filters,
            'users' => $user->isAdmin() ? $user->company->users()->orderBy('name')->pluck('name', 'id') : collect(),
        ]);
    }

    public function export(FilterCallsRequest $request, CallLogCsvExporter $exporter): StreamedResponse
    {
        return response()->streamDownload(function () use ($request, $exporter) {
            $handle = fopen('php://output', 'w');
            $exporter->write($request->user(), $request->validated(), $handle);
            fclose($handle);
        }, 'calls-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

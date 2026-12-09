<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Hosts without a cron daemon (Render's free plan) call this once a minute from an
 * external pinger, which stands in for "* * * * * php artisan schedule:run".
 * Each call runs only the tasks that are due in that minute.
 */
class CronController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $expected = (string) config('services.cron.token');

        // No token configured: behave as if the route does not exist.
        abort_if($expected === '', 404);

        // Query string for pingers that only take a URL; header for those that can send one.
        $given = (string) ($request->query('token') ?? $request->bearerToken() ?? '');

        abort_unless(hash_equals($expected, $given), 403);

        set_time_limit(55);
        Artisan::call('schedule:run');

        return response()->json(['status' => 'ok', 'output' => trim(Artisan::output())]);
    }
}

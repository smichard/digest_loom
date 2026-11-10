<?php

namespace App\Http\Controllers;

use App\Monitoring\Health\CheckResult;
use App\Monitoring\Health\HealthReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The installation's health for uptime monitors, only with HEALTH_TOKEN as a bearer token or ?token=. 503 while
 * failing, so a monitor alerts on the status code alone.
 */
class HealthController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $expected = (string) config('health.token');
        $given = $request->bearerToken() ?? $request->query('token');
        // 404 rather than 401, so the endpoint doesn't reveal that it exists
        if ($expected === '' || !is_string($given) || !hash_equals($expected, $given)) {
            abort(404);
        }

        $report = HealthReport::cached();

        return response()
            ->json($report, $report['status'] === CheckResult::FAILING ? 503 : 200)
            ->header('Cache-Control', 'no-store');
    }
}

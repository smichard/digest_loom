<?php

namespace App\Monitoring;

use App\Monitoring\Health\CheckResult;
use App\Monitoring\Health\HealthReport;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pings HEARTBEAT_URL while the installation is not failing. The heartbeat monitor alerts when the pings stop:
 * while failing, and when the container or host is down.
 */
class Heartbeat
{
    protected const int TIMEOUT_SECONDS = 10;

    public static function send(): void
    {
        if (HealthReport::cached()['status'] === CheckResult::FAILING) {
            return;
        }

        // Operator configuration, like the OIDC issuer, so not through SafeHttp: a monitor on the LAN works too
        try {
            Http::timeout(self::TIMEOUT_SECONDS)->get((string) config('health.heartbeat_url'))->throw();
        } catch (Throwable $exception) {
            Log::warning('Heartbeat could not be sent', ['error' => $exception->getMessage()]);
        }
    }
}

<?php

namespace App\Monitoring;

use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Queue;
use Sentry\Laravel\Integration;
use Sentry\State\Scope;
use Throwable;
use WeakMap;

use function Sentry\withScope;

/**
 * Sends unexpected errors to the error tracker (config/sentry.php). A queue job is reported once, when it failed for
 * good, with its class name; the exceptions of its single attempts only go to the log.
 */
class ErrorReporter
{
    /** @var WeakMap<Throwable, true>|null Exceptions thrown by a queue job attempt */
    protected static ?WeakMap $jobExceptions = null;

    public static function listenToQueue(): void
    {
        Queue::exceptionOccurred(function (JobExceptionOccurred $event) {
            self::$jobExceptions ??= new WeakMap();
            self::$jobExceptions[$event->exception] = true;
        });

        Queue::failing(function (JobFailed $event) {
            withScope(function (Scope $scope) use ($event) {
                $scope->setTag('job', $event->job->resolveName());
                Integration::captureUnhandledException($event->exception);
            });
        });
    }

    /**
     * Called by the exception handler for every reported exception.
     */
    public static function report(Throwable $exception): void
    {
        if (!isset(self::$jobExceptions[$exception])) {
            Integration::captureUnhandledException($exception);
        }
    }
}

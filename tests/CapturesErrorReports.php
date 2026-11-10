<?php

namespace Tests;

use Sentry\State\HubInterface;
use Tests\Fakes\FakeSentryHttpClient;

/**
 * Error reporting through the real SDK, with the events kept instead of sent. The SDK only hooks into requests and
 * the queue when the application boots with a DSN, so call bootWithSentryDsn() before parent::setUp().
 */
trait CapturesErrorReports
{
    protected const string TEST_DSN = 'https://public@errors.example.com/1';

    protected function bootWithSentryDsn(): void
    {
        $_SERVER['SENTRY_DSN'] = self::TEST_DSN;
        $this->beforeApplicationDestroyed(function () {
            unset($_SERVER['SENTRY_DSN']);
        });
    }

    /**
     * Rebuild the SDK client to keep what it sends, with the booted DSN (none: error reporting is off).
     */
    protected function captureErrorReports(): FakeSentryHttpClient
    {
        $client = new FakeSentryHttpClient();
        config(['sentry.http_client' => $client]);
        $this->app->forgetInstance(HubInterface::class);
        $this->app->make(HubInterface::class);

        return $client;
    }
}

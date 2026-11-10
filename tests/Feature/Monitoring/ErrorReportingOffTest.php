<?php

namespace Tests\Feature\Monitoring;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\CapturesErrorReports;
use Tests\TestCase;

final class ErrorReportingOffTest extends TestCase
{
    use CapturesErrorReports;

    public function test_nothing_is_sent_without_a_dsn(): void
    {
        Route::middleware('web')->put('/favorites', fn () => throw new RuntimeException('Feed broke'));
        $tracker = $this->captureErrorReports();
        Log::spy();

        $this->put('/favorites?token=abc123')->assertStatus(500);

        $this->assertSame([], $tracker->bodies);
        Log::shouldHaveReceived('error')->withArgs(fn (string $message) => $message === 'Feed broke')->once();
    }
}

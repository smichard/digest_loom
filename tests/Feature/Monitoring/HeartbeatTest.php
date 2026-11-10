<?php

namespace Tests\Feature\Monitoring;

use App\Monitoring\Health\Checks\FeedUpdatesCheck;
use App\Monitoring\Health\Checks\SchedulerCheck;
use App\Monitoring\Heartbeat;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

final class HeartbeatTest extends TestCase
{
    use RefreshDatabase;

    protected const string URL = 'https://hc-ping.example.com/0b7a1c2d';

    protected function setUp(): void
    {
        parent::setUp();
        config(['health.heartbeat_url' => self::URL]);
        SchedulerCheck::mark();
        FeedUpdatesCheck::mark();
    }

    public function test_a_healthy_installation_pings(): void
    {
        Http::fake([self::URL => Http::response('OK')]);

        Heartbeat::send();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->url() === self::URL);
    }

    public function test_a_failing_installation_stays_silent(): void
    {
        Http::fake();
        $this->travel(40)->minutes();
        SchedulerCheck::mark();

        Heartbeat::send();

        Http::assertNothingSent();
    }

    public function test_a_failed_ping_is_only_logged(): void
    {
        Http::fake([self::URL => Http::response('down', 500)]);
        Log::spy();

        Heartbeat::send();

        Log::shouldHaveReceived('warning')->withArgs(fn (string $message) => $message === 'Heartbeat could not be sent')->once();
    }

    /**
     * @return string[]
     */
    protected function scheduledNames(): array
    {
        // routes/console.php is read when the console kernel boots, so boot it again with the current settings
        $this->refreshApplication();

        return array_map(fn (Event $event) => (string) $event->description, $this->app->make(Schedule::class)->events());
    }

    public function test_scheduled_only_when_configured(): void
    {
        $_SERVER['HEARTBEAT_URL'] = self::URL;
        try {
            $this->assertContains('health-heartbeat', $this->scheduledNames());
        } finally {
            unset($_SERVER['HEARTBEAT_URL']);
        }

        $names = $this->scheduledNames();
        $this->assertNotContains('health-heartbeat', $names);
        $this->assertContains('health-scheduler-marker', $names);
    }
}

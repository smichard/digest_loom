<?php

namespace Tests\Feature\Monitoring;

use App\Limits\QuotaExceeded;
use App\Models\User;
use App\Version;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\CapturesErrorReports;
use Tests\TestCase;

final class ErrorReportingTest extends TestCase
{
    use CapturesErrorReports;
    use RefreshDatabase;

    protected function setUp(): void
    {
        $this->bootWithSentryDsn();
        parent::setUp();

        // Other methods than the real routes', so the real paths can be used
        Route::middleware('web')->group(function () {
            Route::put('/favorites', fn () => throw new RuntimeException('Feed broke for alice@example.com'));
            Route::put('/auth/email/{token}', fn () => throw new RuntimeException('Sign-in broke'));
            Route::put('/settings/account/email/{token}', fn () => throw new RuntimeException('Confirmation broke'));
            Route::put('/test/quota', fn () => throw new QuotaExceeded('You can follow at most 2 feeds.', 'feeds'));
            Route::put('/test/validation', fn () => throw ValidationException::withMessages(['url' => 'Invalid']));
            Route::put('/test/job', function () {
                FailingTestJob::dispatch();
            });
        });
    }

    public function test_an_exception_is_reported_with_release_and_environment(): void
    {
        $tracker = $this->captureErrorReports();

        $this->put('/favorites?token=abc123')->assertStatus(500);

        $this->assertCount(1, $tracker->events);
        $event = $tracker->events[0];
        $this->assertSame(Version::NUMBER, $event['release']);
        $this->assertSame('testing', $event['environment']);
        $this->assertSame(RuntimeException::class, $event['exception']['values'][0]['type']);
    }

    public function test_the_feed_token_is_removed_from_the_url(): void
    {
        $tracker = $this->captureErrorReports();

        $this->put('/favorites?token=abc123', [], ['Authorization' => 'Bearer secret-bearer', 'Cookie' => 'rss_session=secret-cookie'])->assertStatus(500);

        $body = $tracker->eventsJson();
        $this->assertStringContainsString('token=[redacted]', $body);
        foreach (['abc123', 'secret-bearer', 'secret-cookie', 'alice@example.com'] as $secret) {
            $this->assertStringNotContainsString($secret, $body);
        }
    }

    public function test_an_mcp_token_is_removed_from_a_report(): void
    {
        $tracker = $this->captureErrorReports();
        $token = 'mcp_dl_' . str_repeat('Ab3-_', 9);
        Route::get('/boom-mcp', fn () => throw new RuntimeException("Rejected {$token}"));

        $this->get('/boom-mcp', ['Authorization' => 'Bearer ' . $token])->assertStatus(500);

        $this->assertStringContainsString('[redacted]', $tracker->eventsJson());
        $this->assertStringNotContainsString($token, $tracker->eventsJson());
    }

    public function test_sign_in_and_confirmation_tokens_are_removed_from_the_path(): void
    {
        $tracker = $this->captureErrorReports();

        $this->put('/auth/email/sign-in-token-123')->assertStatus(500);
        $this->put('/settings/account/email/confirm-token-456')->assertStatus(500);

        $this->assertCount(2, $tracker->events);
        $this->assertStringContainsString('/auth/email/[redacted]', $tracker->events[0]['request']['url']);
        $this->assertStringContainsString('/settings/account/email/[redacted]', $tracker->events[1]['request']['url']);
        $this->assertStringNotContainsString('sign-in-token-123', $tracker->eventsJson());
        $this->assertStringNotContainsString('confirm-token-456', $tracker->eventsJson());
    }

    public function test_request_bodies_are_not_sent(): void
    {
        $tracker = $this->captureErrorReports();

        $this->put('/favorites', ['note' => 'private-body-text'])->assertStatus(500);

        $this->assertCount(1, $tracker->events);
        $this->assertArrayNotHasKey('data', $tracker->events[0]['request']);
        $this->assertStringNotContainsString('private-body-text', $tracker->eventsJson());
    }

    public function test_a_signed_in_user_is_identified_only_by_id(): void
    {
        $tracker = $this->captureErrorReports();
        $user = User::factory()->create(['email' => 'bob@example.com', 'name' => 'Bob Example']);

        $this->actingAs($user)->put('/favorites', [], ['REMOTE_ADDR' => '203.0.113.9'])->assertStatus(500);

        $this->assertSame((string) $user->id, $tracker->events[0]['user']['id']);
        foreach (['bob@example.com', 'Bob Example', '203.0.113.9'] as $personal) {
            $this->assertStringNotContainsString($personal, $tracker->eventsJson());
        }
    }

    public function test_a_failed_job_is_reported_once_with_its_class(): void
    {
        $tracker = $this->captureErrorReports();

        $this->put('/test/job')->assertStatus(500);

        $this->assertCount(1, $tracker->events);
        $this->assertSame(FailingTestJob::class, $tracker->events[0]['tags']['job']);
        $this->assertSame('Job broke', $tracker->events[0]['exception']['values'][0]['value']);
    }

    public function test_expected_refusals_are_not_reported(): void
    {
        $tracker = $this->captureErrorReports();

        $this->putJson('/test/quota')->assertStatus(422);
        $this->putJson('/test/validation')->assertStatus(422);
        $this->put('/no-such-page')->assertNotFound();

        $this->assertSame([], $tracker->bodies);
    }
}

class FailingTestJob implements ShouldQueue
{
    use Dispatchable;
    use Queueable;

    public int $tries = 1;

    public function handle(): void
    {
        throw new RuntimeException('Job broke');
    }
}

<?php

namespace Tests\Feature;

use App\Models\FavoritesPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function star(int $n): TestResponse
    {
        return $this->postJson('/starred', ['url' => "https://example.com/{$n}", 'title' => "Post {$n}"]);
    }

    /**
     * A request through a trusted proxy on behalf of the given client.
     */
    protected function loginPageFor(string $clientIp): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.2'])
            ->withHeaders(['X-Forwarded-For' => $clientIp])
            ->get('/login');
    }

    public function test_write_flood_gets_429_with_retry_after(): void
    {
        $this->actingAsUser();
        foreach (range(1, 60) as $n) {
            $this->star($n)->assertNoContent();
        }

        $this->star(61)
            ->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertJsonPath('message', 'Too Many Attempts.');

        // Reading has its own limit, and another user has their own budget
        $this->get('/starred')->assertOk();
        $this->actingAsUser();
        $this->star(1)->assertNoContent();
    }

    public function test_feed_reader_polling_too_fast_gets_429(): void
    {
        // A public feed runs without a session, so it is limited per client IP like the other guest routes
        config(['limits.rate.read' => 3]);
        $page = FavoritesPage::query()->create(['user_id' => User::factory()->create()->id, 'is_public' => true, 'feed_public' => true, 'layout' => 'list']);
        $page->ensurePublicId();
        $feed = '/' . $page->public_id . '/favorites.xml';

        foreach (range(1, 3) as $ignored) {
            $this->get($feed)->assertOk();
        }

        $this->get($feed)->assertTooManyRequests()->assertHeader('Retry-After');
    }

    public function test_login_page_is_limited_per_client_ip(): void
    {
        config(['limits.rate.read' => 3]);
        foreach (range(1, 3) as $ignored) {
            $this->loginPageFor('203.0.113.7')->assertOk();
        }

        $this->loginPageFor('203.0.113.7')
            ->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('message', 'Too many requests, try again in a moment.'));
        $this->loginPageFor('203.0.113.8')->assertOk();
    }

    public function test_zero_disables_a_limit(): void
    {
        config(['limits.rate.write' => 0]);
        $this->actingAsUser();

        foreach (range(1, 70) as $n) {
            $this->star($n)->assertNoContent();
        }
    }
}

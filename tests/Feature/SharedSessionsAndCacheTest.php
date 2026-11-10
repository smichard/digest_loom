<?php

namespace Tests\Feature;

use App\Jobs\RefreshFeedJob;
use App\Models\Feed;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class SharedSessionsAndCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_defaults_keep_sessions_and_cache_in_files(): void
    {
        $saved = [];
        foreach (['SESSION_DRIVER', 'CACHE_DRIVER'] as $name) {
            $saved[$name] = getenv($name);
            putenv($name);
            unset($_ENV[$name], $_SERVER[$name]);
        }

        try {
            $this->assertSame('file', (require config_path('session.php'))['driver']);
            $this->assertSame('file', (require config_path('cache.php'))['default']);
        } finally {
            foreach ($saved as $name => $value) {
                if ($value !== false) {
                    putenv("{$name}={$value}");
                    $_ENV[$name] = $_SERVER[$name] = $value;
                }
            }
        }
    }

    public function test_database_sessions_are_visible_to_every_instance(): void
    {
        config(['session.driver' => 'database', 'rss_auth.username' => 'admin', 'rss_auth.password' => 'secret', 'rss_auth.password_hash' => '']);

        $this->postJson('/login', ['username' => 'admin', 'password' => 'secret'])->assertOk();
        $user = User::query()->sole();
        $sessionId = DB::table('sessions')->where('user_id', $user->id)->sole()->id;

        // Another instance knows only the cookie and the database
        $this->app['auth']->forgetGuards();
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->assertGuest();

        $this->withCookie(config('session.cookie'), $sessionId)->get('/settings')->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_database_cache_lets_only_one_instance_queue_a_feed_refresh(): void
    {
        config(['cache.default' => 'database']);
        // PostgreSQL aborts the test's transaction when the second lock insert fails, so there the locks use a
        // connection of their own, as outside the tests. SQLite's in-memory database exists on one connection only.
        $locks = DB::getDriverName() === 'pgsql' ? 'locks' : null;
        if ($locks !== null) {
            config(['database.connections.locks' => config('database.connections.pgsql'), 'cache.stores.database.lock_connection' => $locks]);
        }
        $feed = Feed::factory()->create();
        Queue::fake();

        try {
            // Two instances share nothing but the database; separate stores stand in for them
            dispatch(new RefreshFeedJob($feed));
            Cache::forgetDriver('database');
            dispatch(new RefreshFeedJob($feed));

            Queue::assertPushed(RefreshFeedJob::class, 1);
            $this->assertSame(1, DB::connection($locks)->table('cache_locks')->count());
        } finally {
            if ($locks !== null) {
                DB::connection($locks)->table('cache_locks')->delete();
            }
        }
    }
}

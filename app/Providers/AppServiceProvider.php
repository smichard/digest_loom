<?php

namespace App\Providers;

use App\Auth\Admins;
use App\Billing\Entitlements;
use App\Config\AppSettings;
use App\Config\ConfiguredFeedProvider;
use App\Models\User;
use App\Monitoring\ErrorReporter;
use App\Net\AddressPolicy;
use App\Net\DnsResolver;
use App\Net\SystemDnsResolver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use LogicException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AppSettings::class, function ($app) {
            $user = $app['auth']->user();
            if (!$user instanceof User) {
                throw new LogicException('Application settings require an authenticated user.');
            }

            return new AppSettings($user);
        });

        $this->app->bind(ConfiguredFeedProvider::class, function ($app) {
            $user = $app['auth']->user();
            if (!$user instanceof User) {
                throw new LogicException('Configured feeds require an authenticated user.');
            }

            return ConfiguredFeedProvider::forUser($user);
        });

        // The subscription lookups are memoised per request (and per queue job)
        $this->app->scoped(Entitlements::class);

        $this->app->bind(DnsResolver::class, SystemDnsResolver::class);
        // The allowlist is parsed once per process
        $this->app->singleton(AddressPolicy::class, fn () => new AddressPolicy((string) config('fetch.allowed_hosts')));
        $this->app->singleton(Admins::class, fn () => new Admins((string) config('rss_auth.admin_emails')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Evaluated on every request, so nobody keeps admin rights the configuration no longer gives them
        Gate::define('admin', fn (User $user) => $this->app->make(Admins::class)->is($user));

        ErrorReporter::listenToQueue();

        // Requests per minute per signed-in user, or per client IP without a session (config/limits.php, 0 = unlimited)
        RateLimiter::for('read', fn (Request $request) => self::perMinute(config('limits.rate.read'), $request->user()?->id ?: $request->ip()));
        RateLimiter::for('write', fn (Request $request) => self::perMinute(config('limits.rate.write'), $request->user()?->id ?: $request->ip()));
        // Per feed token and IP; the token is hashed so it doesn't end up in cache keys
        RateLimiter::for('feed', fn (Request $request) => self::perMinute(
            config('limits.rate.feed'),
            'feed:' . sha1(is_string($request->query('token')) ? $request->query('token') : '') . ':' . $request->ip(),
        ));
        // Per IP, like the starred feed
        RateLimiter::for('health', fn (Request $request) => self::perMinute(config('limits.rate.feed'), 'health:' . $request->ip()));
    }

    protected static function perMinute(mixed $limit, string|int|null $key): Limit
    {
        return (int) $limit > 0 ? Limit::perMinute((int) $limit)->by((string) $key) : Limit::none();
    }
}

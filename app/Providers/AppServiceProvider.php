<?php

namespace App\Providers;

use App\Auth\Admins;
use App\Billing\Entitlements;
use App\Config\AppSettings;
use App\Config\ConfiguredFeedProvider;
use App\Config\PublicStorage;
use App\Http\Controllers\NewsletterArchiveController;
use App\Models\User;
use App\Monitoring\ErrorReporter;
use App\Net\AddressPolicy;
use App\Net\DnsResolver;
use App\Net\SystemDnsResolver;
use App\Newsletter\Newsletters;
use Aws\CommandInterface;
use Aws\Middleware;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Http\Request;
use App\Http\Middleware\McpAuthenticate;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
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

        // Flysystem sends an object ACL with every upload and copy; a disk with omit_acl drops it, for buckets that
        // refuse ACLs, such as Cloud Storage with uniform bucket-level access
        Storage::extend('s3', function (Application $app, array $config) {
            /** @var AwsS3V3Adapter $disk */
            $disk = Storage::createS3Driver($config);
            if ($config['omit_acl'] ?? false) {
                $disk->getClient()->getHandlerList()->appendInit(Middleware::mapCommand(function (CommandInterface $command) {
                    unset($command['ACL']);
                    return $command;
                }), 'omit-acl');
            }

            return $disk;
        });

        // Whether the sidebar, the settings menu and the share list offer the newsletter
        Inertia::share('newsletter', fn () => ($user = request()->user()) instanceof User ? Newsletters::availableFor($user) : Newsletters::available());
        // Whether the share list link and the share buttons are shown: the user's plan, and true for guests
        Inertia::share('sharing', fn () => !($user = request()->user()) instanceof User || Entitlements::for($user)->has('sharing'));
        // Where thumbnails and favicons are linked: the bucket's address, or the site's storage/ as before
        Inertia::share('storageUrl', fn () => ($url = PublicStorage::bucketUrl('')) !== null ? rtrim($url, '/') : 'storage');

        // Requests per minute per signed-in user, or per client IP without a session (config/limits.php, 0 = unlimited)
        RateLimiter::for('read', fn (Request $request) => self::perMinute(config('limits.rate.read'), $request->user()?->id ?: $request->ip()));
        RateLimiter::for('write', fn (Request $request) => self::perMinute(config('limits.rate.write'), $request->user()?->id ?: $request->ip()));
        // Per feed token and IP; the token is hashed so it doesn't end up in cache keys
        RateLimiter::for('feed', fn (Request $request) => self::perMinute(
            config('limits.rate.feed'),
            'feed:' . sha1(is_string($request->query('token')) ? $request->query('token') : '') . ':' . $request->ip(),
        ));
        // Per MCP token, hashed like the stored one; answers in the MCP error format with the time to wait
        RateLimiter::for('mcp', fn (Request $request) => self::perMinute(config('limits.rate.mcp'), 'mcp:' . hash('sha256', (string) $request->bearerToken()))
            ->response(fn (Request $request, array $headers) => McpAuthenticate::error(429, 'Slow down: too many requests. Try again in ' . ($headers['Retry-After'] ?? 60) . ' seconds.', $headers)));
        // Newsletter messages across the installation, so a large list doesn't trip the mail provider
        RateLimiter::for('newsletter-mail', fn () => Limit::perMinute(max(1, (int) config('newsletter.send_per_minute'))));
        // A public sign-up: 5 a minute per IP and 60 an hour per newsletter. The answer is the page with a message.
        $signupResponse = fn (Request $request, array $headers) => app(NewsletterArchiveController::class)->throttled($request)->withHeaders($headers);
        RateLimiter::for('newsletter-signup-ip', fn (Request $request) => Limit::perMinute(5)->by('newsletter-signup-ip:' . $request->ip())->response($signupResponse));
        RateLimiter::for('newsletter-signup', fn (Request $request) => Limit::perHour(60)->by('newsletter-signup:' . $request->route('id'))->response($signupResponse));
        // Per IP, like the starred feed
        RateLimiter::for('health', fn (Request $request) => self::perMinute(config('limits.rate.feed'), 'health:' . $request->ip()));
    }

    protected static function perMinute(mixed $limit, string|int|null $key): Limit
    {
        return (int) $limit > 0 ? Limit::perMinute((int) $limit)->by((string) $key) : Limit::none();
    }
}

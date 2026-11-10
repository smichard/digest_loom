<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountEmailController;
use App\Http\Controllers\AdminBackupController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BillingWebhookController;
use App\Http\Controllers\DigestUnsubscribeController;
use App\Http\Controllers\EmailSignInController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\OidcController;
use App\Http\Controllers\PostViewController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SharePostController;
use App\Http\Controllers\StarredFeedController;
use App\Http\Controllers\StarredPostController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\LimitRememberedSessions;
use App\Http\Middleware\RejectSuspended;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

// Rate limits (config/limits.php): "read" and "write" per user, or per client IP without a session
Route::middleware('throttle:read')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    Route::get('/auth/oidc/redirect', [OidcController::class, 'redirect']);
    Route::get('/auth/oidc/callback', [OidcController::class, 'callback']);
    Route::post('/auth/email', [EmailSignInController::class, 'send']);
    Route::get('/auth/email/{token}', [EmailSignInController::class, 'show']);
    Route::post('/auth/email/{token}', [EmailSignInController::class, 'signIn']);
});
Route::post('/logout', [LoginController::class, 'logout'])->middleware(['auth', 'throttle:write']);

// The digest's unsubscribe link checks its own signature, so it works without a session and, for mail clients'
// one-click POST, without a CSRF token
Route::middleware('throttle:read')->group(function () {
    Route::get('/digest/unsubscribe/{user}', [DigestUnsubscribeController::class, 'show'])->whereNumber('user')->name('digest.unsubscribe');
    Route::post('/digest/unsubscribe/{user}', [DigestUnsubscribeController::class, 'unsubscribe'])->whereNumber('user')->withoutMiddleware(PreventRequestForgery::class);
});

// Paddle's webhook checks its own signature over the raw body, so it works without a session or CSRF token. It is
// 404 unless billing is active
Route::post('/billing/paddle/webhook', BillingWebhookController::class)->middleware('throttle:read')->withoutMiddleware(PreventRequestForgery::class);

// The starred feed checks its own token, so feed readers work without a session
Route::get('/favorites', StarredFeedController::class)->middleware('throttle:feed');

// The health report checks its own token and needs no session or cookies; /up stays the plain liveness check
Route::get('/health', HealthController::class)->withoutMiddleware('web')->middleware('throttle:health');

// Everything else needs a signed-in user: pages redirect to /login and come back afterwards, JSON gets a 401
Route::middleware(['auth', 'auth.session', LimitRememberedSessions::class, RejectSuspended::class])->group(function () {
    Route::middleware('throttle:read')->group(function () {
        Route::get('/', [PostViewController::class, 'home']);
        Route::get('/t/{tag}', [PostViewController::class, 'tag']);
        Route::get('/starred', [PostViewController::class, 'starred']);
        Route::get('/share', [SharePostController::class, 'index']);
        Route::get('/settings/feeds/opml', [SettingsController::class, 'exportOpml']);
        Route::get('/settings/account/email/{token}', [AccountEmailController::class, 'show']);
        Route::get('/settings/account/export', [AccountController::class, 'export']);
        Route::get('/settings/{section?}', [SettingsController::class, 'show'])->whereIn('section', ['general', 'feeds', 'ai', 'digest', 'plan', 'account']);
        Route::get('/f/{feed}', [PostViewController::class, 'feed']);
        Route::get('/feed', [FeedController::class, 'get']);
        // 404 unless billing is active
        Route::get('/billing/checkout', [BillingController::class, 'checkout']);
        Route::get('/billing/pay', [BillingController::class, 'pay']);
        Route::get('/billing/portal', [BillingController::class, 'portal']);
    });

    Route::middleware('throttle:write')->group(function () {
        Route::post('/starred', [StarredPostController::class, 'store']);
        Route::delete('/starred', [StarredPostController::class, 'destroy']);
        Route::post('/starred/import', [StarredPostController::class, 'import']);
        Route::post('/share', [SharePostController::class, 'store']);
        Route::put('/share', [SharePostController::class, 'update']);
        Route::delete('/share', [SharePostController::class, 'destroy']);
        Route::post('/share/retry', [SharePostController::class, 'retry']);
        Route::post('/settings/account/feed-token', [AccountController::class, 'regenerateFeedToken']);
        Route::delete('/settings/account', [AccountController::class, 'destroy']);
        Route::put('/settings/account/email', [AccountEmailController::class, 'update']);
        Route::post('/settings/account/email/{token}', [AccountEmailController::class, 'confirm']);
        Route::put('/settings', [SettingsController::class, 'update']);
        Route::put('/settings/feeds', [SettingsController::class, 'updateFeeds']);
        Route::put('/settings/ai', [SettingsController::class, 'updateAi']);
        Route::put('/settings/digest', [SettingsController::class, 'updateDigest']);
        Route::post('/billing/change', [BillingController::class, 'change']);
    });

    // The admin console: 404 for everyone but administrators
    Route::middleware(EnsureAdmin::class)->prefix('admin')->group(function () {
        Route::middleware('throttle:read')->group(function () {
            Route::get('/', [AdminController::class, 'index']);
            Route::get('/audit', [AdminController::class, 'audit']);
            // 404 unless backups are configured
            Route::get('/backups', [AdminBackupController::class, 'show']);
            Route::get('/backups/stored', [AdminBackupController::class, 'stored']);
        });
        Route::middleware('throttle:write')->group(function () {
            Route::post('/users/{user}/suspend', [AdminController::class, 'suspend'])->whereNumber('user');
            Route::post('/users/{user}/unsuspend', [AdminController::class, 'unsuspend'])->whereNumber('user');
            // 404 unless billing is active
            Route::put('/users/{user}/comp', [AdminController::class, 'grantComp'])->whereNumber('user');
            Route::delete('/users/{user}/comp', [AdminController::class, 'removeComp'])->whereNumber('user');
            Route::put('/users/{user}/limits/{limit}', [AdminController::class, 'setLimit'])->whereNumber('user')->whereIn('limit', array_keys(User::LIMIT_OVERRIDES));
            Route::delete('/users/{user}/limits/{limit}', [AdminController::class, 'clearLimit'])->whereNumber('user')->whereIn('limit', array_keys(User::LIMIT_OVERRIDES));
            Route::delete('/users/{user}', [AdminController::class, 'destroy'])->whereNumber('user');
            Route::post('/backups', [AdminBackupController::class, 'store']);
        });
    });
});

<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountEmailController;
use App\Http\Controllers\AdminBackupController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminSignInController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BillingWebhookController;
use App\Http\Controllers\DigestUnsubscribeController;
use App\Http\Controllers\FavoritesPageController;
use App\Http\Controllers\FavoritesSettingsController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\McpSettingsController;
use App\Http\Controllers\NewsletterArchiveController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\NewsletterLinkController;
use App\Http\Controllers\NewsletterSettingsController;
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
});
Route::post('/logout', [LoginController::class, 'logout'])->middleware(['auth', 'throttle:write']);

// The digest's unsubscribe link checks its own signature, so it works without a session and, for mail clients'
// one-click POST, without a CSRF token
Route::middleware('throttle:read')->group(function () {
    Route::get('/digest/unsubscribe/{user}/{digest?}', [DigestUnsubscribeController::class, 'show'])->whereNumber(['user', 'digest'])->name('digest.unsubscribe');
    Route::post('/digest/unsubscribe/{user}/{digest?}', [DigestUnsubscribeController::class, 'unsubscribe'])->whereNumber(['user', 'digest'])->withoutMiddleware(PreventRequestForgery::class);
});

// The newsletter's confirmation and unsubscribe links are used by recipients, who have no session. The unsubscribe
// link checks its own signature, so mail clients' one-click POST works without a CSRF token. It keeps working while
// newsletters are turned off, so links in mails already sent still unsubscribe
Route::middleware('throttle:read')->group(function () {
    Route::middleware('newsletter.available')->group(function () {
        Route::get('/newsletter/confirm/{token}', [NewsletterLinkController::class, 'showConfirm'])->where('token', '[0-9a-f]{64}');
        Route::post('/newsletter/confirm/{token}', [NewsletterLinkController::class, 'confirm'])->where('token', '[0-9a-f]{64}');
    });
    Route::get('/newsletter/unsubscribe/{recipient}', [NewsletterLinkController::class, 'showUnsubscribe'])->whereNumber('recipient')->name('newsletter.unsubscribe');
    Route::post('/newsletter/unsubscribe/{recipient}', [NewsletterLinkController::class, 'unsubscribe'])->whereNumber('recipient')->withoutMiddleware(PreventRequestForgery::class);
});

// A newsletter's public archive needs no account. It runs without the session, so its cacheable responses never
// carry a session cookie; the rate limit is per client IP
Route::middleware(['throttle:read', 'newsletter.available'])->withoutMiddleware('web')->group(function () {
    Route::get('/newsletter/{id}/{name?}', [NewsletterArchiveController::class, 'index'])->where('id', '[a-z0-9]{12}');
    // The sign-up form posts to the page's own address and the page answers itself; the name is not checked, a
    // redirect would lose the post
    Route::post('/newsletter/{id}/{name?}', [NewsletterArchiveController::class, 'signUp'])->where('id', '[a-z0-9]{12}')
        ->middleware(['throttle:newsletter-signup-ip', 'throttle:newsletter-signup']);
    Route::get('/newsletter/{id}/{name}/{edition}', [NewsletterArchiveController::class, 'edition'])->where('id', '[a-z0-9]{12}')->where('edition', 'edition_[1-9][0-9]*');
});

// An account's public favorites page and its optional feed. Like the archive they run without the session; the first
// segment is the page's 12-character random ID, which no other route has in that place
Route::middleware('throttle:read')->withoutMiddleware('web')->group(function () {
    Route::get('/{id}/favorites', [FavoritesPageController::class, 'page'])->where('id', '[a-z0-9]{12}');
    Route::get('/{id}/favorites.xml', [FavoritesPageController::class, 'feed'])->where('id', '[a-z0-9]{12}');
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
        Route::get('/settings/{section?}', [SettingsController::class, 'show'])->whereIn('section', ['general', 'feeds', 'social', 'ai', 'digest', 'newsletter', 'favorites', 'plan', 'account']);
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
        Route::post('/share/links', [SharePostController::class, 'storeLink']);
        Route::put('/share', [SharePostController::class, 'update']);
        Route::delete('/share', [SharePostController::class, 'destroy']);
        Route::post('/share/retry', [SharePostController::class, 'retry']);
        Route::post('/settings/account/feed-token', [AccountController::class, 'regenerateFeedToken']);
        Route::delete('/settings/account', [AccountController::class, 'destroy']);
        Route::put('/settings/account/email', [AccountEmailController::class, 'update']);
        Route::put('/settings/account/timezone', [AccountController::class, 'updateTimezone']);
        Route::put('/settings/favorites', [FavoritesSettingsController::class, 'update']);
        Route::put('/settings/account/author', [AccountController::class, 'updateAuthor']);
        Route::post('/settings/account/author-picture', [AccountController::class, 'storeAuthorPicture']);
        Route::delete('/settings/account/author-picture', [AccountController::class, 'destroyAuthorPicture']);
        Route::post('/settings/account/email/{token}', [AccountEmailController::class, 'confirm']);
        Route::put('/settings', [SettingsController::class, 'update']);
        Route::put('/settings/feeds', [SettingsController::class, 'updateFeeds']);
        Route::put('/settings/ai', [SettingsController::class, 'updateAi']);
        Route::put('/settings/social', [SettingsController::class, 'updateSocial']);
        Route::post('/settings/ai/mcp-token', [McpSettingsController::class, 'regenerate']);
        Route::post('/settings/ai/mcp-enabled', [McpSettingsController::class, 'setEnabled']);
        Route::put('/settings/digest', [SettingsController::class, 'updateDigest']);
        Route::post('/billing/change', [BillingController::class, 'change']);
    });

    // The newsletter: 404 unless the installation offers newsletters, the upgrade note unless the user's plan has them
    Route::middleware('newsletter.available:plan')->group(function () {
        Route::middleware('throttle:read')->group(function () {
            Route::get('/newsletter', [NewsletterController::class, 'index']);
            Route::get('/newsletter/preview', [NewsletterController::class, 'preview']);
            Route::get('/newsletter/editions/{number}', [NewsletterController::class, 'edition'])->whereNumber('number');
            Route::get('/newsletter/editions/{number}/view', [NewsletterController::class, 'viewEdition'])->whereNumber('number');
        });
        Route::middleware('throttle:write')->group(function () {
            Route::put('/newsletter', [NewsletterController::class, 'update']);
            Route::post('/newsletter/image', [NewsletterController::class, 'storeImage']);
            Route::delete('/newsletter/image', [NewsletterController::class, 'destroyImage']);
            Route::post('/newsletter/send', [NewsletterController::class, 'send']);
            Route::put('/newsletter/editions/{number}/published', [NewsletterController::class, 'publish'])->whereNumber('number');
            Route::post('/newsletter/enhance', [NewsletterController::class, 'enhance']);
            Route::post('/newsletter/items', [NewsletterController::class, 'storeItem']);
            Route::put('/newsletter/items/order', [NewsletterController::class, 'arrangeItems']);
            Route::delete('/newsletter/items', [NewsletterController::class, 'destroyItem']);
            Route::put('/settings/newsletter/profile', [NewsletterSettingsController::class, 'saveProfile']);
            Route::post('/settings/newsletter/header-image', [NewsletterSettingsController::class, 'storeHeaderImage']);
            Route::delete('/settings/newsletter/header-image', [NewsletterSettingsController::class, 'destroyHeaderImage']);
            Route::put('/settings/newsletter/design', [NewsletterSettingsController::class, 'saveDesign']);
            Route::post('/settings/newsletter/recipients', [NewsletterSettingsController::class, 'storeRecipients']);
            Route::post('/settings/newsletter/recipients/{recipient}/resend', [NewsletterSettingsController::class, 'resendRecipient'])->whereNumber('recipient');
            Route::delete('/settings/newsletter/recipients/{recipient}', [NewsletterSettingsController::class, 'destroyRecipient'])->whereNumber('recipient');
        });
    });

    // The admin console: 404 for everyone but administrators
    Route::middleware(EnsureAdmin::class)->prefix('admin')->group(function () {
        Route::middleware('throttle:read')->group(function () {
            Route::get('/', [AdminController::class, 'index']);
            Route::get('/audit', [AdminController::class, 'audit']);
            // 404 unless backups are configured
            Route::get('/backups', [AdminBackupController::class, 'show']);
            Route::get('/backups/stored', [AdminBackupController::class, 'stored']);
            // 404 unless OIDC is configured
            Route::get('/sign-ins', [AdminSignInController::class, 'index']);
            Route::get('/sign-ins/export', [AdminSignInController::class, 'export']);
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
            Route::delete('/sign-ins', [AdminSignInController::class, 'destroyAll']);
            Route::delete('/sign-ins/{cleanup}', [AdminSignInController::class, 'destroy'])->whereNumber('cleanup');
        });
    });
});

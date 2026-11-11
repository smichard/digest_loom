<?php

namespace App\Http\Controllers;

use App\Auth\LoginMethods;
use App\Auth\OidcClient;
use App\Auth\OidcException;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * The login page and the local account from AUTH_USERNAME with AUTH_PASSWORD or AUTH_PASSWORD_HASH.
 */
class LoginController extends Controller
{
    protected const int MAX_ATTEMPTS = 5;
    protected const int DECAY_SECONDS = 60;
    protected const int MAX_ACCOUNT_ATTEMPTS = 20;
    protected const int ACCOUNT_DECAY_SECONDS = 900;

    public function show(Request $request)
    {
        if (Auth::check()) {
            return redirect()->to(url('/'));
        }

        return Inertia::render('Login', [
            'local' => LoginMethods::localEnabled(),
            'oidc' => LoginMethods::oidcEnabled() ? ['label' => config('rss_auth.oidc.button_label')] : null,
            // Set by the OIDC callback when a sign-in is refused
            'error' => $request->session()->get('login_error'),
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:1000'],
            'remember' => ['nullable', 'boolean'],
        ]);

        // Per username and IP, so one client can't lock out the account for everyone.
        // The looser per-username limit still holds when a trusted proxy range lets clients
        // rotate X-Forwarded-For; the trade-off is that a flood can lock out the account for a while.
        $username = mb_strtolower($data['username']);
        $throttles = [
            'login:' . $username . '|' . $request->ip() => [self::MAX_ATTEMPTS, self::DECAY_SECONDS],
            'login-account:' . $username => [self::MAX_ACCOUNT_ATTEMPTS, self::ACCOUNT_DECAY_SECONDS],
        ];
        foreach ($throttles as $key => [$maxAttempts]) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                $seconds = RateLimiter::availableIn($key);
                return response()->json(['message' => "Too many attempts. Try again in {$seconds} seconds."], 429);
            }
        }

        if (!LoginMethods::localEnabled() || !$this->credentialsMatch($data['username'], $data['password'])) {
            foreach ($throttles as $key => [, $decaySeconds]) {
                RateLimiter::hit($key, $decaySeconds);
            }
            throw ValidationException::withMessages(['username' => 'Wrong username or password.']);
        }

        foreach (array_keys($throttles) as $key) {
            RateLimiter::clear($key);
        }
        $user = User::query()->firstOrCreate(
            ['auth_provider' => User::LOCAL, 'auth_subject' => config('rss_auth.username')],
            ['name' => config('rss_auth.username')],
        );
        if ($user->isSuspended()) {
            throw ValidationException::withMessages(['username' => User::SUSPENDED_MESSAGE]);
        }
        $user->forceFill(['last_login_at' => now()])->save();

        Auth::login($user, (bool) ($data['remember'] ?? false));
        $request->session()->regenerate();

        return response()->json(['redirect' => redirect()->intended(url('/'))->getTargetUrl()]);
    }

    public function logout(Request $request, OidcClient $oidc): JsonResponse|RedirectResponse
    {
        // Asked before the session goes: it holds the ID token. An OIDC user's browser ends at the provider, which
        // sends it on to the login page; everyone else, and any failure, ends at the login page directly.
        $destination = $this->providerSignOutUrl($request, $oidc) ?? url('login');

        // Also queues the removal of the remember cookie
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson()
            ? response()->json(['redirect' => $destination])
            : redirect()->away($destination);
    }

    /**
     * The provider's end-session URL for a user who signed in through OIDC, or null when the provider session can't
     * or needn't be ended. Never throws: signing out locally must always work.
     */
    protected function providerSignOutUrl(Request $request, OidcClient $oidc): ?string
    {
        $user = $request->user();
        if (!$user instanceof User || $user->auth_provider !== User::OIDC || !LoginMethods::oidcEnabled()) {
            return null;
        }

        try {
            $url = $oidc->endSessionUrl($request->session()->get(OidcController::ID_TOKEN_KEY), url('login'));
        } catch (OidcException $exception) {
            Log::warning('OIDC sign-out: the provider session was not ended', ['detail' => $exception->detail]);
            return null;
        }
        if ($url === null) {
            Log::warning('OIDC sign-out: the provider session was not ended', ['detail' => 'the provider has no end_session_endpoint']);
        }

        return $url;
    }

    protected function credentialsMatch(string $username, string $password): bool
    {
        if (!hash_equals((string) config('rss_auth.username'), $username)) {
            return false;
        }

        $hash = (string) config('rss_auth.password_hash');
        return $hash !== '' ? Hash::check($password, $hash) : hash_equals((string) config('rss_auth.password'), $password);
    }
}

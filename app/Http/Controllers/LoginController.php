<?php

namespace App\Http\Controllers;

use App\Auth\LoginMethods;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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

        // Per username and IP, so one client can't lock out the account for everyone
        $throttleKey = 'login:' . mb_strtolower($data['username']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return response()->json(['message' => "Too many attempts. Try again in {$seconds} seconds."], 429);
        }

        if (!LoginMethods::localEnabled() || !$this->credentialsMatch($data['username'], $data['password'])) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
            throw ValidationException::withMessages(['username' => 'Wrong username or password.']);
        }

        RateLimiter::clear($throttleKey);
        $user = User::query()->firstOrCreate(
            ['auth_provider' => User::LOCAL, 'auth_subject' => config('rss_auth.username')],
            ['name' => config('rss_auth.username')],
        );
        $user->forceFill(['last_login_at' => now()])->save();

        Auth::login($user, (bool) ($data['remember'] ?? false));
        $request->session()->regenerate();

        return response()->json(['redirect' => redirect()->intended(url('/'))->getTargetUrl()]);
    }

    public function logout(Request $request): JsonResponse|RedirectResponse
    {
        // Also queues the removal of the remember cookie
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson()
            ? response()->json(['redirect' => url('login')])
            : redirect()->to(url('login'));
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

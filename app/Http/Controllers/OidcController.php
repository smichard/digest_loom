<?php

namespace App\Http\Controllers;

use App\Auth\LoginMethods;
use App\Auth\OidcClient;
use App\Auth\OidcException;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Sign-in through the OIDC provider. Who may sign in is decided on every login by the allowlist.
 */
class OidcController extends Controller
{
    public function __construct(
        protected OidcClient $oidc,
    ) {
    }

    public function redirect(Request $request): RedirectResponse
    {
        if (!LoginMethods::oidcEnabled()) {
            return redirect()->to(url('login'));
        }

        try {
            $url = $this->oidc->authorizationUrl($this->redirectUri());
        } catch (OidcException $exception) {
            return $this->refuse($exception->getMessage());
        }

        $request->session()->put('oidc_remember', $request->boolean('remember'));
        return redirect()->away($url);
    }

    public function callback(Request $request): RedirectResponse
    {
        if (!LoginMethods::oidcEnabled()) {
            return redirect()->to(url('login'));
        }

        try {
            $claims = $this->oidc->claimsFromCallback($request->query());
        } catch (OidcException $exception) {
            return $this->refuse($exception->getMessage());
        }

        $refusal = $this->refusalReason($claims);
        if ($refusal !== null) {
            return $this->refuse($refusal);
        }

        // Created on the first admitted login; name and email follow the provider on every login
        $user = User::query()->firstOrNew([
            'auth_provider' => User::OIDC,
            'auth_subject' => $claims['iss'] . '|' . $claims['sub'],
        ]);
        $user->fill([
            'name' => $this->stringClaim($claims, 'name') ?? $this->stringClaim($claims, 'preferred_username') ?? $this->stringClaim($claims, 'email') ?? $claims['sub'],
            'email' => $this->stringClaim($claims, 'email'),
            'last_login_at' => now(),
        ])->save();

        Auth::login($user, (bool) $request->session()->pull('oidc_remember', false));
        $request->session()->regenerate();

        return redirect()->intended(url('/'));
    }

    /**
     * Why the user may not sign in, or null when the allowlist admits them.
     * @param array<string, mixed> $claims
     */
    protected function refusalReason(array $claims): ?string
    {
        $config = config('rss_auth.oidc');
        if ($config['allow_all']) {
            return null;
        }

        $allowedGroups = $this->list($config['allowed_groups']);
        $allowedEmails = array_map('mb_strtolower', $this->list($config['allowed_emails']));
        if ($allowedGroups === [] && $allowedEmails === []) {
            return 'Single sign-on admits nobody yet. Set OIDC_ALLOWED_GROUPS, OIDC_ALLOWED_EMAILS or OIDC_ALLOW_ALL=true.';
        }

        $groups = $claims[$config['groups_claim']] ?? [];
        $groups = is_array($groups) ? $groups : [$groups];
        // Only a verified email counts: providers may let users set any address. Some send the flag as a string
        $verified = in_array($claims['email_verified'] ?? null, [true, 'true'], true);
        $email = $verified ? mb_strtolower((string) ($this->stringClaim($claims, 'email') ?? '')) : '';

        $allowed = array_intersect($allowedGroups, array_map('strval', $groups)) !== []
            || ($email !== '' && in_array($email, $allowedEmails, true));

        return $allowed ? null : 'Your account is not allowed to use this site.';
    }

    protected function refuse(string $message): RedirectResponse
    {
        return redirect()->to(url('login'))->with('login_error', $message);
    }

    /**
     * OIDC_REDIRECT_URI when set, so a forged forwarded host can't change the callback URL.
     */
    protected function redirectUri(): string
    {
        return config('rss_auth.oidc.redirect_uri') ?: url('auth/oidc/callback');
    }

    /**
     * @return string[]
     */
    protected function list(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value)), fn ($item) => $item !== ''));
    }

    /**
     * @param array<string, mixed> $claims
     */
    protected function stringClaim(array $claims, string $name): ?string
    {
        return is_string($claims[$name] ?? null) && $claims[$name] !== '' ? $claims[$name] : null;
    }
}

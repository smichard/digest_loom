<?php

namespace App\Http\Controllers;

use App\Auth\Admins;
use App\Auth\LoginMethods;
use App\Auth\OidcClient;
use App\Auth\OidcException;
use App\Models\SignInCleanup;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Sign-in through the OIDC provider. Who may sign in is decided on every login by the allowlist.
 */
class OidcController extends Controller
{
    public const string ID_TOKEN_KEY = 'oidc_id_token';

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
            $claims = $this->oidc->claimsFromCallback($request->query(), $idToken);
        } catch (OidcException $exception) {
            return $this->refuse($exception->getMessage());
        }

        $refusal = $this->refusalReason($claims);
        if ($refusal !== null) {
            return $this->refuse($refusal);
        }

        // Created on the first admitted login; name, email and its verification follow the provider on every login
        $authSubject = $claims['iss'] . '|' . $claims['sub'];
        $user = User::query()->firstOrNew([
            'auth_provider' => User::OIDC,
            'auth_subject' => $authSubject,
        ]);
        if ($user->isSuspended()) {
            return $this->refuse(User::SUSPENDED_MESSAGE);
        }
        // The identity is back, so it must not stay on the operator's list of seats to remove
        SignInCleanup::query()->where('auth_subject', $authSubject)->delete();

        $email = $this->stringClaim($claims, 'email');
        $user->fill([
            'name' => $this->stringClaim($claims, 'name') ?? $this->stringClaim($claims, 'preferred_username') ?? $email ?? $claims['sub'],
            'email' => $email,
            'email_verified_at' => $this->emailVerifiedAt($user, $email, $claims),
            'last_login_at' => now(),
        ]);
        // Groups are only known now, so admin rights follow them from one OIDC sign-in to the next
        $user->forceFill(['oidc_admin' => Admins::inAdminGroup($this->groups($claims))])->save();

        Auth::login($user, (bool) $request->session()->pull('oidc_remember', false));
        $request->session()->regenerate();
        // Kept for sign-out, which sends it to the provider as id_token_hint
        $request->session()->put(self::ID_TOKEN_KEY, $idToken);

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

        // Only a verified email counts: providers may let users set any address
        $email = $this->emailVerified($claims) ? mb_strtolower((string) ($this->stringClaim($claims, 'email') ?? '')) : '';

        $allowed = array_intersect($allowedGroups, $this->groups($claims)) !== []
            || ($email !== '' && in_array($email, $allowedEmails, true));

        return $allowed ? null : 'Your account is not allowed to use this site.';
    }

    /**
     * The groups claim as a list of strings.
     * @param array<string, mixed> $claims
     * @return string[]
     */
    protected function groups(array $claims): array
    {
        $groups = $claims[config('rss_auth.oidc.groups_claim')] ?? [];

        return array_map('strval', is_array($groups) ? $groups : [$groups]);
    }

    /**
     * Whether the provider marks the email as verified. Some send the flag as a string.
     * @param array<string, mixed> $claims
     */
    protected function emailVerified(array $claims): bool
    {
        return in_array($claims['email_verified'] ?? null, [true, 'true'], true);
    }

    /**
     * The earlier time for an address that stays verified, now for a newly verified one, otherwise null.
     * @param array<string, mixed> $claims
     */
    protected function emailVerifiedAt(User $user, ?string $email, array $claims): ?CarbonInterface
    {
        if ($email === null || !$this->emailVerified($claims)) {
            return null;
        }

        return $user->email === $email && $user->email_verified_at !== null ? $user->email_verified_at : now();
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

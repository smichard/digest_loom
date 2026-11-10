<?php

namespace App\Http\Controllers;

use App\Auth\EmailAddress;
use App\Auth\EmailSignInPolicy;
use App\Auth\LoginMethods;
use App\Mail\MailUrl;
use App\Mail\SignInLinkMail;
use App\Models\AccountToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Sign-in by single-use email link. The first use of a link creates the email account. Who may sign in is decided
 * on every request and every use by EmailSignInPolicy.
 */
class EmailSignInController extends Controller
{
    public const string SENT = 'Check your inbox. If this address may sign in, a link is on its way.';
    public const string EXPIRED = 'This sign-in link has expired. Request a new one.';
    public const string NOT_ALLOWED = 'This address is not allowed to use this site.';

    protected const int MAX_PER_ADDRESS = 3;
    protected const int MAX_PER_IP = 10;
    protected const int DECAY_SECONDS = 900;

    /**
     * Send a sign-in link. Every outcome after the format check gets the same answer, so it doesn't reveal which
     * addresses have accounts, may sign in or are being sent mail.
     */
    public function send(Request $request): JsonResponse
    {
        abort_unless(LoginMethods::emailEnabled(), 404);
        // Normalized before the format check, so surrounding spaces don't make an address invalid
        $input = $request->input('email');
        $email = Validator::make(
            ['email' => is_string($input) ? EmailAddress::normalize($input) : $input],
            ['email' => ['required', 'string', 'email', 'max:255']],
            ['email.*' => 'Enter a valid email address.'],
        )->validate()['email'];

        // Per IP for every request; per address only for emails sent, keyed by a hash so no address is in the cache
        $ipKey = 'email-link-ip:' . $request->ip();
        $addressKey = 'email-link:' . sha1($email);
        $withinIpLimit = !RateLimiter::tooManyAttempts($ipKey, self::MAX_PER_IP);
        RateLimiter::hit($ipKey, self::DECAY_SECONDS);

        // A suspended account is not admitted, with the same answer as every other refusal
        $user = User::query()->where('auth_provider', User::EMAIL)->where('auth_subject', $email)->first();
        if ($withinIpLimit && EmailSignInPolicy::admits($email) && !$user?->isSuspended() && !RateLimiter::tooManyAttempts($addressKey, self::MAX_PER_ADDRESS)) {
            RateLimiter::hit($addressKey, self::DECAY_SECONDS);
            // A new link replaces the earlier unused ones
            AccountToken::query()->where('purpose', AccountToken::SIGN_IN)->where('email', $email)->where('used_at', null)->delete();
            $token = AccountToken::issue(AccountToken::SIGN_IN, $email, $user);
            Mail::to($email)->queue(new SignInLinkMail(MailUrl::to('auth/email/' . $token)));
        }

        return response()->json(['message' => self::SENT]);
    }

    /**
     * The confirmation page of a link. Only checks the token, so mail scanners that open links don't use them up.
     */
    public function show(string $token): Response
    {
        abort_unless(LoginMethods::emailEnabled(), 404);
        $link = AccountToken::findUsable(AccountToken::SIGN_IN, $token);

        return Inertia::render('EmailLink', [
            'purpose' => AccountToken::SIGN_IN,
            'email' => $link?->email,
            'action' => 'auth/email/' . $token,
            'error' => $link === null ? self::EXPIRED : (self::suspended($link->email) ? User::SUSPENDED_MESSAGE : null),
        ]);
    }

    /**
     * Use up the link and sign in, creating the account on the first sign-in of the address.
     */
    public function signIn(Request $request, string $token): JsonResponse
    {
        abort_unless(LoginMethods::emailEnabled(), 404);
        $data = $request->validate(['remember' => ['nullable', 'boolean']]);

        $link = AccountToken::consume(AccountToken::SIGN_IN, $token);
        if ($link === null) {
            return response()->json(['message' => self::EXPIRED], 422);
        }
        // Checked again, so an address removed from the allowlist can't use a link it got before
        if (!EmailSignInPolicy::admits($link->email)) {
            return response()->json(['message' => self::NOT_ALLOWED], 422);
        }

        // A link sent before the suspension
        if (self::suspended($link->email)) {
            return response()->json(['message' => User::SUSPENDED_MESSAGE], 422);
        }

        // Separate from local and OIDC accounts with the same address. The link verifies the address.
        $user = User::query()->firstOrCreate(
            ['auth_provider' => User::EMAIL, 'auth_subject' => $link->email],
            ['name' => Str::before($link->email, '@'), 'email' => $link->email],
        );
        $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now(), 'last_login_at' => now()])->save();

        Auth::login($user, (bool) ($data['remember'] ?? false));
        $request->session()->regenerate();

        return response()->json(['redirect' => redirect()->intended(url('/'))->getTargetUrl()]);
    }

    /**
     * Whether the email account of the address is suspended.
     */
    protected static function suspended(string $email): bool
    {
        return User::query()->where('auth_provider', User::EMAIL)->where('auth_subject', $email)->whereNotNull('suspended_at')->exists();
    }
}

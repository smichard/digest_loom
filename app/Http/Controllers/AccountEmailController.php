<?php

namespace App\Http\Controllers;

use App\Auth\EmailAddress;
use App\Mail\ConfirmEmailChange;
use App\Mail\EmailChanged;
use App\Models\AccountToken;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The contact email of local and email accounts. A new address takes effect only once its confirmation link is
 * opened while signed in as the same account. OIDC accounts take their email from the provider.
 */
class AccountEmailController extends Controller
{
    public const string EXPIRED = 'This confirmation link has expired or was already used. Enter the address again in the Account menu.';
    public const string OTHER_ACCOUNT = 'This link belongs to another account. Sign in as that account to confirm the address.';
    public const string TAKEN = 'This address is already used by another account.';

    /**
     * Send a confirmation link to the entered address; the account email stays as it is until it is confirmed.
     */
    public function update(Request $request): JsonResponse
    {
        $user = $this->user($request);
        if (!config('mail.configured')) {
            abort(404);
        }
        if (!self::editable($user)) {
            abort(403, 'The email of this account is managed by ' . config('rss_auth.oidc.button_label') . '.');
        }

        // Normalized before validating, since requests aren't trimmed globally
        $input = $request->input('email');
        $email = is_string($input) ? EmailAddress::normalize($input) : '';
        Validator::make(
            ['email' => $email],
            ['email' => ['required', 'string', 'max:254', 'email']],
            ['email.*' => 'Enter a valid email address.'],
        )->validate();

        // Only the newest link works, so an address entered by mistake can't be confirmed later
        AccountToken::query()->where('purpose', AccountToken::EMAIL_CHANGE)->where('user_id', $user->id)->whereNull('used_at')->delete();
        $token = AccountToken::issue(AccountToken::EMAIL_CHANGE, $email, $user);
        Mail::to($email)->send(new ConfirmEmailChange($token, $email));

        return response()->json(['message' => "We sent a confirmation link to {$email}. Your email changes once you open it."]);
    }

    /**
     * The page a confirmation link opens. It doesn't use up the link, so mail scanners that open it change nothing.
     */
    public function show(Request $request, string $token): Response
    {
        $user = $this->user($request);
        $found = AccountToken::findUsable(AccountToken::EMAIL_CHANGE, $token);

        return Inertia::render('EmailLink', [
            'purpose' => AccountToken::EMAIL_CHANGE,
            'email' => $found && $found->user_id === $user->id ? $found->email : null,
            'error' => match (true) {
                $found === null => self::EXPIRED,
                $found->user_id !== $user->id => self::OTHER_ACCOUNT,
                default => null,
            },
            'action' => 'settings/account/email/' . $token,
        ]);
    }

    /**
     * Make the link's address the verified email of the signed-in account; for an email account it also becomes the
     * address it signs in with. The old verified address is told about the change.
     */
    public function confirm(Request $request, string $token): JsonResponse
    {
        $user = $this->user($request);
        $found = AccountToken::findUsable(AccountToken::EMAIL_CHANGE, $token);
        if ($found === null) {
            return response()->json(['message' => self::EXPIRED], 410);
        }
        if ($found->user_id !== $user->id) {
            return response()->json(['message' => self::OTHER_ACCOUNT], 403);
        }

        $oldEmail = $user->email_verified_at !== null ? $user->email : null;
        try {
            $email = DB::transaction(function () use ($user, $token): ?string {
                $consumed = AccountToken::consume(AccountToken::EMAIL_CHANGE, $token);
                if ($consumed === null) {
                    return null;
                }
                $values = ['email' => $consumed->email, 'email_verified_at' => now()];
                if ($user->auth_provider === User::EMAIL) {
                    // The unique (auth_provider, auth_subject) index refuses an address another email account signs in with
                    $values['auth_subject'] = $consumed->email;
                }
                $user->forceFill($values)->save();

                return $consumed->email;
            });
        } catch (UniqueConstraintViolationException) {
            return response()->json(['message' => self::TAKEN], 409);
        }
        if ($email === null) {
            return response()->json(['message' => self::EXPIRED], 410);
        }

        if ($oldEmail !== null && $oldEmail !== $email) {
            Mail::to($oldEmail)->send(new EmailChanged($email));
        }

        return response()->json(['redirect' => url('settings/account')]);
    }

    /**
     * Whether the account's email is entered in the Account menu, not taken from an identity provider.
     */
    public static function editable(User $user): bool
    {
        return $user->auth_provider === User::LOCAL || $user->auth_provider === User::EMAIL;
    }

    protected function user(Request $request): User
    {
        $user = $request->user();
        if (!$user instanceof User) {
            abort(401);
        }

        return $user;
    }
}

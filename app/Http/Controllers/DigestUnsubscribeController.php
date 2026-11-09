<?php

namespace App\Http\Controllers;

use App\Config\AppSettings;
use App\Mail\MailUrl;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The unsubscribe link of a digest. It works without a session: the signature proves the link was sent to this
 * user. It never expires, so the link of an old digest still works.
 */
class DigestUnsubscribeController extends Controller
{
    public const string INVALID = 'This link is invalid.';
    public const string DONE = 'Your digest is turned off. You can turn it on again in the Digest menu.';

    /**
     * The link on APP_URL. The signature covers the path and query only, so it doesn't depend on the host.
     */
    public static function url(User $user): string
    {
        return MailUrl::to(URL::signedRoute('digest.unsubscribe', ['user' => $user->id], absolute: false));
    }

    /**
     * The confirmation page. Opening the link changes nothing, so link scanners don't unsubscribe anyone.
     */
    public function show(Request $request, int $user): Response
    {
        $valid = $this->user($request, $user) !== null;

        return Inertia::render('EmailLink', [
            'purpose' => 'digest_unsubscribe',
            'action' => $valid ? 'digest/unsubscribe/' . $user . '?' . $request->getQueryString() : null,
            'error' => $valid ? null : self::INVALID,
        ]);
    }

    /**
     * Turn the digest off: the page's button, or a mail client's one-click POST (RFC 8058). Exempt from the CSRF
     * check, since a mail client has no token; the signature takes its place.
     */
    public function unsubscribe(Request $request, int $user): JsonResponse
    {
        $found = $this->user($request, $user);
        if ($found === null) {
            return response()->json(['message' => self::INVALID], 403);
        }

        (new AppSettings($found))->save(['digest_enabled' => '0']);

        return response()->json(['message' => self::DONE]);
    }

    protected function user(Request $request, int $id): ?User
    {
        return $request->hasValidRelativeSignature() ? User::query()->find($id) : null;
    }
}

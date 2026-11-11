<?php

namespace App\Http\Controllers;

use App\Mail\MailUrl;
use App\Models\Digest;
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
    public const string GONE = 'This digest no longer exists.';
    public const string DONE = 'Your digest is turned off. You can turn it on again in the Digest menu.';
    public const string DONE_ALL = 'Your digests are turned off. You can turn them on again in the Digest menu.';

    /**
     * The link on APP_URL, for one digest, or without one for every digest of the user (the links of mails sent
     * before digests had names). The signature covers the path and query only, so it doesn't depend on the host,
     * and the digest id can't be changed without breaking it.
     */
    public static function url(User $user, ?Digest $digest = null): string
    {
        $parameters = ['user' => $user->id] + ($digest === null ? [] : ['digest' => $digest->id]);

        return MailUrl::to(URL::signedRoute('digest.unsubscribe', $parameters, absolute: false));
    }

    /**
     * The confirmation page. Opening the link changes nothing, so link scanners don't unsubscribe anyone.
     */
    public function show(Request $request, int $user, ?int $digest = null): Response
    {
        $found = $this->user($request, $user);
        $target = $found !== null && $digest !== null ? $found->digests()->whereKey($digest)->first() : null;
        $error = match (true) {
            $found === null => self::INVALID,
            $digest !== null && $target === null => self::GONE,
            default => null,
        };

        return Inertia::render('EmailLink', [
            'purpose' => 'digest_unsubscribe',
            'subject' => $target?->name,
            'action' => $error === null ? 'digest/unsubscribe/' . $user . ($digest === null ? '' : '/' . $digest) . '?' . $request->getQueryString() : null,
            'error' => $error,
        ]);
    }

    /**
     * Turn the digest off: the page's button, or a mail client's one-click POST (RFC 8058). Exempt from the CSRF
     * check, since a mail client has no token; the signature takes its place.
     */
    public function unsubscribe(Request $request, int $user, ?int $digest = null): JsonResponse
    {
        $found = $this->user($request, $user);
        if ($found === null) {
            return response()->json(['message' => self::INVALID], 403);
        }

        $digests = $found->digests()->where('enabled', true);
        if ($digest !== null) {
            if (!$found->digests()->whereKey($digest)->exists()) {
                return response()->json(['message' => self::GONE], 404);
            }
            $digests->whereKey($digest);
        }
        // Switching off is a change of the switch, which a due time before it must not outlive
        $digests->update(['enabled' => false, 'schedule_saved_at' => now()]);

        return response()->json(['message' => $digest === null ? self::DONE_ALL : self::DONE]);
    }

    protected function user(Request $request, int $id): ?User
    {
        return $request->hasValidRelativeSignature() ? User::query()->find($id) : null;
    }
}

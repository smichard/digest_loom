<?php

namespace App\Auth;

use App\Billing\Billing;
use App\Billing\BillingException;
use App\Mail\AccountDeleted;
use App\Models\AccountToken;
use App\Models\Feed;
use App\Models\SignInCleanup;
use App\Models\User;
use App\Newsletter\NewsletterAuthorPicture;
use App\Newsletter\NewsletterHeaderImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes an account and everything it owns, for the user's own deletion and for an administrator's. A Paddle
 * subscription is cancelled first, with immediate effect; if that fails nothing is deleted. The foreign keys remove
 * its feeds list, stars, share list, settings, links and newsletter, including deliveries
 * not sent yet, whose queued jobs then find nothing to claim; feeds nobody follows any more are left to
 * rss:prune-unfollowed-feeds as when their last follower removes them. An OIDC account's identity is recorded for the
 * operator's sign-in cleanup at the provider. The account's verified address gets the deletion notice. Signing out the
 * current session is up to the caller.
 */
class AccountDeleter
{
    /**
     * @param (callable(): void)|null $alongside Runs in the deletion's transaction, e.g. to write the audit entry
     * @param string $deletedBy Who deletes: the user, or an administrator in the console
     * @throws BillingException When the subscription could not be cancelled; nothing is deleted then
     */
    public function delete(User $user, ?callable $alongside = null, string $deletedBy = SignInCleanup::BY_USER): void
    {
        // Before anything is deleted: when Paddle can't cancel, the account stays
        Billing::beforeAccountDeletion($user);

        $feedIds = $user->feeds()->pluck('feed_id')->all();
        // Only this user's copies: their file names start with the user ID
        $thumbnails = array_merge(
            $user->starredPosts()->where('thumbnail', 'like', 'starred/%')->pluck('thumbnail')->all(),
            $user->sharedPosts()->where('thumbnail', 'like', 'shared/%')->pluck('thumbnail')->all(),
            $user->newsletterItems()->where('thumbnail', 'like', 'newsletter/%')->pluck('thumbnail')->all(),
        );
        $newsletter = $user->newsletter;
        $thumbnails = array_merge($thumbnails, NewsletterHeaderImage::paths($newsletter?->header_image, $newsletter?->header_image_ext, (int) $newsletter?->header_image_width));
        $thumbnails = array_merge($thumbnails, NewsletterAuthorPicture::paths($user->author_picture, $user->author_picture_ext));
        $notify = config('mail.configured') && $user->email !== null && $user->email_verified_at !== null ? $user->email : null;

        DB::transaction(function () use ($user, $feedIds, $alongside, $deletedBy): void {
            // The only trace an OIDC seat leaves, read before the account and its identity are gone
            if ($user->auth_provider === User::OIDC) {
                SignInCleanup::forUser($user, $deletedBy);
            }
            if ($alongside !== null) {
                $alongside();
            }
            $user->delete();
            Feed::markUnfollowed($feedIds);
        });

        Storage::disk('public')->delete($thumbnails);
        // The editions' header images, including those only sent editions still show
        if ($newsletter !== null) {
            Storage::disk('public')->deleteDirectory(NewsletterHeaderImage::EDITION_FOLDER . '/' . $newsletter->public_id);
        }
        if ($notify !== null) {
            Mail::to($notify)->send(new AccountDeleted($user->name));
        }
    }
}

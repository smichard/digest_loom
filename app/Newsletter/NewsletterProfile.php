<?php

namespace App\Newsletter;

use App\Config\PublicStorage;
use App\Models\Newsletter;
use App\Models\User;

/**
 * A user's newsletter name, introduction and archive toggle. Names are free text and need not be unique; the
 * newsletter's ID is made when it is first saved and never changes.
 */
final class NewsletterProfile
{
    /**
     * Create the newsletter on the first save, update it afterwards.
     */
    public static function save(User $user, string $name, string $introduction, bool $archivePublic, ?string $archiveLayout = null): void
    {
        $values = [
            'name' => $name,
            'introduction' => $introduction,
            'archive_public' => $archivePublic,
        ];
        // Left as it is when a save doesn't name a layout
        if ($archiveLayout !== null) {
            $values['archive_layout'] = $archiveLayout;
        }
        if ($user->newsletter === null) {
            $user->newsletter()->create($values);
        } else {
            $user->newsletter->update($values);
        }
        $user->unsetRelation('newsletter');
    }

    /**
     * The address of the largest stored header image, or null without one.
     */
    public static function headerImageUrl(Newsletter $newsletter): ?string
    {
        $paths = NewsletterHeaderImage::paths($newsletter->header_image, $newsletter->header_image_ext, (int) $newsletter->header_image_width);
        $path = end($paths) ?: null;

        return $path === null ? null : PublicStorage::bucketUrl($path) ?? asset('storage/' . $path);
    }

    /**
     * The author a page or mail shows, from the owner's account: the name, the LinkedIn profile address and the
     * picture's address (absolute for a mail), each null when not set. Null when none of them is set.
     * @return array{name: string|null, linkedin: string|null, picture: string|null}|null
     */
    public static function author(?User $user, bool $forMail = false): ?array
    {
        if ($user === null) {
            return null;
        }
        $author = [
            'name' => $user->author_name,
            'linkedin' => $user->author_linkedin,
            'picture' => $forMail ? NewsletterAuthorPicture::mailUrl($user) : NewsletterAuthorPicture::url($user),
        ];

        return array_filter($author, fn (?string $value) => $value !== null) === [] ? null : $author;
    }

    /**
     * The menu's view of the profile. The ID is null until the first save.
     * @return array{name: string, public_id: string|null, introduction: string, archive_public: bool, archive_layout: string, header_image: string|null}
     */
    public static function props(User $user): array
    {
        $newsletter = $user->newsletter;

        return [
            'name' => $newsletter->name ?? '',
            'public_id' => $newsletter?->public_id,
            'introduction' => $newsletter->introduction ?? '',
            'archive_public' => $newsletter->archive_public ?? false,
            'archive_layout' => $newsletter->archive_layout ?? Newsletter::LAYOUT_LIST,
            'header_image' => $newsletter === null ? null : self::headerImageUrl($newsletter),
        ];
    }
}

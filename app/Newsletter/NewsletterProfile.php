<?php

namespace App\Newsletter;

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
    public static function save(User $user, string $name, string $introduction, bool $archivePublic): void
    {
        $values = ['name' => $name, 'introduction' => $introduction, 'archive_public' => $archivePublic];
        if ($user->newsletter === null) {
            $user->newsletter()->create($values);
        } else {
            $user->newsletter->update($values);
        }
        $user->unsetRelation('newsletter');
    }

    /**
     * The menu's view of the profile. The ID is null until the first save.
     * @return array{name: string, public_id: string|null, introduction: string, archive_public: bool}
     */
    public static function props(User $user): array
    {
        $newsletter = $user->newsletter;

        return [
            'name' => $newsletter->name ?? '',
            'public_id' => $newsletter?->public_id,
            'introduction' => $newsletter->introduction ?? '',
            'archive_public' => $newsletter->archive_public ?? false,
        ];
    }
}

<?php

namespace App\Newsletter;

use App\Models\Newsletter;
use App\Models\NewsletterHandle;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * A user's newsletter name, introduction and archive toggle, and the claim of the handle that comes with the name.
 */
final class NewsletterProfile
{
    /**
     * Save the profile, claiming the name's handle. Answers why the name was refused, or null when it was saved.
     *
     * The unique index on handle decides who gets a handle, so two users claiming it at once leave one owner: the
     * claim removes only a retired row that no longer reserves it (or that this newsletter retired), retires the
     * current handle and inserts the new one, and an insert that meets the index rolls the whole save back.
     */
    public static function save(User $user, string $name, string $introduction, bool $archivePublic): ?string
    {
        $handle = NewsletterHandle::from($name);
        $refusal = NewsletterHandle::refusal($handle);
        if ($refusal !== null) {
            return $refusal;
        }
        $newsletter = $user->newsletter;

        try {
            DB::transaction(function () use ($user, $newsletter, $handle, $name, $introduction, $archivePublic) {
                $values = ['name' => $name, 'introduction' => $introduction, 'archive_public' => $archivePublic];
                if ($newsletter === null) {
                    $newsletter = $user->newsletter()->create($values);
                } else {
                    $newsletter->update($values);
                }
                if ($newsletter->currentHandle?->handle === $handle) {
                    return;
                }

                NewsletterHandle::query()
                    ->where('handle', $handle)
                    ->whereNotNull('retired_at')
                    ->where(fn ($query) => $query
                        ->where('retired_at', '<', now()->subDays(NewsletterHandle::RESERVED_DAYS))
                        ->orWhere('newsletter_id', $newsletter->id))
                    ->delete();
                $newsletter->handles()->whereNull('retired_at')->update(['retired_at' => now()]);
                $newsletter->handles()->create(['handle' => $handle]);
            });
        } catch (UniqueConstraintViolationException) {
            $user->unsetRelation('newsletter');

            return NewsletterHandle::TAKEN;
        }
        $user->unsetRelation('newsletter');

        return null;
    }

    /**
     * The menu's view of the profile. The handle is null until a name is saved.
     * @return array{name: string, handle: string|null, introduction: string, archive_public: bool}
     */
    public static function props(User $user): array
    {
        $newsletter = $user->newsletter;

        return [
            'name' => $newsletter->name ?? '',
            'handle' => $newsletter?->currentHandle?->handle,
            'introduction' => $newsletter->introduction ?? '',
            'archive_public' => $newsletter->archive_public ?? false,
        ];
    }
}

<?php

namespace App\Newsletter;

use App\Models\NewsletterEdition;
use App\Models\NewsletterTemplate;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * A user's newsletter: the current edition and the template values editions are rendered with.
 */
final class Newsletter
{
    /** The heading and subject of a newsletter without a name, which only the preview shows: sending needs a name */
    public const string UNNAMED = 'Newsletter';

    /**
     * The newsletter's name, which heads every edition and starts new subjects.
     */
    public static function name(User $user): string
    {
        // Queried, not the cached relation, so a profile saved meanwhile in the same request counts
        return $user->newsletter()->value('name') ?? self::UNNAMED;
    }

    /**
     * The user's one draft, created as the edition after the last one when there is none. Two requests that create
     * it at once meet the partial unique index, and the loser takes the winner's draft.
     */
    public static function current(User $user): NewsletterEdition
    {
        for ($attempt = 1; ; $attempt++) {
            $draft = $user->newsletterEditions()->where('status', NewsletterEdition::DRAFT)->first();
            if ($draft !== null) {
                return $draft;
            }

            try {
                return DB::transaction(function () use ($user): NewsletterEdition {
                    $number = (int) $user->newsletterEditions()->max('number') + 1;
                    $template = $user->newsletterTemplates()->first();

                    return $user->newsletterEditions()->create([
                        'number' => $number,
                        'status' => NewsletterEdition::DRAFT,
                        'subject' => self::name($user) . ' #' . $number,
                        'free_text' => '',
                        'template_id' => $template?->id,
                    ]);
                });
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt >= 3) {
                    throw $exception;
                }
            }
        }
    }

    /**
     * The template a draft uses: the chosen one, else the user's first, else the built-in Default. A deleted chosen
     * template has set template_id to null, so the edition falls back on its own.
     */
    public static function template(NewsletterEdition $edition): ?NewsletterTemplate
    {
        return $edition->template ?? $edition->user->newsletterTemplates()->first();
    }

    /**
     * The values a draft is rendered with.
     * @return array{name: string, header: string, footer: string, accent_color: string, layout: string}
     */
    public static function templateValues(NewsletterEdition $edition): array
    {
        return self::template($edition)?->values() ?? NewsletterTemplate::DEFAULT;
    }
}

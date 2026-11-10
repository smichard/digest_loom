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
                        'subject' => ($template?->title ?? NewsletterTemplate::DEFAULT['title']) . ' #' . $number,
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
     * @return array{name: string, title: string, header: string, footer: string, accent_color: string, layout: string}
     */
    public static function templateValues(NewsletterEdition $edition): array
    {
        return self::template($edition)?->values() ?? NewsletterTemplate::DEFAULT;
    }
}

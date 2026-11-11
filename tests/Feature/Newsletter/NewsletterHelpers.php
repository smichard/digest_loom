<?php

namespace Tests\Feature\Newsletter;

use App\Models\NewsletterEdition;
use App\Models\NewsletterRecipient;
use App\Models\NewsletterTemplate;
use App\Models\SharedPost;
use App\Models\User;
use App\Newsletter\Newsletter;

/**
 * Shared setup of the newsletter tests: an installation that offers newsletters, share list entries, templates,
 * recipients and editions marked sent without going through the send.
 */
trait NewsletterHelpers
{
    protected function enableNewsletters(): void
    {
        config(['newsletter.enabled' => true, 'mail.configured' => true, 'app.url' => 'https://news.example']);
    }

    /**
     * The archive path of the user's newsletter as it is now: /newsletter/<id>/<name>[/edition_<number>].
     */
    protected function archive(User $user, ?int $number = null, ?string $name = null): string
    {
        $newsletter = $user->newsletter()->firstOrFail();

        return '/newsletter/' . $newsletter->public_id . '/' . ($name ?? \App\Models\Newsletter::urlName($newsletter->name)) . ($number !== null ? '/edition_' . $number : '');
    }

    protected function sharePost(User $user, string $url, array $values = []): SharedPost
    {
        return $user->sharedPosts()->create([
            'url' => $url,
            'title' => $values['title'] ?? 'Post ' . $url,
            'description' => $values['description'] ?? 'About ' . $url,
            'published_at' => 0,
            'thumbnail' => $values['thumbnail'] ?? '',
            'source' => '',
            'feed' => ['name' => $values['feed'] ?? 'Example Feed'],
            'feeds' => [],
            'shared_at' => time(),
        ]);
    }

    protected function template(User $user, array $values = []): NewsletterTemplate
    {
        return $user->newsletterTemplates()->create([
            'position' => (int) $user->newsletterTemplates()->max('position') + 1,
            'name' => 'Weekly',
            'header' => 'Hello readers',
            'footer' => 'Imprint: Example GmbH',
            'accent_color' => '#ff0000',
            'layout' => NewsletterTemplate::LIST,
            ...$values,
        ]);
    }

    protected function recipient(User $user, string $email, string $status = NewsletterRecipient::CONFIRMED): NewsletterRecipient
    {
        return $user->newsletterRecipients()->create([
            'email' => $email,
            'status' => $status,
            'confirmed_at' => $status === NewsletterRecipient::CONFIRMED ? now() : null,
            'unsubscribed_at' => $status === NewsletterRecipient::UNSUBSCRIBED ? now() : null,
        ]);
    }

    /**
     * Freeze the current edition as sent, without rendering or deliveries.
     */
    protected function markSent(User $user): NewsletterEdition
    {
        $edition = Newsletter::current($user);
        $edition->update(['status' => NewsletterEdition::SENT, 'sent_at' => now(), 'snapshot' => ['template' => NewsletterTemplate::DEFAULT, 'items' => []], 'html' => '<p>sent</p>', 'text' => 'sent']);

        return $edition;
    }
}

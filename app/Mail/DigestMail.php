<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/**
 * One of a user's digests of new posts. SendDigestJob sends it right away (sendNow), so the delivery is only marked sent
 * once the mailer accepted it.
 */
class DigestMail extends AccountMail
{
    /**
     * @param string $name The digest's name, in the subject and heading
     * @param string $frequency "daily" or "weekly"
     * @param array<int, array{title: string, url: string|null, feed: string, date: string, description: string, links: array<int, array<string, mixed>>}> $items Newest first
     * @param int $more Posts of the period beyond the listed ones
     * @param string $unsubscribeUrl The signed link that turns the digest off
     * @param string|null $summary The AI overview, plain text
     */
    public function __construct(
        public string $name,
        public string $frequency,
        public array $items,
        public string $unsubscribeUrl,
        public int $more = 0,
        public ?string $summary = null,
    ) {
    }

    public function envelope(): Envelope
    {
        $count = count($this->items) + $this->more;

        return new Envelope(subject: config('app.name') . " — {$this->name}: {$count} new " . ($count === 1 ? 'post' : 'posts'));
    }

    /**
     * One-click unsubscribing in mail clients (RFC 2369 and RFC 8058)
     */
    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => "<{$this->unsubscribeUrl}>",
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.digest',
            text: 'mail.digest-text',
            with: [
                'appUrl' => MailUrl::to(''),
                'settingsUrl' => MailUrl::to('settings/digest'),
            ],
        );
    }
}

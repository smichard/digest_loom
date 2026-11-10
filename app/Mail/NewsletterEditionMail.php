<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/**
 * One recipient's message of a newsletter edition: the documents stored at send time with the recipient's own
 * unsubscribe link. SendNewsletterMessageJob sends it right away (sendNow), so the delivery is only marked sent once
 * the mailer accepted it. From is the installation's address, aligned with its SPF and DKIM, with the newsletter
 * title as name; replies go to the curator.
 */
class NewsletterEditionMail extends Mailable
{
    public function __construct(
        public string $subjectLine,
        public string $senderName,
        public string $curatorEmail,
        public string $htmlBody,
        public string $textBody,
        public string $unsubscribeUrl,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address((string) config('mail.from.address'), $this->senderName),
            replyTo: [new Address($this->curatorEmail)],
            subject: $this->subjectLine,
        );
    }

    /**
     * One-click unsubscribing in mail clients (RFC 2369 and RFC 8058), which bulk senders need at Gmail and Yahoo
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
        return new Content(htmlString: $this->htmlBody, text: 'mail.newsletter-plain', with: ['body' => $this->textBody]);
    }
}

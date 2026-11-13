<?php

namespace App\Mail;

use App\Newsletter\NewsletterRenderer;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Symfony\Component\Mime\Email;

/**
 * One recipient's message of a newsletter edition: the documents stored at send time with the recipient's own
 * unsubscribe link. SendNewsletterMessageJob sends it right away (sendNow), so the delivery is only marked sent once
 * the mailer accepted it. From is the newsletter's address (Newsletters::sender), with the newsletter name as name; the footer logo is embedded (cid:brand-symbol);
 * replies go to the curator.
 */
class NewsletterEditionMail extends Mailable
{
    public function __construct(
        public string $subjectLine,
        public Address $sender,
        public string $curatorEmail,
        public string $htmlBody,
        public string $textBody,
        public string $unsubscribeUrl,
    ) {
        // The footer logo is part of the message: the marker in the stored HTML becomes its content id
        $this->withSymfonyMessage(fn (Email $message) => $message->embedFromPath(NewsletterRenderer::symbolPath(), 'brand-symbol', 'image/png'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->sender,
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
        return new Content(htmlString: str_replace(NewsletterRenderer::BRAND_SYMBOL, 'cid:brand-symbol', $this->htmlBody), text: 'mail.newsletter-plain', with: ['body' => $this->textBody]);
    }
}

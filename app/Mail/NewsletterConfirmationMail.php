<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The double opt-in mail to a new newsletter recipient. Only the button on the linked page confirms, so mail
 * scanners that open the link don't.
 */
class NewsletterConfirmationMail extends AccountMail
{
    /**
     * @param string $sender The name of the user whose newsletter it is
     * @param string $title The newsletter title of the user's first template
     * @param string $url The confirmation link on APP_URL, built where the plain token exists
     */
    public function __construct(
        public string $sender,
        public string $title,
        public string $url,
        public int $days,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Confirm your subscription to {$this->title}");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.newsletter-confirmation', text: 'mail.newsletter-confirmation-text');
    }
}

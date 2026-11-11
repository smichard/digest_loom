<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Address;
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
     * @param string $title The newsletter name, or "Newsletter" while it has none
     * @param string $url The confirmation link on APP_URL, built where the plain token exists
     * @param Address|null $newsletterAddress The newsletter's address (Newsletters::sender), or null for the default sender while
     *   the newsletter has no name
     * @param string|null $signupPage The public page a visitor signed up on, or null when the owner added the address
     */
    public function __construct(
        public string $sender,
        public string $title,
        public string $url,
        public int $days,
        public ?Address $newsletterAddress = null,
        public ?string $signupPage = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(from: $this->newsletterAddress, subject: "Confirm your subscription to {$this->title}");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.newsletter-confirmation', text: 'mail.newsletter-confirmation-text');
    }
}

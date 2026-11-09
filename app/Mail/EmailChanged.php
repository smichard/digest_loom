<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent to the old, verified address once a change is confirmed. It has no link that undoes the change.
 */
class EmailChanged extends AccountMail
{
    public function __construct(
        public string $newEmail,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your email address was changed');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.email-changed',
            text: 'mail.email-changed-text',
        );
    }
}

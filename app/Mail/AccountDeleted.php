<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent to the verified address of an account after it was deleted. It holds the name only, not the user, whose
 * row no longer exists when the queue sends it.
 */
class AccountDeleted extends AccountMail
{
    /** An admin may delete a suspended account; its owner is still told */
    protected bool $toSuspended = true;

    public function __construct(
        public string $name,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your account was deleted');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.account-deleted',
            text: 'mail.account-deleted-text',
        );
    }
}

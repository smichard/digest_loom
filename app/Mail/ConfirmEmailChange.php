<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent to an address entered in the Account menu. Opening the link while signed in as the same account makes it
 * the account's verified email.
 */
class ConfirmEmailChange extends AccountMail
{
    public function __construct(
        public string $token,
        public string $email,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirm your email address');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.confirm-email-change',
            text: 'mail.confirm-email-change-text',
            with: ['url' => MailUrl::to('settings/account/email/' . $this->token)],
        );
    }
}

<?php

namespace App\Mail;

use App\Models\AccountToken;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The single-use sign-in link of an email account, or of the account its first use creates.
 */
class SignInLinkMail extends AccountMail
{
    /**
     * @param string $url The link on APP_URL, built in the request where the plain token exists
     */
    public function __construct(
        public string $url,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Sign in to ' . config('app.name'));
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.sign-in-link',
            text: 'mail.sign-in-link-text',
            with: ['url' => $this->url, 'minutes' => AccountToken::LIFETIME_MINUTES[AccountToken::SIGN_IN]],
        );
    }
}

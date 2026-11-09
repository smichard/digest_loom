<?php

namespace Tests\Fakes;

use App\Mail\AccountMail;
use App\Mail\MailUrl;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\View;

/**
 * An account email with a link that carries a token, for testing the shared base and layout before real mails exist.
 */
class TestAccountMail extends AccountMail
{
    public function __construct(
        public string $token,
    ) {
    }

    public static function registerViews(): void
    {
        View::addNamespace('test-mail', __DIR__ . '/views');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Test link');
    }

    public function content(): Content
    {
        return new Content(
            view: 'test-mail::test',
            text: 'test-mail::test-text',
            with: ['url' => MailUrl::to("test/{$this->token}")],
        );
    }
}

<?php

namespace Tests\Feature\Mail;

use App\Mail\MailUrl;
use App\Mail\SignInLinkMail;
use Tests\TestCase;

final class SignInLinkMailTest extends TestCase
{
    public function test_both_parts_carry_the_link_on_app_url_and_its_expiry(): void
    {
        config(['app.name' => 'DigestLoom', 'app.url' => 'https://digest.example']);
        $mail = new SignInLinkMail(MailUrl::to('auth/email/abc-123_token'));

        $mail->assertHasSubject('Sign in to DigestLoom')
            ->assertSeeInHtml('href="https://digest.example/auth/email/abc-123_token"', false)
            ->assertSeeInHtml('expires in 15 minutes')
            ->assertSeeInHtml('asked for a sign-in link for this address')
            ->assertSeeInText('https://digest.example/auth/email/abc-123_token')
            ->assertSeeInText('The link works once and expires in 15 minutes.')
            ->assertSeeInText("You're getting this email because someone asked for a sign-in link for this address.", false);
        $this->assertStringNotContainsString('<img', $mail->render());
    }
}

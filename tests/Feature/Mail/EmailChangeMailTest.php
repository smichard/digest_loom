<?php

namespace Tests\Feature\Mail;

use App\Mail\ConfirmEmailChange;
use App\Mail\EmailChanged;
use Tests\TestCase;

final class EmailChangeMailTest extends TestCase
{
    protected const string TOKEN = 'secret-token-0123456789abcdefghijklmnopq';

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.name' => 'DigestLoom', 'app.url' => 'https://digest.example/rss']);
    }

    public function test_confirmation_links_to_app_url_and_states_the_expiry(): void
    {
        $mail = new ConfirmEmailChange(self::TOKEN, 'hal@new.example');
        $html = $mail->render();

        $link = 'https://digest.example/rss/settings/account/email/' . self::TOKEN;
        $mail->assertHasSubject('Confirm your email address')
            ->assertSeeInHtml('href="' . $link . '"', false)
            ->assertSeeInHtml('hal@new.example')
            ->assertSeeInHtml('expires in 24 hours')
            ->assertSeeInText($link)
            ->assertSeeInText('hal@new.example')
            ->assertSeeInText('expires in 24 hours')
            ->assertSeeInText("You're getting this email because this address was entered in the Account menu of DigestLoom.", false);
        $this->assertStringNotContainsString('src="http', $html);
    }

    public function test_change_notice_names_the_new_address_and_has_no_link(): void
    {
        $mail = new EmailChanged('hal@new.example');
        $html = $mail->render();

        $mail->assertHasSubject('Your email address was changed')
            ->assertSeeInHtml('hal@new.example')
            ->assertSeeInText('The email address of your account is now hal@new.example.')
            ->assertSeeInText("You're getting this email because this was the email address of your account at DigestLoom.", false);
        // The brand header's "Get started" is the only link, and no link to the app either
        $this->assertSame(1, substr_count($html, '<a '));
        $this->assertStringNotContainsString('https://digest.example', $html);
        $mail->assertDontSeeInText('http');
    }
}

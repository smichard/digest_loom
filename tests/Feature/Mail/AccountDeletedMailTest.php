<?php

namespace Tests\Feature\Mail;

use App\Mail\AccountDeleted;
use Tests\TestCase;

final class AccountDeletedMailTest extends TestCase
{
    public function test_names_the_account_and_has_no_link(): void
    {
        config(['app.name' => 'DigestLoom', 'app.url' => 'https://digest.example']);
        $mail = new AccountDeleted('dana');
        $html = $mail->render();

        $mail->assertHasSubject('Your account was deleted')
            ->assertSeeInHtml('dana')
            ->assertSeeInText('Your account dana was deleted')
            ->assertSeeInText("You're getting this email because this was the email address of your account at DigestLoom.", false)
            ->assertDontSeeInText('http');
        // The brand header's "Get started" is the only link
        $this->assertSame(1, substr_count($html, '<a '));
        $this->assertStringContainsString('<a href="https://digestloom.app"', $html);
        $this->assertStringNotContainsString('src="http', $html);
    }
}

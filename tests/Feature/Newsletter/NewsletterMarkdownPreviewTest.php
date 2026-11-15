<?php

namespace Tests\Feature\Newsletter;

use App\Models\User;
use App\Newsletter\Newsletter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class NewsletterMarkdownPreviewTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        $this->user = $this->actingAsUser();
        Newsletter::current($this->user);
    }

    public function test_a_mail_field_is_rendered_with_the_mail_styles(): void
    {
        $this->postJson('/newsletter/markdown-preview', ['text' => 'A **bold** word', 'field' => 'primary'])
            ->assertOk()
            ->assertJsonPath('html', "<p style=\"margin: 0 0 12px;\">A <strong style=\"font-weight: bold;\">bold</strong> word</p>\n");
    }

    public function test_the_description_is_rendered_with_the_web_classes(): void
    {
        $this->postJson('/newsletter/markdown-preview', ['text' => 'A **bold** word', 'field' => 'description'])
            ->assertOk()
            ->assertJsonPath('html', "<p class=\"mt-3\">A <strong class=\"font-bold\">bold</strong> word</p>\n");
    }

    public function test_a_guest_is_refused(): void
    {
        auth()->logout();

        $this->postJson('/newsletter/markdown-preview', ['text' => 'A **bold** word', 'field' => 'primary'])->assertUnauthorized();
    }

    public function test_a_text_over_the_limit_is_refused(): void
    {
        $this->postJson('/newsletter/markdown-preview', ['text' => str_repeat('a', 5001), 'field' => 'primary'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['text' => 'The text can have at most 5000 characters.']);
    }

    public function test_an_unknown_field_is_refused(): void
    {
        $this->postJson('/newsletter/markdown-preview', ['text' => 'A word', 'field' => 'subject'])->assertUnprocessable();
    }
}

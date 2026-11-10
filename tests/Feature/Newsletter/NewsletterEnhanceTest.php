<?php

namespace Tests\Feature\Newsletter;

use App\Config\AppSettings;
use App\Models\User;
use App\Newsletter\Newsletter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class NewsletterEnhanceTest extends TestCase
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

    protected function setUpAi(): void
    {
        (new AppSettings($this->user))->save(['ai_provider' => 'openai', 'ai_model' => 'gpt-test', 'ai_api_key' => 'sk-1']);
    }

    public function test_enhance_saves_and_counts_one_generation(): void
    {
        $this->setUpAi();
        config(['limits.ai_generations_per_day' => 5]);
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => 'Hi all, here are the links of the week.']]]])]);

        $this->postJson('/newsletter/enhance', ['number' => 1, 'text' => 'hi all here are the links of the week'])
            ->assertOk()->assertJsonPath('free_text', 'Hi all, here are the links of the week.');

        $this->assertSame('Hi all, here are the links of the week.', Newsletter::current($this->user)->free_text);
        $this->assertSame(4, app(\App\Limits\Quota::class)->generationsLeft($this->user));
    }

    public function test_undo_saves_the_previous_text(): void
    {
        $this->putJson('/newsletter', ['number' => 1, 'subject' => 'S', 'free_text' => 'hi all here are the links of the week'])->assertNoContent();

        $this->assertSame('hi all here are the links of the week', Newsletter::current($this->user)->free_text);
    }

    public function test_empty_text_is_refused(): void
    {
        $this->postJson('/newsletter/enhance', ['number' => 1, 'text' => ''])->assertUnprocessable()->assertJsonValidationErrors('text');
    }

    public function test_provider_not_set_up_leaves_the_text(): void
    {
        $this->putJson('/newsletter', ['number' => 1, 'subject' => 'S', 'free_text' => 'mine']);

        $this->postJson('/newsletter/enhance', ['number' => 1, 'text' => 'mine'])
            ->assertUnprocessable()->assertJsonPath('message', 'Set up an AI provider in Settings → Social Media.');
        $this->assertSame('mine', Newsletter::current($this->user)->free_text);
    }

    public function test_provider_fails_or_limit_reached(): void
    {
        $this->setUpAi();
        config(['limits.ai_generations_per_day' => 1]);
        Http::fake(['*' => Http::response('{}', 503)]);

        $this->postJson('/newsletter/enhance', ['number' => 1, 'text' => 'mine'])->assertUnprocessable()->assertJsonPath('message', 'The AI provider returned an error (503).');
        $this->postJson('/newsletter/enhance', ['number' => 1, 'text' => 'mine'])->assertUnprocessable()->assertJsonPath('limit', 'ai_generations');
        $this->assertSame('', Newsletter::current($this->user)->free_text);
    }
}

<?php

namespace Tests\Feature\Newsletter;

use App\Config\AppSettings;
use App\Models\User;
use App\Net\SafeHttp;
use App\Newsletter\NewsletterTextEnhancer;
use App\Share\ShareTextException;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

final class NewsletterTextEnhancerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected const string USER_MESSAGE = "Text:\nhi all here are the links of the week\n\nLink titles:\n- Kernel 7.0 released\n- Rain tomorrow";

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    protected function configure(array $values): void
    {
        (new AppSettings($this->user))->save($values);
    }

    protected function enhance(): string
    {
        return app(NewsletterTextEnhancer::class)->enhance($this->user, 'hi all here are the links of the week', ['Kernel 7.0 released', 'Rain tomorrow']);
    }

    public function test_openai_compatible_request_with_the_built_in_prompt(): void
    {
        $this->configure(['ai_provider' => 'openai_compatible', 'ai_endpoint' => 'https://llm.example/v1', 'ai_model' => 'local-test', 'ai_api_key' => 'sk-1']);
        Http::fake(['https://llm.example/v1/chat/completions' => Http::response(['choices' => [['message' => ['content' => " Hi all, here are this week's links. \n"]]]])]);

        $this->assertSame("Hi all, here are this week's links.", $this->enhance());

        Http::assertSent(function (Request $request) {
            $this->assertSame('Bearer sk-1', $request->header('Authorization')[0]);
            $this->assertSame('local-test', $request['model']);
            $this->assertSame(['role' => 'system', 'content' => NewsletterTextEnhancer::SYSTEM_PROMPT], $request['messages'][0]);
            $this->assertSame(['role' => 'user', 'content' => self::USER_MESSAGE], $request['messages'][1]);
            return true;
        });
        $this->assertStringContainsString('Keep the language', NewsletterTextEnhancer::SYSTEM_PROMPT);
        $this->assertStringContainsString('Add no new links', NewsletterTextEnhancer::SYSTEM_PROMPT);
        $this->assertStringContainsString('Keep the Markdown formatting', NewsletterTextEnhancer::SYSTEM_PROMPT);
        $this->assertStringContainsString('Never add facts', NewsletterTextEnhancer::SYSTEM_PROMPT);
        $this->assertStringContainsString('roughly as long', NewsletterTextEnhancer::SYSTEM_PROMPT);
    }

    public function test_anthropic_request(): void
    {
        $this->configure(['ai_provider' => 'anthropic', 'ai_model' => 'claude-test', 'ai_api_key' => 'ant-1']);
        Http::fake(['https://api.anthropic.com/v1/messages' => Http::response(['content' => [['type' => 'text', 'text' => 'Better text']]])]);

        $this->assertSame('Better text', $this->enhance());

        Http::assertSent(function (Request $request) {
            $this->assertSame('ant-1', $request->header('x-api-key')[0]);
            $this->assertSame(NewsletterTextEnhancer::SYSTEM_PROMPT, $request['system']);
            $this->assertSame([['role' => 'user', 'content' => self::USER_MESSAGE]], $request['messages']);
            return true;
        });
    }

    public function test_without_links_only_the_text_is_sent(): void
    {
        $this->configure(['ai_provider' => 'openai', 'ai_model' => 'gpt-test', 'ai_api_key' => 'sk-1']);
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => 'Ok']]]])]);

        app(NewsletterTextEnhancer::class)->enhance($this->user, 'Just text', []);

        Http::assertSent(fn (Request $request) => $request['messages'][1]['content'] === "Text:\nJust text");
    }

    public function test_provider_error_is_a_short_message(): void
    {
        $this->configure(['ai_provider' => 'openai', 'ai_model' => 'gpt-test', 'ai_api_key' => 'sk-1']);
        Http::fake(['*' => Http::response('{"error":"down"}', 503)]);

        $this->expectExceptionObject(new ShareTextException('The AI provider returned an error (503).'));
        $this->enhance();
    }

    public function test_times_out_after_60_seconds_and_follows_no_redirects(): void
    {
        $this->configure(['ai_provider' => 'openai', 'ai_model' => 'gpt-test', 'ai_api_key' => 'sk-1']);
        $http = Mockery::mock(SafeHttp::class);
        $http->shouldReceive('post')->once()
            ->withArgs(fn (string $url, array $json, array $headers, int $maxBytes, int $timeout, bool $followRedirects) => $timeout === 60 && !$followRedirects)
            ->andReturn(new Response(new GuzzleResponse(200, [], (string) json_encode(['choices' => [['message' => ['content' => 'Ok']]]]))));
        $this->app->instance(SafeHttp::class, $http);

        $this->assertSame('Ok', $this->enhance());
    }
}

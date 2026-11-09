<?php

namespace Tests\Feature\Digest;

use App\Config\AppSettings;
use App\Digest\DigestSummaryGenerator;
use App\Models\User;
use App\Net\SafeHttp;
use App\Share\ShareTextException;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Illuminate\Http\Client\Response;
use Mockery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class DigestSummaryGeneratorTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected const array ITEMS = [
        ['title' => 'Kernel 7.0 released', 'feed' => 'Tech News', 'description' => 'What changed.', 'url' => 'https://example.com/k', 'date' => 'Mon 9 Nov, 06:30'],
        ['title' => 'Rain tomorrow', 'feed' => 'Weather', 'description' => '', 'url' => null, 'date' => 'Mon 9 Nov, 05:00'],
    ];

    protected const string USER_MESSAGE = "1. Title: Kernel 7.0 released\nFeed: Tech News\nDescription: What changed.\n\n2. Title: Rain tomorrow\nFeed: Weather\nDescription: ";

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    protected function configure(array $values): void
    {
        (new AppSettings($this->user))->save($values);
    }

    public function test_openai_compatible_request_with_the_built_in_prompt(): void
    {
        $this->configure(['ai_provider' => 'openai', 'ai_model' => 'gpt-test', 'ai_api_key' => 'sk-1']);
        Http::fake(['https://api.openai.com/v1/chat/completions' => Http::response(['choices' => [['message' => ['content' => " A new kernel and rain. \n"]]]])]);

        $this->assertSame('A new kernel and rain.', app(DigestSummaryGenerator::class)->generate($this->user, self::ITEMS));

        Http::assertSent(function (Request $request) {
            $this->assertSame('Bearer sk-1', $request->header('Authorization')[0]);
            $this->assertSame('gpt-test', $request['model']);
            $this->assertSame(['role' => 'system', 'content' => DigestSummaryGenerator::SYSTEM_PROMPT], $request['messages'][0]);
            $this->assertSame(['role' => 'user', 'content' => self::USER_MESSAGE], $request['messages'][1]);
            return true;
        });
        $this->assertStringContainsString('at most 120 words', DigestSummaryGenerator::SYSTEM_PROMPT);
        $this->assertStringContainsString('no Markdown, headings, bullet points, links, URLs or HTML', DigestSummaryGenerator::SYSTEM_PROMPT);
        $this->assertStringContainsString('Never add facts', DigestSummaryGenerator::SYSTEM_PROMPT);
    }

    public function test_anthropic_request(): void
    {
        $this->configure(['ai_provider' => 'anthropic', 'ai_model' => 'claude-test', 'ai_api_key' => 'ant-1']);
        Http::fake(['https://api.anthropic.com/v1/messages' => Http::response(['content' => [['type' => 'text', 'text' => 'Overview']]])]);

        $this->assertSame('Overview', app(DigestSummaryGenerator::class)->generate($this->user, self::ITEMS));

        Http::assertSent(function (Request $request) {
            $this->assertSame('ant-1', $request->header('x-api-key')[0]);
            $this->assertSame(DigestSummaryGenerator::SYSTEM_PROMPT, $request['system']);
            $this->assertSame([['role' => 'user', 'content' => self::USER_MESSAGE]], $request['messages']);
            return true;
        });
    }

    public function test_provider_error_is_a_short_message(): void
    {
        $this->configure(['ai_provider' => 'openai', 'ai_model' => 'gpt-test', 'ai_api_key' => 'sk-1']);
        Http::fake(['*' => Http::response('{"error":"down"}', 503)]);

        $this->expectExceptionObject(new ShareTextException('The AI provider returned an error (503).'));
        app(DigestSummaryGenerator::class)->generate($this->user, self::ITEMS);
    }

    public function test_times_out_after_30_seconds_and_follows_no_redirects(): void
    {
        $this->configure(['ai_provider' => 'openai', 'ai_model' => 'gpt-test', 'ai_api_key' => 'sk-1']);
        $http = Mockery::mock(SafeHttp::class);
        $http->shouldReceive('post')->once()
            ->withArgs(fn (string $url, array $json, array $headers, int $maxBytes, int $timeout, bool $followRedirects) => $timeout === 30 && !$followRedirects)
            ->andReturn(new Response(new GuzzleResponse(200, [], (string) json_encode(['choices' => [['message' => ['content' => 'Ok']]]]))));
        $this->app->instance(SafeHttp::class, $http);

        $this->assertSame('Ok', app(DigestSummaryGenerator::class)->generate($this->user, self::ITEMS));
    }
}

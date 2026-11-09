<?php

namespace Tests\Feature\Jobs;

use App\Config\AppSettings;
use App\Jobs\GenerateShareTextJob;
use App\Models\ShareText;
use App\Models\User;
use App\Share\Network;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

final class GenerateShareTextJobTest extends TestCase
{
    use RefreshDatabase;

    protected const string URL = 'https://example.com/article';

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    protected function makeEntry(array $overrides = [], ?User $user = null): ShareText
    {
        $post = ($user ?? $this->user)->sharedPosts()->create([
            'url' => self::URL,
            'title' => 'An article',
            'description' => 'About it',
            'feed' => ['name' => 'Tech News'],
            'feeds' => [],
            'shared_at' => time(),
        ]);

        return $post->texts()->create(array_merge(['network' => Network::LinkedIn, 'status' => ShareText::PENDING], $overrides));
    }

    protected function withKey(): void
    {
        (new AppSettings($this->user))->save(['ai_api_key' => 'sk-1']);
    }

    public function test_pending_entry_gets_the_generated_text(): void
    {
        $this->withKey();
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => 'Generated post']]]])]);
        $entry = $this->makeEntry();

        GenerateShareTextJob::dispatch($entry->id);

        $entry = ShareText::query()->first();
        $this->assertEquals('Generated post', $entry->text);
        $this->assertEquals(ShareText::READY, $entry->status);
        $this->assertNull($entry->error);
    }

    public function test_ready_entry_is_not_generated_again(): void
    {
        $this->withKey();
        Http::fake();
        $entry = $this->makeEntry(['status' => ShareText::READY, 'text' => 'Edited text']);

        GenerateShareTextJob::dispatch($entry->id);

        Http::assertNothingSent();
        $this->assertEquals('Edited text', ShareText::query()->first()->text);
    }

    public function test_removed_entry_is_not_generated(): void
    {
        $this->withKey();
        Http::fake();
        $entry = $this->makeEntry();
        $entry->sharedPost->delete();

        GenerateShareTextJob::dispatch($entry->id);

        Http::assertNothingSent();
        $this->assertEquals(0, ShareText::query()->count());
    }

    public function test_rejected_key_marks_the_entry_failed(): void
    {
        $this->withKey();
        Http::fake(['*' => Http::response([], 401)]);
        $entry = $this->makeEntry();

        GenerateShareTextJob::dispatch($entry->id);

        $entry = ShareText::query()->first();
        $this->assertEquals(ShareText::FAILED, $entry->status);
        $this->assertStringContainsString('rejected the API key', $entry->error);
        $this->assertNull($entry->text);
    }

    public function test_missing_setup_marks_the_entry_failed(): void
    {
        $entry = $this->makeEntry();

        GenerateShareTextJob::dispatch($entry->id);

        $entry = ShareText::query()->first();
        $this->assertEquals(ShareText::FAILED, $entry->status);
        $this->assertEquals('Set up an AI provider in Settings → Social Media.', $entry->error);
    }

    public function test_failed_hook_marks_a_pending_entry_failed(): void
    {
        $entry = $this->makeEntry();

        (new GenerateShareTextJob($entry->id))->failed(new RuntimeException('Timed out'));

        $entry = ShareText::query()->first();
        $this->assertEquals(ShareText::FAILED, $entry->status);
        $this->assertEquals('The text could not be generated.', $entry->error);
    }

    public function test_each_entry_uses_its_owners_provider_and_key(): void
    {
        $other = User::factory()->create();
        (new AppSettings($this->user))->save(['ai_provider' => 'openai', 'ai_api_key' => 'sk-a']);
        (new AppSettings($other))->save(['ai_provider' => 'anthropic', 'ai_api_key' => 'sk-ant-b']);
        Http::fake([
            'https://api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => 'From OpenAI']]]]),
            'https://api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => 'From Anthropic']]]),
        ]);
        $mine = $this->makeEntry();
        $theirs = $this->makeEntry([], $other);

        GenerateShareTextJob::dispatch($mine->id);
        GenerateShareTextJob::dispatch($theirs->id);

        $this->assertEquals('From OpenAI', $mine->fresh()->text);
        $this->assertEquals('From Anthropic', $theirs->fresh()->text);
        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://api.openai.com/')
            && $request->header('Authorization') === ['Bearer sk-a']);
        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://api.anthropic.com/')
            && $request->header('x-api-key') === ['sk-ant-b']);
        Http::assertSentCount(2);
    }

    public function test_owner_without_a_key_does_not_use_another_users_key(): void
    {
        $this->withKey();
        Http::fake();
        $other = User::factory()->create();
        $entry = $this->makeEntry([], $other);

        GenerateShareTextJob::dispatch($entry->id);

        Http::assertNothingSent();
        $entry->refresh();
        $this->assertEquals(ShareText::FAILED, $entry->status);
        $this->assertEquals('Set up an AI provider in Settings → Social Media.', $entry->error);
    }

    public function test_text_uses_its_networks_instructions(): void
    {
        $this->withKey();
        (new AppSettings($this->user))->save(['ai_system_prompt' => 'LinkedIn style.', 'ai_system_prompt_threads' => 'Threads style.']);
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => 'Short post']]]])]);
        $entry = $this->makeEntry(['network' => Network::Threads]);

        GenerateShareTextJob::dispatch($entry->id);

        $this->assertEquals('Short post', $entry->fresh()->text);
        Http::assertSent(fn (Request $request) => $request['messages'][0] === ['role' => 'system', 'content' => 'Threads style.']);
    }
}

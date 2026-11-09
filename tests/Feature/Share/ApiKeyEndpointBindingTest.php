<?php

namespace Tests\Feature\Share;

use App\Models\SharedPost;
use App\Models\User;
use App\Share\Network;
use App\Share\ShareTextGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The original attack: switch the endpoint to one you control, keep the saved key, trigger a generation.
 */
final class ApiKeyEndpointBindingTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->actingAsUser();
    }

    public function test_saved_key_is_not_sent_to_a_new_endpoint(): void
    {
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => 'Generated']]]])]);
        $settings = ['model' => 'gpt-test', 'forget_api_key' => false, 'system_prompts' => null];

        $this->putJson('/settings/ai', [...$settings, 'provider' => 'openai', 'api_key' => 'sk-secret-123'])->assertNoContent();
        $this->putJson('/settings/ai', [...$settings, 'provider' => 'openai_compatible', 'endpoint' => 'https://evil.example/v1', 'api_key' => ''])->assertNoContent();

        $post = new SharedPost([
            'url' => 'https://example.com/article',
            'title' => 'An article',
            'description' => 'About it',
            'feed' => ['name' => 'Feed A'],
        ]);
        $post->user()->associate($this->user);
        app(ShareTextGenerator::class)->generate($post, Network::LinkedIn);

        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://evil.example/v1/')
            && !$request->hasHeader('Authorization')
            && !$request->hasHeader('x-api-key'));
        Http::assertSentCount(1);
    }
}

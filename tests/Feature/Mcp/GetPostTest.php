<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Tools\GetPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class GetPostTest extends TestCase
{
    use InteractsWithReader;
    use RefreshDatabase;

    public function test_a_post_of_the_user(): void
    {
        $user = User::factory()->create();
        $post = $this->postIn($this->feedFor($user, 'News', ['world']), ['title' => 'Headline', 'source' => 'Reporter', 'published_at' => 1_794_000_000]);
        $this->star($user, $post);

        $this->callTool($user, GetPost::class, ['id' => $post->id])->assertOk()
            ->assertStructuredContentPaths([
                'id' => $post->id, 'title' => 'Headline', 'url' => $post->url, 'feed' => 'News', 'tags' => ['world'],
                'source' => 'Reporter', 'starred' => true, 'in_share_list' => false,
            ]);
    }

    public function test_the_description_is_plain_text_cut_at_2000_characters(): void
    {
        $user = User::factory()->create();
        $post = $this->postIn($this->feedFor($user, 'News'), ['description' => '<p>Fish &amp; <b>chips</b></p><style>x{}</style>' . str_repeat('word ', 1000)]);

        $this->callTool($user, GetPost::class, ['id' => $post->id])->assertStructuredContent(
            fn ($json) => $json->where('description', fn ($text) => mb_strlen($text) === 2000 && str_starts_with($text, 'Fish & chips') && !str_contains($text, '<'))->etc()
        );
    }

    public function test_the_share_list_flag_follows_the_plan_and_the_list(): void
    {
        $user = $this->pro();
        $post = $this->postIn($this->feedFor($user, 'News'));
        $this->star($user, $post);
        $user->sharedPosts()->create(['url' => $post->url, 'title' => 'T', 'description' => '', 'published_at' => 1, 'thumbnail' => '', 'source' => '', 'feed' => [], 'feeds' => [], 'shared_at' => time()]);

        $this->callTool($user, GetPost::class, ['id' => $post->id])->assertStructuredContentPath('in_share_list', true);
    }

    public function test_another_users_post_is_not_found(): void
    {
        $user = User::factory()->create();
        $theirs = $this->postIn($this->feedFor(User::factory()->create(), 'Theirs'));

        $this->callTool($user, GetPost::class, ['id' => $theirs->id])->assertHasErrors(['NOT_FOUND'])->assertDontSee($theirs->title);
        $this->callTool($user, GetPost::class, ['id' => 987654])->assertHasErrors(['NOT_FOUND']);
    }

    public function test_no_request_leaves_the_server(): void
    {
        Http::preventStrayRequests();
        Http::fake();
        $user = User::factory()->create();
        $post = $this->postIn($this->feedFor($user, 'News'));

        $this->callTool($user, GetPost::class, ['id' => $post->id])->assertOk();

        Http::assertNothingSent();
    }
}

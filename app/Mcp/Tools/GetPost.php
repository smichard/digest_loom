<?php

namespace App\Mcp\Tools;

use App\Billing\Entitlements;
use App\Config\ConfiguredFeed;
use App\Mcp\Failure;
use App\Mcp\Text;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_post')]
#[Description('Get one post by ID with its stored description as plain text (up to 2000 characters) and whether it is starred and in the share list. It does not fetch the article or write a summary.')]
#[IsReadOnly]
class GetPost extends ReaderTool
{
    public const int DESCRIPTION_LENGTH = 2000;

    public function handle(Request $request): Response|ResponseFactory
    {
        $id = $request->validate(['id' => ['required', 'integer', 'min:1']])['id'];

        $posts = $this->posts();
        $post = $posts->find([(int) $id])->first();
        if (!$post) {
            return Failure::response(Failure::NOT_FOUND, "You have no post with ID {$id}.");
        }

        $user = $this->user();
        $feed = $posts->provider()->getAll()->getMappedById()[$post->feed_id];
        /** @var ConfiguredFeed $feed */
        $shared = Entitlements::for($user)->has('sharing') && $user->sharedPosts()->where('url', $post->url)->exists();

        return Response::structured([
            'id' => $post->id,
            'title' => $post->title,
            'url' => $post->url,
            'feed' => $feed->name,
            'tags' => array_map(fn (string $tag) => ltrim($tag, '#'), $feed->tags),
            'source' => $post->source,
            'published_at' => $posts->time((int) $post->published_at),
            'description' => Text::plain($post->description, self::DESCRIPTION_LENGTH),
            'starred' => $user->starredPosts()->where('url', $post->url)->exists(),
            'in_share_list' => $shared,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->min(1)->required()->description('Post ID from get_posts or search_posts.'),
        ];
    }
}

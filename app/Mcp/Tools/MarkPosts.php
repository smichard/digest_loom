<?php

namespace App\Mcp\Tools;

use App\Config\ConfiguredFeed;
use App\Limits\QuotaExceeded;
use App\Mcp\Failure;
use App\Models\Post;
use App\Stars\Stars;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('mark_posts')]
#[Description('Star or unstar posts by ID (up to 50), with a result for each. Starring a starred post or unstarring one that is not starred changes nothing. Stars have a limit that depends on the plan. Starred posts can be added to the share list.')]
#[IsIdempotent]
#[IsDestructive]
class MarkPosts extends ReaderTool
{
    public const int MAX_IDS = 50;

    public function handle(Request $request, Stars $stars): Response|ResponseFactory
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:' . self::MAX_IDS],
            'ids.*' => ['integer', 'min:1'],
            'action' => ['required', 'in:star,unstar'],
        ], [
            'action.in' => 'The accepted actions are star and unstar.',
            'action.required' => 'The accepted actions are star and unstar.',
        ]);

        $user = $this->user();
        $ids = array_values(array_unique(array_map('intval', $data['ids'])));
        $found = $this->posts()->find($ids);
        $feeds = $this->posts()->provider()->getAll()->getMappedById();
        $existing = $user->starredPosts()->whereIn('url', $found->pluck('url'))->pluck('url')->flip();

        $results = [];
        foreach ($ids as $id) {
            $post = $found[$id] ?? null;
            if (!$post) {
                $results[] = ['id' => $id, 'status' => Failure::NOT_FOUND];
            } elseif ($data['action'] === 'unstar') {
                $stars->unstar($user, $post->url);
                $results[] = ['id' => $id, 'status' => isset($existing[$post->url]) ? 'unstarred' : 'not_starred'];
            } elseif (isset($existing[$post->url])) {
                $results[] = ['id' => $id, 'status' => 'already_starred'];
            } else {
                try {
                    $stars->star($user, $this->snapshot($post, $feeds[$post->feed_id]), time());
                    $results[] = ['id' => $id, 'status' => 'starred'];
                } catch (QuotaExceeded $exception) {
                    $results[] = ['id' => $id, 'status' => Failure::LIMIT_REACHED, 'message' => $exception->getMessage()];
                }
            }
        }

        return Response::structured(['results' => $results]);
    }

    /**
     * What the web page sends when a post is starred, so a star made here looks the same.
     * @return array<string, mixed>
     */
    protected function snapshot(Post $post, ConfiguredFeed $feed): array
    {
        $summary = ['name' => $feed->name, 'color' => $feed->color, 'url' => $feed->url];

        return [
            'url' => $post->url,
            'title' => $post->title,
            'description' => $post->description,
            'published_at' => (int) $post->published_at,
            'thumbnail' => $post->thumbnail,
            'source' => $post->source,
            'feed' => $feed->jsonSerialize(),
            'feeds' => [$summary],
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'ids' => $schema->array()->items($schema->integer())->min(1)->max(self::MAX_IDS)->required()->description('Post IDs from get_posts or search_posts.'),
            'action' => $schema->string()->enum(['star', 'unstar'])->required(),
        ];
    }
}

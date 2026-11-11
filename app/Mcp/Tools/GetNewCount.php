<?php

namespace App\Mcp\Tools;

use App\Config\ConfiguredFeed;
use App\Mcp\DayExpression;
use App\Models\Post;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_new_count')]
#[Description('Count the posts that arrived in the user\'s feeds since a point in time (default 24 hours ago), in total and for the ten feeds with the most. This app has no read or unread state, so this is not an unread count: it counts what is new since the time you give. Without a tag it counts the feeds shown on the home page.')]
#[IsReadOnly]
class GetNewCount extends ReaderTool
{
    public const int TOP_FEEDS = 10;

    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate([
            'since' => ['nullable', 'string', 'max:60'],
            'tag' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $since = DayExpression::since($data['since'] ?? '24 hours ago', $this->timezone());
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['since' => $exception->getMessage()]);
        }

        $posts = $this->posts();
        $feeds = $posts->select(null, $data['tag'] ?? null, $posts->provider()->getVisible());
        if ($feeds instanceof ResponseFactory) {
            return $feeds;
        }

        $query = fn () => Post::query()->whereIn('feed_id', $feeds->getFeedIds())->where('created_at', '>', $since->utc());
        $byFeed = $feeds->getMappedById();
        $top = $query()->selectRaw('feed_id, count(*) as total')->groupBy('feed_id')->orderByDesc('total')->orderBy('feed_id')->limit(self::TOP_FEEDS)->get();

        return Response::structured([
            'since' => $since->setTimezone($this->timezone())->toIso8601String(),
            'tag' => ($data['tag'] ?? '') !== '' ? ltrim($data['tag'], '#') : null,
            'total' => $query()->count(),
            'feeds' => $top->map(fn (Post $row) => [
                'id' => (int) $row->feed_id,
                'name' => $byFeed[$row->feed_id] instanceof ConfiguredFeed ? $byFeed[$row->feed_id]->name : '',
                'count' => (int) $row->getAttribute('total'),
            ])->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'since' => $schema->string()->description('From when to count: "N hours ago", a day such as "yesterday" or "last friday" (its start), an ISO date or an ISO date-time. Default "24 hours ago".'),
            'tag' => $schema->string()->description('Only the feeds with this tag.'),
        ];
    }
}

<?php

namespace App\Mcp\Tools;

use App\Mcp\DayExpression;
use App\Mcp\UserPosts;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_posts')]
#[Description('List the posts of one day from the user\'s feeds, newest first, with a 200-character plain-text excerpt. Use get_post for more text. The day is read in the account time zone. Without a feed or tag it lists the feeds shown on the home page.')]
#[IsReadOnly]
class GetPosts extends ReaderTool
{
    public const int DEFAULT_LIMIT = 20;
    public const int MAX_LIMIT = 50;

    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate([
            'day' => ['nullable', 'string', 'max:50'],
            'feed' => ['nullable', 'string', 'max:2048'],
            'tag' => ['nullable', 'string', 'max:100'],
            'starred_only' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:' . self::MAX_LIMIT],
        ]);

        try {
            $start = DayExpression::parse($data['day'] ?? 'today', $this->timezone());
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['day' => $exception->getMessage()]);
        }

        $posts = $this->posts();
        $feeds = $posts->select($data['feed'] ?? null, $data['tag'] ?? null, $posts->provider()->getVisible());
        if ($feeds instanceof ResponseFactory) {
            return $feeds;
        }

        $day = UserPosts::between($start, $start->addDay());
        $starredOnly = (bool) ($data['starred_only'] ?? false);
        $starredUrls = $starredOnly ? $this->user()->starredPosts()->pluck('url')->all() : [];
        $condition = fn (Builder $query) => $day($starredOnly ? $query->whereIn('url', $starredUrls) : $query);

        $page = (int) ($data['page'] ?? 1);
        $limit = (int) ($data['limit'] ?? self::DEFAULT_LIMIT);
        $result = $posts->page($feeds, $condition, $page, $limit);

        return Response::structured([
            'day' => $start->toDateString(),
            'timezone' => $this->timezone(),
            'page' => $page,
            'limit' => $limit,
            'has_more' => $result['has_more'],
            'posts' => $result['posts'],
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'day' => $schema->string()->description('The day: an ISO date, "today", "yesterday", "N days ago" or "last friday". Default today.'),
            'feed' => $schema->string()->description('Only this feed, by name, ID or URL (see list_feeds).'),
            'tag' => $schema->string()->description('Only the feeds with this tag (see list_tags).'),
            'starred_only' => $schema->boolean()->description('Only posts the user has starred.'),
            'page' => $schema->integer()->min(1)->description('Page number, starting at 1.'),
            'limit' => $schema->integer()->min(1)->max(self::MAX_LIMIT)->description('Posts per page, default 20, at most 50.'),
        ];
    }
}

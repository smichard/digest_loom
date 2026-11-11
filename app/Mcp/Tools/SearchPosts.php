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

#[Name('search_posts')]
#[Description('Search the titles and descriptions of the posts of all the user\'s feeds for up to five words (each at least two characters, all of which must appear, in any case), newest first, optionally within a day range read in the account time zone. Results look like get_posts.')]
#[IsReadOnly]
class SearchPosts extends ReaderTool
{
    public const int MAX_WORDS = 5;
    public const int MIN_WORD_LENGTH = 2;

    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate([
            'query' => ['required', 'string', 'max:200'],
            'from' => ['nullable', 'string', 'max:50'],
            'to' => ['nullable', 'string', 'max:50'],
            'feed' => ['nullable', 'string', 'max:2048'],
            'tag' => ['nullable', 'string', 'max:100'],
            'starred_only' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:' . GetPosts::MAX_LIMIT],
        ]);

        $words = preg_split('/\s+/u', trim($data['query']), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($words === [] || count($words) > self::MAX_WORDS) {
            throw ValidationException::withMessages(['query' => 'Search for one to ' . self::MAX_WORDS . ' words.']);
        }
        foreach ($words as $word) {
            if (mb_strlen($word) < self::MIN_WORD_LENGTH) {
                throw ValidationException::withMessages(['query' => "Each word needs at least " . self::MIN_WORD_LENGTH . " characters, \"{$word}\" is too short."]);
            }
        }

        try {
            $start = ($data['from'] ?? '') !== '' ? DayExpression::parse($data['from'], $this->timezone()) : null;
            $end = ($data['to'] ?? '') !== '' ? DayExpression::parse($data['to'], $this->timezone())->addDay() : null;
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['range' => $exception->getMessage()]);
        }
        if ($start && $end && $start >= $end) {
            throw ValidationException::withMessages(['range' => '"from" must not be after "to".']);
        }

        $posts = $this->posts();
        $feeds = $posts->select($data['feed'] ?? null, $data['tag'] ?? null, $posts->provider()->getAll());
        if ($feeds instanceof ResponseFactory) {
            return $feeds;
        }

        $range = UserPosts::between($start, $end);
        $starredOnly = (bool) ($data['starred_only'] ?? false);
        $starredUrls = $starredOnly ? $this->user()->starredPosts()->pluck('url')->all() : [];
        $condition = function (Builder $query) use ($words, $range, $start, $end, $starredOnly, $starredUrls) {
            foreach ($words as $word) {
                $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $word) . '%';
                // lower() on both sides makes it case-insensitive on PostgreSQL too, as SQLite's LIKE is for ASCII
                $query->where(fn (Builder $where) => $where
                    ->whereRaw("lower(title) LIKE lower(?) ESCAPE '\\'", [$like])
                    ->orWhereRaw("lower(description) LIKE lower(?) ESCAPE '\\'", [$like]));
            }
            if ($start || $end) {
                $range($query);
            }
            if ($starredOnly) {
                $query->whereIn('url', $starredUrls);
            }
        };

        $page = (int) ($data['page'] ?? 1);
        $limit = (int) ($data['limit'] ?? GetPosts::DEFAULT_LIMIT);
        $result = $posts->page($feeds, $condition, $page, $limit);

        return Response::structured([
            'query' => implode(' ', $words),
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
            'query' => $schema->string()->required()->description('One to five words, each at least two characters; every word must appear in the title or description.'),
            'from' => $schema->string()->description('First day of the range: an ISO date, "yesterday", "N days ago" or "last friday".'),
            'to' => $schema->string()->description('Last day of the range, included. Same forms as "from".'),
            'feed' => $schema->string()->description('Only this feed, by name, ID or URL.'),
            'tag' => $schema->string()->description('Only the feeds with this tag.'),
            'starred_only' => $schema->boolean()->description('Only posts the user has starred.'),
            'page' => $schema->integer()->min(1)->description('Page number, starting at 1.'),
            'limit' => $schema->integer()->min(1)->max(GetPosts::MAX_LIMIT)->description('Posts per page, default 20, at most 50.'),
        ];
    }
}

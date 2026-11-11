<?php

namespace App\Mcp\Tools;

use App\Limits\Quota;
use App\Models\SharedPost;
use App\Models\ShareText;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_share_list')]
#[Description('List the posts in the share list, newest first, with the share ID (for remove_from_share_list), title, link, source, when it was added and for each network the status (pending, ready or failed) and the text written for it, up to 1000 characters. Needs a plan with the share list.')]
#[IsReadOnly]
class ListShareList extends ReaderTool
{
    public const int TEXT_LENGTH = 1000;

    public function handle(Request $request, Quota $quota): Response|ResponseFactory
    {
        $data = $request->validate([
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:' . GetPosts::MAX_LIMIT],
        ]);

        return $this->attempt(function () use ($data, $quota) {
            $user = $this->user();
            $quota->ensureFeature($user, 'sharing');

            $page = (int) ($data['page'] ?? 1);
            $limit = (int) ($data['limit'] ?? GetPosts::DEFAULT_LIMIT);
            $entries = $user->sharedPosts()->with('texts')->orderByDesc('shared_at')->orderByDesc('id')
                ->skip(($page - 1) * $limit)->take($limit + 1)->get();
            $posts = $this->posts();

            return Response::structured([
                'timezone' => $this->timezone(),
                'page' => $page,
                'limit' => $limit,
                'has_more' => $entries->count() > $limit,
                'total' => $user->sharedPosts()->count(),
                'entries' => $entries->take($limit)->map(fn (SharedPost $entry) => [
                    'share_id' => $entry->id,
                    'title' => $entry->title,
                    'link' => $entry->url,
                    'source' => $entry->source,
                    'added_at' => $posts->time($entry->shared_at),
                    'networks' => $entry->texts->map(fn (ShareText $text) => [
                        'network' => $text->network->value,
                        'status' => $text->status,
                        'text' => mb_substr((string) $text->text, 0, self::TEXT_LENGTH),
                    ])->values()->all(),
                ])->values()->all(),
            ]);
        });
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'page' => $schema->integer()->min(1)->description('Page number, starting at 1.'),
            'limit' => $schema->integer()->min(1)->max(GetPosts::MAX_LIMIT)->description('Entries per page, default 20, at most 50.'),
        ];
    }
}

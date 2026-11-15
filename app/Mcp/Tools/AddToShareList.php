<?php

namespace App\Mcp\Tools;

use App\Config\AppSettings;
use App\Limits\Quota;
use App\Limits\QuotaExceeded;
use App\Mcp\Failure;
use App\Share\AddResult;
use App\Share\SharedPosts;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('add_to_share_list')]
#[Description('Add starred posts (up to 50 IDs) to the share list, with a result for each. Needs a plan with the share list. Each post gets an AI-written text for every network selected in Settings → Social Networks, which uses the daily AI generations of the user. Posts must be starred first (mark_posts). Adding a post that is in the list changes nothing.')]
#[IsIdempotent]
#[IsDestructive(false)]
class AddToShareList extends ReaderTool
{
    public const int MAX_IDS = 50;

    public function handle(Request $request, SharedPosts $sharedPosts, Quota $quota, AppSettings $settings): Response|ResponseFactory
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:' . self::MAX_IDS],
            'ids.*' => ['integer', 'min:1'],
        ]);

        return $this->attempt(function () use ($data, $sharedPosts, $quota, $settings) {
            $user = $this->user();
            $quota->ensureFeature($user, 'sharing');

            $ids = array_values(array_unique(array_map('intval', $data['ids'])));
            $found = $this->posts()->find($ids);

            $results = [];
            foreach ($ids as $id) {
                $post = $found[$id] ?? null;
                if (!$post) {
                    $results[] = ['id' => $id, 'status' => Failure::NOT_FOUND];
                    continue;
                }
                try {
                    $results[] = ['id' => $id, 'status' => match ($sharedPosts->add($user, $post->url, $settings)) {
                        AddResult::Added => 'added',
                        AddResult::AlreadyShared => 'already_in_list',
                        AddResult::NotStarred => Failure::NOT_STARRED,
                    }];
                } catch (QuotaExceeded $exception) {
                    $results[] = ['id' => $id, 'status' => Failure::LIMIT_REACHED, 'message' => $exception->getMessage()];
                }
            }

            return Response::structured(['results' => $results, 'share_list_size' => $user->sharedPosts()->count()]);
        });
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'ids' => $schema->array()->items($schema->integer())->min(1)->max(self::MAX_IDS)->required()->description('IDs of starred posts.'),
        ];
    }
}

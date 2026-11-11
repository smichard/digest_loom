<?php

namespace App\Mcp\Tools;

use App\Limits\Quota;
use App\Mcp\Failure;
use App\Share\SharedPosts;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('remove_from_share_list')]
#[Description('Remove entries from the share list by share ID (from list_share_list, up to 50), with a result for each. The starred post stays starred. An ID that is not in the list gives NOT_FOUND and changes nothing. Needs a plan with the share list.')]
#[IsDestructive]
#[IsIdempotent]
class RemoveFromShareList extends ReaderTool
{
    public const int MAX_IDS = 50;

    public function handle(Request $request, SharedPosts $sharedPosts, Quota $quota): Response|ResponseFactory
    {
        $data = $request->validate([
            'share_ids' => ['required', 'array', 'min:1', 'max:' . self::MAX_IDS],
            'share_ids.*' => ['integer', 'min:1'],
        ]);

        return $this->attempt(function () use ($data, $sharedPosts, $quota) {
            $user = $this->user();
            $quota->ensureFeature($user, 'sharing');

            $ids = array_values(array_unique(array_map('intval', $data['share_ids'])));
            $entries = $user->sharedPosts()->whereIn('id', $ids)->get()->keyBy('id');

            $results = [];
            foreach ($ids as $id) {
                $entry = $entries[$id] ?? null;
                if ($entry) {
                    $sharedPosts->remove($user, $entry->url);
                }
                $results[] = ['share_id' => $id, 'status' => $entry ? 'removed' : Failure::NOT_FOUND];
            }

            return Response::structured(['results' => $results, 'share_list_size' => $user->sharedPosts()->count()]);
        });
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'share_ids' => $schema->array()->items($schema->integer())->min(1)->max(self::MAX_IDS)->required()->description('Share IDs from list_share_list.'),
        ];
    }
}

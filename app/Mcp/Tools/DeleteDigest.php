<?php

namespace App\Mcp\Tools;

use App\Mcp\Failure;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('delete_digest')]
#[Description('Delete one of the user\'s email digests by ID (from list_digests), together with its delivery history. It is not sent again. An ID that is not the user\'s gives NOT_FOUND. Works on every plan.')]
#[IsDestructive]
class DeleteDigest extends ReaderTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $id = $request->validate(['id' => ['required', 'integer', 'min:1']])['id'];

        $digest = $this->user()->digests()->find((int) $id);
        if (!$digest) {
            return Failure::response(Failure::NOT_FOUND, "You have no digest with ID {$id}. Use list_digests to see them.");
        }
        $name = $digest->name;
        $digest->delete();

        return Response::structured(['deleted' => ['id' => (int) $id, 'name' => $name]]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->min(1)->required()->description('Digest ID from list_digests.'),
        ];
    }
}

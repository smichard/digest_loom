<?php

namespace App\Mcp\Servers;

use App\Mcp\LoggedCallTool;
use App\Mcp\Tools\AddToShareList;
use App\Mcp\Tools\CreateDigest;
use App\Mcp\Tools\DeleteDigest;
use App\Mcp\Tools\GetNewCount;
use App\Mcp\Tools\GetPost;
use App\Mcp\Tools\GetPosts;
use App\Mcp\Tools\ListDigests;
use App\Mcp\Tools\ListFeeds;
use App\Mcp\Tools\ListShareList;
use App\Mcp\Tools\ListTags;
use App\Mcp\Tools\MarkPosts;
use App\Mcp\Tools\RemoveFromShareList;
use App\Mcp\Tools\SearchPosts;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Digest Loom')]
#[Version('1.0.0')]
#[Instructions('Read the signed-in user\'s feeds, star posts, manage their share list and digests. Posts are identified by the IDs the tools return.')]
class ReaderServer extends Server
{
    protected array $tools = [
        GetPosts::class,
        SearchPosts::class,
        GetPost::class,
        GetNewCount::class,
        ListFeeds::class,
        ListTags::class,
        MarkPosts::class,
        AddToShareList::class,
        ListShareList::class,
        RemoveFromShareList::class,
        ListDigests::class,
        CreateDigest::class,
        DeleteDigest::class,
    ];

    protected function boot(): void
    {
        $this->addMethod('tools/call', LoggedCallTool::class);
    }
}

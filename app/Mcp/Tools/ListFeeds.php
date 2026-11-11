<?php

namespace App\Mcp\Tools;

use App\Config\ConfiguredFeed;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_feeds')]
#[Description('List the feeds the user follows, in their order, with ID, name, URL, tags and whether the feed is hidden from the home page. The ID, name or URL can be used as the feed filter of get_posts, search_posts and get_new_count.')]
#[IsReadOnly]
class ListFeeds extends ReaderTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $feeds = array_map(fn (ConfiguredFeed $feed) => [
            'id' => $feed->feed->id,
            'name' => $feed->name,
            'url' => $feed->url,
            'tags' => array_map(fn (string $tag) => ltrim($tag, '#'), $feed->tags),
            'hidden' => $feed->hidden,
        ], iterator_to_array($this->posts()->provider()->getAll(), false));

        return Response::structured(['feeds' => $feeds, 'count' => count($feeds)]);
    }
}

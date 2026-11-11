<?php

namespace App\Mcp\Tools;

use App\Config\ConfiguredFeed;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_tags')]
#[Description('List the tags the user has put on their feeds, with the number of feeds that have each. A tag can be used as the tag filter of get_posts, search_posts and get_new_count.')]
#[IsReadOnly]
class ListTags extends ReaderTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $counts = [];
        $feeds = iterator_to_array($this->posts()->provider()->getAll(), false);
        foreach (array_merge(...array_map(fn (ConfiguredFeed $feed) => array_unique($feed->tags), $feeds)) as $tag) {
            $counts[ltrim($tag, '#')] = ($counts[ltrim($tag, '#')] ?? 0) + 1;
        }
        ksort($counts, SORT_NATURAL | SORT_FLAG_CASE);

        $tags = [];
        foreach ($counts as $tag => $feeds) {
            $tags[] = ['tag' => (string) $tag, 'feeds' => $feeds];
        }

        return Response::structured(['tags' => $tags, 'count' => count($tags)]);
    }
}

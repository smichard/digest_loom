<?php

namespace Tests;

use App\Models\Feed;
use App\Models\Post;
use App\Models\User;
use App\Models\UserFeed;
use Illuminate\Support\Facades\Auth;
use LogicException;

trait GeneratesTestData
{
    protected function generateStableTestData(): array
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            throw new LogicException('Stable feed data requires an authenticated user.');
        }

        $definitions = [
            ['url' => 'http://example.com/a.xml', 'name' => 'Feed A', 'color' => '#F00', 'tags' => ['Tech', 'News']],
            ['url' => 'http://example.com/b.xml', 'name' => 'Feed B', 'color' => '', 'tags' => ['Animals', 'News']],
            ['url' => 'http://example.com/c.xml', 'name' => 'Feed C', 'color' => '', 'tags' => ['testing']],
        ];

        $feeds = [];
        foreach ($definitions as $position => $definition) {
            $feed = Feed::factory()->create(['url' => $definition['url']]);
            UserFeed::factory()->for($user)->for($feed)->create([
                'name' => $definition['name'],
                'color' => $definition['color'],
                'tags' => $definition['tags'],
                'position' => $position,
            ]);
            $feeds[] = $feed;

            Post::factory(49)->create(['feed_id' => $feed->id]);
            Post::factory()->create([
                'title' => "Special title for feed {$feed->url}",
                'description' => "Special desc for feed {$feed->url}",
                'feed_id' => $feed->id,
            ]);
        }

        return ['feeds' => $feeds];
    }
}

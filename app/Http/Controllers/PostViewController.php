<?php

namespace App\Http\Controllers;

use App\Config\AppSettings;
use App\Config\ConfiguredFeedList;
use App\Config\ConfiguredFeedProvider;
use App\Models\User;
use App\Rss\PostProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class PostViewController extends Controller
{
    /**
     * Time filter options, mapped to their period in seconds.
     */
    protected const array SINCE_PERIODS = [
        '24h' => 86400,
        '7d' => 604800,
        '30d' => 2592000,
    ];

    public function __construct(
        protected PostProvider $postProvider,
    ) {
    }

    public function home(Request $request, ConfiguredFeedProvider $feedProvider, AppSettings $settings)
    {
        $displayFeeds = $feedProvider->getAll();
        $displayFeeds->reloadOutdatedFeeds();

        $postFeeds = $feedProvider->getVisible();

        return $this->renderPostsView($request, $displayFeeds, $postFeeds, $settings);
    }

    public function tag(Request $request, ConfiguredFeedProvider $feedProvider, AppSettings $settings, string $tag)
    {
        $feeds = $feedProvider->getForTag('#' . $tag);
        abort_if($feeds->isEmpty(), 404);
        $feeds->reloadOutdatedFeeds();

        return $this->renderPostsView($request, $feeds, $feeds, $settings, ['tag' => $tag]);
    }

    public function feed(Request $request, ConfiguredFeedProvider $feedProvider, AppSettings $settings, string $feed)
    {
        $feed = urldecode($feed);

        $feeds = $feedProvider->getAsList($feed);
        abort_if($feeds->isEmpty(), 404);
        $feeds->reloadOutdatedFeeds();

        return $this->renderPostsView($request, $feeds, $feeds, $settings, ['feed' => $feed]);
    }

    /**
     * Starred posts are stored copies, so they are listed even when the post or its feed is gone.
     */
    public function starred(ConfiguredFeedProvider $feedProvider, AppSettings $settings)
    {
        return Inertia::render('Posts', [
            'feeds' => $feedProvider->getAll(),
            'posts' => $this->currentUser()->starredPosts()->orderByDesc('starred_at')->orderByDesc('id')->get(),
            'hasMore' => false,
            'page' => 1,
            'search' => '',
            'since' => '',
            'tag' => '',
            'feed' => '',
            'starred' => true,
            'starredUrls' => $this->starredUrls(),
            'sharedUrls' => $this->sharedUrls(),
            'autoplay' => $settings->autoplaySeconds(),
            'user' => $this->userProps(),
        ]);
    }

    /**
     * The signed-in user, for the sidebar.
     * @return array{name: string|null}
     */
    protected function userProps(): array
    {
        $user = Auth::user();
        return ['name' => $user instanceof User ? $user->name : null];
    }

    /**
     * @return string[]
     */
    protected function starredUrls(): array
    {
        return $this->currentUser()->starredPosts()->pluck('url')->all();
    }

    /**
     * @return string[]
     */
    protected function sharedUrls(): array
    {
        return $this->currentUser()->sharedPosts()->pluck('url')->all();
    }

    protected function renderPostsView(Request $request, ConfiguredFeedList $displayFeeds, ConfiguredFeedList $postFeeds, AppSettings $settings, array $additionalData = [])
    {
        $page = max(intval($request->input('page')), 1);
        $query = $request->get('query', '');
        $since = $request->get('since', '');
        $since = is_string($since) && isset(self::SINCE_PERIODS[$since]) ? $since : '';
        $escapedQuery = str_replace(['%', '_', '\\'], ['\\%', '\\_', '\\\\'], $query);

        $subFilter = function (Builder $where) use ($query, $escapedQuery, $since) {
            if ($query) {
                $where->where(function (Builder $where) use ($escapedQuery) {
                    $where->where('title', 'like', '%' . $escapedQuery . '%')
                        ->orWhere('description', 'like', '%' . $escapedQuery . '%');
                });
            }

            if ($since) {
                $where->where('published_at', '>=', time() - self::SINCE_PERIODS[$since]);
            }
        };

        ['posts' => $posts, 'hasMore' => $hasMore] = $this->postProvider->getLatest(
            $postFeeds,
            100,
            $page,
            $subFilter
        );

        $coreData = [
            'feeds' => $displayFeeds,
            'posts' => $posts,
            'hasMore' => $hasMore,
            'page' => $page,
            'search' => $query,
            'since' => $since,
            'tag' => '',
            'feed' => '',
            'starredUrls' => $this->starredUrls(),
            'sharedUrls' => $this->sharedUrls(),
            'autoplay' => $settings->autoplaySeconds(),
            'user' => $this->userProps(),
        ];

        return Inertia::render('Posts', array_merge($coreData, $additionalData));
    }
}

<?php

namespace App\Http\Controllers;

use App\Billing\Entitlements;
use App\Config\AppSettings;
use App\Config\ConfiguredFeedList;
use App\Config\ConfiguredFeedProvider;
use App\Posts\CustomLinks;
use App\Rss\PostProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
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
        protected CustomLinks $customLinks,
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
        $posts = $this->currentUser()->starredPosts()->orderByDesc('starred_at')->orderByDesc('id')->get();

        return Inertia::render('Posts', [
            'feeds' => $feedProvider->getAll(),
            'posts' => $posts,
            'hasMore' => false,
            'page' => 1,
            'search' => '',
            'since' => '',
            'tag' => '',
            'feed' => '',
            'starred' => true,
            'starredUrls' => $this->starredUrls(),
            'sharedUrls' => $this->sharedUrls(),
            'customLinks' => $this->customLinks->mapForPosts($this->currentUser(), $posts->pluck('url')->all()),
            'autoplay' => $settings->autoplaySeconds(),
        ]);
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
        $user = $this->currentUser();
        return Entitlements::for($user)->has('sharing') ? $user->sharedPosts()->pluck('url')->all() : [];
    }

    protected function renderPostsView(Request $request, ConfiguredFeedList $displayFeeds, ConfiguredFeedList $postFeeds, AppSettings $settings, array $additionalData = [])
    {
        $page = max(intval($request->input('page')), 1);
        $query = $request->get('query', '');
        $query = is_string($query) ? $query : '';
        $since = $request->get('since', '');
        $since = is_string($since) && isset(self::SINCE_PERIODS[$since]) ? $since : '';
        $escapedQuery = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);

        $subFilter = function (Builder $where) use ($query, $escapedQuery, $since) {
            if ($query) {
                $where->where(function (Builder $where) use ($escapedQuery) {
                    // SQLite's LIKE only honours the backslash escapes with an explicit ESCAPE clause. lower() on both
                    // sides makes it case-insensitive on PostgreSQL too, as SQLite's LIKE is for ASCII.
                    $where->whereRaw("lower(title) LIKE lower(?) ESCAPE '\\'", ['%' . $escapedQuery . '%'])
                        ->orWhereRaw("lower(description) LIKE lower(?) ESCAPE '\\'", ['%' . $escapedQuery . '%']);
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
            'customLinks' => $this->customLinks->mapForPosts($this->currentUser(), $posts->pluck('url')->all()),
            'autoplay' => $settings->autoplaySeconds(),
        ];

        return Inertia::render('Posts', array_merge($coreData, $additionalData));
    }
}

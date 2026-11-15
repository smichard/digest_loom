<?php

namespace App\Http\Controllers;

use App\Billing\Entitlements;
use App\Config\PublicStorage;
use App\Favorites\StarredFeedItems;
use App\Mail\MailUrl;
use App\Models\FavoritesPage;
use App\Models\StarredPost;
use App\Newsletter\NewsletterProfile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * An account's public page of starred posts at /<id>/favorites and its optional public feed at /<id>/favorites.xml.
 * Both run without the session, are checked on every request and answer 404 for anything that isn't public: an unknown
 * ID, a page or feed whose own switch is off, a suspended account or a plan without the page. The two switches are
 * independent, so the feed can be public while the page is not. No account detail but the author
 * details from the Account menu is ever shown.
 */
class FavoritesPageController extends Controller
{
    protected const string CACHE = 'no-cache';
    protected const int DESCRIPTION_LENGTH = 200;
    protected const string TITLE = 'Recommended Reads';
    protected const int PAGE_WINDOW = 2;

    public function page(Request $request, string $id): Response
    {
        $page = $this->resolve($id);
        abort_unless($page->is_public, 404);
        $posts = $page->user->starredPosts()->orderByDesc('starred_at')->orderByDesc('id')
            ->paginate($page->perPage())->withPath((string) $page->url());
        abort_if($posts->currentPage() > 1 && $posts->isEmpty(), 404);

        return response()->view('newsletter.favorites', [
            'name' => self::TITLE,
            'image' => null,
            'meta' => [
                'title' => self::TITLE,
                'description' => 'Articles worth reading, picked by hand.',
                'canonical' => (string) $page->url() . ($posts->currentPage() > 1 ? '?page=' . $posts->currentPage() : ''),
                'type' => 'website',
            ],
            'author' => NewsletterProfile::author($page->user),
            'feedUrl' => $page->feed_public ? $page->feedUrl() : null,
            'layout' => $page->layout,
            'wide' => $page->layout === FavoritesPage::LAYOUT_GRID,
            'articles' => $posts->getCollection()->map(fn (StarredPost $post) => $this->article($post))->all(),
            'newer' => $posts->previousPageUrl(),
            'older' => $posts->nextPageUrl(),
            'pages' => $this->pageWindow($posts),
        ])->header('Cache-Control', self::CACHE);
    }

    public function feed(string $id): Response
    {
        $page = $this->resolve($id);
        abort_unless($page->feed_public, 404);

        return response()
            ->view('starred-feed', [
                'title' => config('app.name') . ' – Favorites',
                // RSS needs an HTML link: the page while it is public, otherwise the site's home
                'link' => $page->is_public ? $page->url() : MailUrl::to('/'),
                'selfUrl' => $page->feedUrl(),
                'items' => StarredFeedItems::for($page->user),
                'buildDate' => StarredFeedItems::buildDate($page->user),
            ])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8')
            ->header('Cache-Control', self::CACHE);
    }

    /**
     * The page row with this ID while its account isn't suspended and its plan includes the page. Anything else is 404, so
     * a hidden page reveals nothing; each endpoint then checks its own switch.
     */
    protected function resolve(string $id): FavoritesPage
    {
        $page = FavoritesPage::query()->with('user')->where('public_id', $id)->first();
        abort_if($page === null, 404);
        abort_unless(!$page->user->isSuspended() && Entitlements::for($page->user)->has('favorites_page'), 404);

        return $page;
    }

    /**
     * The page links of the navigator: the first and last page and the current one with two on each side, each as
     * number, url and whether it is current, and null for a gap.
     * @param LengthAwarePaginator<int, StarredPost> $posts
     * @return list<array{number: int, url: string, current: bool}|null>
     */
    protected function pageWindow(LengthAwarePaginator $posts): array
    {
        $current = $posts->currentPage();
        $last = $posts->lastPage();
        $numbers = array_unique([1, $last, ...range(max(1, $current - self::PAGE_WINDOW), min($last, $current + self::PAGE_WINDOW))]);
        sort($numbers);
        $window = [];
        $previous = 0;
        foreach ($numbers as $number) {
            if ($number > $previous + 1) {
                $window[] = null;
            }
            $window[] = ['number' => $number, 'url' => $posts->url($number), 'current' => $number === $current];
            $previous = $number;
        }

        return $window;
    }

    /**
     * What the page shows of a starred post.
     * @return array{title: string, url: string, source: string, starred_at: Carbon, description: string, picture: string|null}
     */
    protected function article(StarredPost $post): array
    {
        return [
            'title' => $post->title,
            'url' => $post->url,
            'source' => (string) ($post->feed['name'] ?? ''),
            'starred_at' => Carbon::createFromTimestamp($post->starred_at),
            'description' => Str::limit(trim((string) preg_replace('/\s+/u', ' ', $post->description)), self::DESCRIPTION_LENGTH, '…', true),
            'picture' => $post->thumbnail ? PublicStorage::bucketUrl($post->thumbnail) ?? asset('storage/' . $post->thumbnail) : null,
        ];
    }
}

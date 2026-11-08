<?php

namespace App\Rss;

use App\Models\Feed;
use App\Net\FetchException;
use App\Net\FetchFailure;
use App\Net\SafeHttp;
use Exception;
use Illuminate\Support\Facades\Log;

class FeedPostFetcher
{
    public function __construct(
        protected RssParser $rssParser,
        protected SafeHttp $http,
    ) {
    }

    public function fetchForFeed(Feed $feed): FeedFetchResult
    {
        try {
            $feedResponse = $this->http->get($feed->url, (int) config('fetch.max_feed_bytes'));
        } catch (FetchException $exception) {
            // Only the category is shown to users; the detail stays in the log
            return $this->failure($feed, $exception->getMessage(), $exception->detail);
        }

        if (!$feedResponse->successful()) {
            return $this->failure($feed, FetchFailure::HttpStatus->message($feedResponse->status()));
        }

        try {
            $posts = $this->rssParser->parseRssDataToPosts(trim($feedResponse->body()));
        } catch (Exception) {
            return $this->failure($feed, 'Invalid feed content');
        }

        return new FeedFetchResult($posts);
    }

    protected function failure(Feed $feed, string $reason, string $detail = ''): FeedFetchResult
    {
        Log::warning('Feed fetch failed', ['url' => $feed->url, 'reason' => $reason, 'detail' => $detail]);
        return new FeedFetchResult([], mb_substr($reason, 0, 250));
    }
}

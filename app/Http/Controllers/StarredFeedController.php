<?php

namespace App\Http\Controllers;

use App\Favorites\StarredFeedItems;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Publishes a user's starred posts as an RSS 2.0 feed, built fresh on every request.
 * Feed readers have no session, so the feed is only served with a user's secret feed token.
 */
class StarredFeedController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $token = $request->query('token');
        // 404 rather than 401, so the URL doesn't reveal that a feed exists; a suspended account's feed is gone too
        $user = is_string($token) && $token !== '' ? User::query()->where('feed_token', $token)->first() : null;
        if (!$user || $user->isSuspended()) {
            abort(404);
        }

        return response()
            ->view('starred-feed', [
                'title' => config('app.name') . ' – Starred',
                'selfUrl' => url('favorites') . '?' . http_build_query(['token' => $token]),
                'items' => StarredFeedItems::for($user),
                'buildDate' => StarredFeedItems::buildDate($user),
            ])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8')
            ->header('Cache-Control', 'no-cache');
    }
}

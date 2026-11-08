<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The Account menu's actions. The menu itself is rendered with the other settings menus.
 */
class AccountController extends Controller
{
    /**
     * Replace the feed token; the old /favorites URL stops working at once.
     */
    public function regenerateFeedToken(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->forceFill(['feed_token' => User::newFeedToken()])->save();

        return response()->json(['feed_url' => url('favorites') . '?' . http_build_query(['token' => $user->feed_token])]);
    }
}

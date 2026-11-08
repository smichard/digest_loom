<?php

namespace App\Http\Controllers;

use App\Config\ConfiguredFeedProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeedController extends Controller
{
    public function get(Request $request, ConfiguredFeedProvider $feedProvider): JsonResponse
    {
        $url = $request->input('url', '');
        $feed = $feedProvider->get($url);
        if (is_null($feed)) {
            return response()->json(null, 404);
        }

        return response()->json($feed);
    }
}

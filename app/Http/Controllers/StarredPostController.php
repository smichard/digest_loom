<?php

namespace App\Http\Controllers;

use App\Limits\QuotaExceeded;
use App\Stars\Stars;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Each user has their own stars, keyed by post URL.
 * The client sends a snapshot of the post so stars outlive pruned posts.
 */
class StarredPostController extends Controller
{
    public function __construct(
        protected Stars $stars,
    ) {
    }

    public function store(Request $request): Response
    {
        $snapshot = $request->validate($this->snapshotRules());
        $this->stars->star($this->currentUser(), $snapshot, time());

        return response()->noContent();
    }

    /**
     * Add the browser's stars from older versions. Stars beyond the star limit are skipped and counted.
     */
    public function import(Request $request): JsonResponse
    {
        $data = $request->validate(array_merge(
            ['posts' => ['required', 'array', 'max:5000']],
            $this->snapshotRules('posts.*.'),
        ));

        $skipped = 0;
        foreach ($data['posts'] as $snapshot) {
            try {
                $this->stars->star($this->currentUser(), $snapshot, intval($snapshot['starred_at'] ?? 0) ?: time());
            } catch (QuotaExceeded) {
                $skipped++;
            }
        }

        return response()->json(['skipped' => $skipped]);
    }

    public function destroy(Request $request): Response
    {
        $data = $request->validate(['url' => ['required', 'string', 'max:2048']]);

        $this->stars->unstar($this->currentUser(), $data['url']);

        return response()->noContent();
    }

    protected function snapshotRules(string $prefix = ''): array
    {
        return [
            $prefix . 'url' => ['required', 'string', 'max:2048', 'regex:/^https?:\/\//i'],
            $prefix . 'title' => ['required', 'string', 'max:1000'],
            $prefix . 'description' => ['nullable', 'string'],
            $prefix . 'published_at' => ['nullable', 'integer'],
            $prefix . 'starred_at' => ['nullable', 'integer'],
            $prefix . 'thumbnail' => ['nullable', 'string', 'max:250'],
            $prefix . 'source' => ['nullable', 'string', 'max:250'],
            $prefix . 'feed' => ['nullable', 'array'],
            $prefix . 'feeds' => ['nullable', 'array'],
        ];
    }
}

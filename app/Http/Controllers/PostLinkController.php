<?php

namespace App\Http\Controllers;

use App\Models\CustomLink;
use App\Models\User;
use App\Posts\CustomLinks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The user's own links on a post. Every response carries the post's current links, so the client
 * can replace its copy without reloading the page.
 */
class PostLinkController extends Controller
{
    public function __construct(
        protected CustomLinks $links,
    ) {
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'post_url' => ['required', 'string', 'max:2048'],
            'url' => ['required', 'string'],
            'label' => ['nullable', 'string'],
        ]);
        $user = $this->currentUser();

        if (!$this->links->postAvailableTo($user, $data['post_url'])) {
            throw ValidationException::withMessages(['post_url' => 'This post is no longer available.']);
        }
        $this->links->add($user, $data['post_url'], $data['url'], $data['label'] ?? null);

        return response()->json($this->payload($user, $data['post_url']));
    }

    public function update(Request $request, int $link): JsonResponse
    {
        $data = $request->validate([
            'url' => ['required', 'string'],
            'label' => ['nullable', 'string'],
        ]);
        $user = $this->currentUser();
        $customLink = $user->customLinks()->findOrFail($link);
        $this->links->update($customLink, $data['url'], $data['label'] ?? null);

        return response()->json($this->payload($user, $customLink->post_url));
    }

    public function destroy(int $link): JsonResponse
    {
        $user = $this->currentUser();
        $customLink = $user->customLinks()->findOrFail($link);
        $postUrl = $customLink->post_url;
        $customLink->delete();

        return response()->json($this->payload($user, $postUrl));
    }

    /**
     * @return array{post_url: string, links: list<array<string, mixed>>}
     */
    protected function payload(User $user, string $postUrl): array
    {
        return [
            'post_url' => $postUrl,
            'links' => $this->links->forPost($user, $postUrl)->map(fn (CustomLink $link): array => $link->toArray())->values()->all(),
        ];
    }
}

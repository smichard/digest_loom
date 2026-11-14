<?php

namespace App\Http\Controllers;

use App\Billing\Entitlements;
use App\Billing\Plan;
use App\Models\FavoritesPage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The Favorites menu's save: the independent switches of the public page and its feed, and the page's layout. The ID
 * the page and the feed share is made the first time either switch is turned on and never changes.
 */
class FavoritesSettingsController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $user = $this->currentUser();
        if (!Entitlements::for($user)->has('favorites_page')) {
            throw ValidationException::withMessages(['favorites_page' => Plan::favoritesPageMessage()]);
        }
        $data = $request->validate([
            'is_public' => ['required', 'boolean'],
            'feed_public' => ['required', 'boolean'],
            'layout' => ['required', 'string', Rule::in(FavoritesPage::LAYOUTS)],
        ], [
            'layout.in' => 'Choose a layout from the list.',
        ]);

        $page = $user->favoritesPage ?? new FavoritesPage(['user_id' => $user->id]);
        $page->fill([
            'is_public' => (bool) $data['is_public'],
            'feed_public' => (bool) $data['feed_public'],
            'layout' => $data['layout'],
        ])->save();
        if ($page->is_public || $page->feed_public) {
            $page->ensurePublicId();
        }
        $user->unsetRelation('favoritesPage');

        return response()->json(self::props($user));
    }

    /**
     * The Favorites menu's values. The page controls are replaced by an upgrade note on a plan without the page, while
     * the saved settings are kept and apply again after an upgrade.
     * @return array{available: bool, upgrade: string|null, is_public: bool, feed_public: bool, layout: string, layouts: list<string>, page_url: string|null, feed_url: string|null, personal_feed_url: string}
     */
    public static function props(User $user): array
    {
        $page = $user->favoritesPage;
        $available = Entitlements::for($user)->has('favorites_page');

        return [
            'available' => $available,
            'upgrade' => $available ? null : Plan::favoritesPageMessage(),
            'is_public' => $page->is_public ?? false,
            'feed_public' => $page->feed_public ?? false,
            'layout' => $page->layout ?? FavoritesPage::LAYOUT_LIST,
            'layouts' => FavoritesPage::LAYOUTS,
            // Each address only while its switch is saved on, so the menu never shows an address that answers 404
            'page_url' => $page?->is_public ? $page->url() : null,
            'feed_url' => $page?->feed_public ? $page->feedUrl() : null,
            // The secret token feed, which works whatever the page says and on every plan
            'personal_feed_url' => url('favorites') . '?' . http_build_query(['token' => $user->feed_token]),
        ];
    }
}

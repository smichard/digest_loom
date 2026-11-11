<?php

namespace Tests\Feature\Posts;

use App\Models\CustomLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CustomLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_links_are_found_by_user_and_post_hash_in_their_order(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $postUrl = 'https://example.com/read/1';
        $hash = sha1($postUrl);

        $second = $this->createLink($user, $postUrl, $hash, 'https://example.com/b', 'Second', 2);
        $first = $this->createLink($user, $postUrl, $hash, 'https://example.com/a', null, 1);
        $this->createLink($user, 'https://example.com/other', sha1('https://example.com/other'), 'https://example.com/c', null, 1);
        $this->createLink($other, $postUrl, $hash, 'https://example.com/d', null, 1);

        $links = $user->customLinks()->where('post_hash', $hash)->get();

        $this->assertSame([$first->id, $second->id], $links->pluck('id')->all());
        $this->assertSame($postUrl, $links->first()->post_url);
        $this->assertNull($links->first()->label);
        $this->assertSame(1, $links->first()->position);
    }

    public function test_internal_columns_are_not_serialized(): void
    {
        $user = User::factory()->create();
        $link = $this->createLink($user, 'https://example.com/read/1', sha1('https://example.com/read/1'), 'https://example.com/a', 'Archive', 1);

        $this->assertEqualsCanonicalizing(
            ['id', 'url', 'label', 'position'],
            array_keys($link->toArray()),
        );
    }

    public function test_deleting_a_user_deletes_their_links(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->createLink($user, 'https://example.com/read/1', sha1('https://example.com/read/1'), 'https://example.com/a', null, 1);
        $this->createLink($other, 'https://example.com/read/1', sha1('https://example.com/read/1'), 'https://example.com/b', null, 1);

        $user->delete();

        $this->assertSame(0, CustomLink::query()->where('user_id', $user->id)->count());
        $this->assertSame(1, CustomLink::query()->where('user_id', $other->id)->count());
    }

    private function createLink(User $user, string $postUrl, string $postHash, string $url, ?string $label, int $position): CustomLink
    {
        return $user->customLinks()->create([
            'post_url' => $postUrl,
            'post_hash' => $postHash,
            'url' => $url,
            'label' => $label,
            'position' => $position,
        ]);
    }
}

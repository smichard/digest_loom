<?php

namespace Tests\Feature\Newsletter;

use App\Http\Controllers\NewsletterController;
use App\Models\NewsletterItem;
use App\Models\SharedPost;
use App\Models\User;
use App\Newsletter\Newsletter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class NewsletterItemsTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        Storage::fake('public');
        $this->user = $this->actingAsUser();
    }

    protected function add(string $url): TestResponse
    {
        return $this->postJson('/newsletter/items', ['url' => $url]);
    }

    public function test_only_share_list_posts_can_be_added(): void
    {
        $this->add('https://example.com/unknown')->assertUnprocessable()->assertJsonPath('errors.url.0', NewsletterController::ONLY_SHARE_LIST);
        $this->assertSame(0, NewsletterItem::query()->count());
    }

    public function test_sent_before(): void
    {
        $this->sharePost($this->user, 'https://example.com/a');
        $this->markSent($this->user);
        $this->add('https://example.com/a')->assertNoContent();
        // Edition 1 is a sent edition without this link; edition 2 gets it and is sent
        $this->markSent($this->user);
        $edition3 = Newsletter::current($this->user);

        $this->add('https://example.com/a')->assertUnprocessable()->assertJsonPath('errors.url.0', 'Already sent in edition 2.');
        $this->assertSame(0, $edition3->items()->count());
    }

    public function test_adding_twice_leaves_one_item(): void
    {
        $this->sharePost($this->user, 'https://example.com/a');

        $this->add('https://example.com/a')->assertNoContent();
        $this->add('https://example.com/a')->assertNoContent();

        $this->assertSame(1, Newsletter::current($this->user)->items()->count());
    }

    public function test_removed_again(): void
    {
        $this->sharePost($this->user, 'https://example.com/a');
        $this->sharePost($this->user, 'https://example.com/b');
        $this->add('https://example.com/a');
        $this->add('https://example.com/b');

        $this->deleteJson('/newsletter/items', ['url' => 'https://example.com/a'])->assertNoContent();
        $this->add('https://example.com/a')->assertNoContent();

        $items = Newsletter::current($this->user)->items()->pluck('url')->all();
        // Removing and re-adding moves a link to the end
        $this->assertSame(['https://example.com/b', 'https://example.com/a'], $items);
    }

    public function test_other_users(): void
    {
        $other = User::factory()->create();
        $this->sharePost($other, 'https://example.com/a');
        $this->sharePost($this->user, 'https://example.com/a');
        $this->actingAs($other);
        $this->add('https://example.com/a')->assertNoContent();
        $this->markSent($other);

        $this->actingAs($this->user);
        $this->add('https://example.com/a')->assertNoContent();

        $this->assertSame(1, Newsletter::current($this->user)->items()->count());
    }

    public function test_other_users_items_cant_be_removed(): void
    {
        $other = User::factory()->create();
        $this->sharePost($other, 'https://example.com/a');
        $this->actingAs($other);
        $this->add('https://example.com/a');

        $this->actingAs($this->user);
        $this->deleteJson('/newsletter/items', ['url' => 'https://example.com/a'])->assertNotFound();
        $this->assertSame(1, $other->newsletterItems()->count());
    }

    public function test_items_of_a_sent_edition_cant_be_removed(): void
    {
        $this->sharePost($this->user, 'https://example.com/a');
        $this->add('https://example.com/a');
        $this->markSent($this->user);

        $this->deleteJson('/newsletter/items', ['url' => 'https://example.com/a'])->assertNotFound();
        $this->assertSame(1, $this->user->newsletterItems()->count());
    }

    public function test_order_and_content(): void
    {
        $this->sharePost($this->user, 'https://example.com/a', ['title' => 'Post A', 'feed' => 'Feed A', 'description' => str_repeat('d', 400)]);
        $this->sharePost($this->user, 'https://example.com/b', ['title' => 'Post B', 'feed' => 'Feed B']);
        $this->add('https://example.com/a');
        $this->add('https://example.com/b');

        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page
            ->where('edition.items.0.title', 'Post A')
            ->where('edition.items.0.feed_name', 'Feed A')
            ->where('edition.items.0.url', 'https://example.com/a')
            ->where('edition.items.0.description', fn (string $description) => mb_strlen($description) <= 303 && str_starts_with($description, 'ddd'))
            ->where('edition.items.1.title', 'Post B'));
    }

    public function test_removed_from_the_share_list(): void
    {
        Storage::disk('public')->put('shared/' . $this->user->id . '-abc.jpg', 'image');
        $this->sharePost($this->user, 'https://example.com/a', ['thumbnail' => 'shared/' . $this->user->id . '-abc.jpg']);
        $this->add('https://example.com/a');

        $this->deleteJson('/share', ['url' => 'https://example.com/a'])->assertNoContent();

        $item = Newsletter::current($this->user)->items()->sole();
        $this->assertSame('https://example.com/a', $item->url);
        $this->assertSame('newsletter/' . $this->user->id . '-' . sha1('https://example.com/a') . '.jpg', $item->thumbnail);
        Storage::disk('public')->assertExists($item->thumbnail);
    }

    public function test_removing_deletes_the_thumbnail_copy(): void
    {
        Storage::disk('public')->put('shared/' . $this->user->id . '-abc.png', 'image');
        $this->sharePost($this->user, 'https://example.com/a', ['thumbnail' => 'shared/' . $this->user->id . '-abc.png']);
        $this->add('https://example.com/a');
        $thumbnail = Newsletter::current($this->user)->items()->sole()->thumbnail;

        $this->deleteJson('/newsletter/items', ['url' => 'https://example.com/a'])->assertNoContent();

        Storage::disk('public')->assertMissing($thumbnail);
    }

    public function test_parallel_adds_leave_one_item(): void
    {
        $this->sharePost($this->user, 'https://example.com/a');
        $edition = Newsletter::current($this->user);
        // The other request's insert won the race after this one's lookup found nothing
        NewsletterItem::query()->create(['edition_id' => $edition->id, 'user_id' => $this->user->id, 'url' => 'https://example.com/a', 'title' => 'A', 'description' => '', 'position' => 1]);
        $controller = new class () extends NewsletterController {
            public function insertOnly(User $user, SharedPost $post): Response
            {
                return $this->insertItem($user, $post);
            }
        };

        $this->assertSame(204, $controller->insertOnly($this->user, $this->user->sharedPosts()->sole())->getStatusCode());
        $this->assertSame(1, $edition->items()->count());
    }
}

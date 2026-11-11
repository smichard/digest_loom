<?php

namespace Tests\Feature\Newsletter;

use App\Models\NewsletterEdition;
use App\Models\User;
use App\Newsletter\Newsletter;
use App\Newsletter\NewsletterProfile;
use App\Newsletter\NewsletterRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class NewsletterItemOrderTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        config(['mail.from.address' => 'news@installation.example']);
        Queue::fake();
        $this->user = $this->actingAsUser(User::factory()->create(['email' => 'curator@example.org', 'email_verified_at' => now()]));
        $this->template($this->user);
        NewsletterProfile::save($this->user, 'Order Weekly', '', true);
    }

    protected function add(string $letter): TestResponse
    {
        $url = $this->url($letter);
        $this->sharePost($this->user, $url, ['title' => 'Post ' . strtoupper($letter)]);

        return $this->postJson('/newsletter/items', ['url' => $url]);
    }

    protected function arrange(array $letters): TestResponse
    {
        return $this->putJson('/newsletter/items/order', ['urls' => array_map(fn (string $letter) => $this->url($letter), $letters)]);
    }

    protected function url(string $letter): string
    {
        return 'https://example.com/' . $letter;
    }

    /**
     * @return string[]
     */
    protected function titles(?NewsletterEdition $edition = null): array
    {
        return ($edition ?? Newsletter::current($this->user))->items()->pluck('title')->all();
    }

    /**
     * @return int[]
     */
    protected function positions(?NewsletterEdition $edition = null): array
    {
        return ($edition ?? Newsletter::current($this->user))->items()->pluck('position')->all();
    }

    public function test_the_arranged_order_is_stored_and_shown_after_a_reload(): void
    {
        foreach (['a', 'b', 'c'] as $letter) {
            $this->add($letter)->assertNoContent();
        }

        $this->arrange(['c', 'a', 'b'])->assertNoContent();

        $this->assertSame(['Post C', 'Post A', 'Post B'], $this->titles());
        $this->assertSame([1, 2, 3], $this->positions());

        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page
            ->where('edition.items.0.title', 'Post C')
            ->where('edition.items.1.title', 'Post A')
            ->where('edition.items.2.title', 'Post B'));
    }

    public function test_a_post_added_later_is_last(): void
    {
        foreach (['a', 'b', 'c'] as $letter) {
            $this->add($letter);
        }
        $this->arrange(['c', 'a', 'b'])->assertNoContent();

        $this->add('d')->assertNoContent();

        $this->assertSame(['Post C', 'Post A', 'Post B', 'Post D'], $this->titles());
        $this->assertSame([1, 2, 3, 4], $this->positions());
    }

    public function test_urls_that_are_not_in_the_edition_are_ignored(): void
    {
        foreach (['a', 'b'] as $letter) {
            $this->add($letter);
        }

        $this->arrange(['unknown', 'b', 'a'])->assertNoContent();

        $this->assertSame(['Post B', 'Post A'], $this->titles());
        $this->assertSame([1, 2], $this->positions());
    }

    public function test_a_post_the_list_does_not_name_keeps_its_place_at_the_end(): void
    {
        foreach (['a', 'b', 'c'] as $letter) {
            $this->add($letter);
        }

        $this->arrange(['c', 'a'])->assertNoContent();

        $this->assertSame(['Post C', 'Post A', 'Post B'], $this->titles());
        $this->assertSame([1, 2, 3], $this->positions());
    }

    public function test_a_duplicate_url_does_not_move_the_post_twice(): void
    {
        foreach (['a', 'b'] as $letter) {
            $this->add($letter);
        }

        $this->arrange(['b', 'b', 'a'])->assertNoContent();

        $this->assertSame(['Post B', 'Post A'], $this->titles());
        $this->assertSame([1, 2], $this->positions());
    }

    public function test_removing_a_post_leaves_the_others_in_their_order(): void
    {
        foreach (['a', 'b', 'c', 'd'] as $letter) {
            $this->add($letter);
        }
        $this->arrange(['d', 'c', 'b', 'a'])->assertNoContent();

        $this->deleteJson('/newsletter/items', ['url' => $this->url('b')])->assertNoContent();

        $this->assertSame(['Post D', 'Post C', 'Post A'], $this->titles());
    }

    public function test_a_sent_edition_is_not_arranged(): void
    {
        foreach (['a', 'b'] as $letter) {
            $this->add($letter);
        }
        $this->arrange(['b', 'a'])->assertNoContent();
        $sent = $this->markSent($this->user);
        $this->assertSame(['Post B', 'Post A'], $this->titles($sent));

        $this->arrange(['a', 'b'])->assertNoContent();

        $this->assertSame(['Post B', 'Post A'], $this->titles($sent));
        $draft = Newsletter::current($this->user);
        $this->assertNotSame($sent->id, $draft->id);
        $this->assertSame([], $this->titles($draft));
    }

    public function test_another_users_urls_change_nothing(): void
    {
        foreach (['a', 'b'] as $letter) {
            $this->add($letter);
        }
        $this->arrange(['b', 'a'])->assertNoContent();

        $other = User::factory()->create();
        $this->sharePost($other, 'https://example.com/theirs');
        $other->newsletterItems()->create([
            'edition_id' => Newsletter::current($other)->id,
            'url' => 'https://example.com/theirs',
            'title' => 'Theirs',
            'description' => '',
            'feed_name' => '',
            'position' => 1,
        ]);

        $this->putJson('/newsletter/items/order', ['urls' => ['https://example.com/theirs', $this->url('a')]])->assertNoContent();

        $this->assertSame(['Post A', 'Post B'], $this->titles());
        $this->assertSame(['Theirs'], $this->titles(Newsletter::current($other)));
    }

    public function test_the_list_is_validated(): void
    {
        $this->putJson('/newsletter/items/order', [])->assertStatus(422)->assertJsonValidationErrors('urls');
        $this->putJson('/newsletter/items/order', ['urls' => 'https://example.com/a'])->assertStatus(422)->assertJsonValidationErrors('urls');
        $this->putJson('/newsletter/items/order', ['urls' => [['nested']]])->assertStatus(422)->assertJsonValidationErrors('urls.0');
    }

    public function test_signing_in_is_required(): void
    {
        auth()->logout();

        $this->putJson('/newsletter/items/order', ['urls' => [$this->url('a')]])->assertUnauthorized();
    }

    public function test_the_preview_shows_the_arranged_order(): void
    {
        foreach (['a', 'b', 'c'] as $letter) {
            $this->add($letter);
        }
        $this->arrange(['c', 'a', 'b'])->assertNoContent();

        $html = $this->get('/newsletter/preview')->assertOk()->getContent();

        $positions = array_map(fn (string $title) => strpos($html, $title), ['Post C', 'Post A', 'Post B']);
        $this->assertNotFalse($positions[0]);
        $this->assertLessThan($positions[1], $positions[0]);
        $this->assertLessThan($positions[2], $positions[1]);
    }

    public function test_every_output_keeps_the_sent_order(): void
    {
        $this->recipient($this->user, 'reader@example.com');
        foreach (['a', 'b', 'c'] as $letter) {
            $this->add($letter);
        }
        $this->arrange(['c', 'a', 'b'])->assertNoContent();

        $this->postJson('/newsletter/send', ['edition_number' => 1])->assertOk();

        $sent = $this->user->newsletterEditions()->where('number', 1)->sole();
        $this->assertSame(NewsletterEdition::SENT, $sent->status);
        $this->assertOrder('Post C', 'Post A', 'Post B', (string) $sent->html);
        $this->assertOrder('Post C', 'Post A', 'Post B', (string) $sent->text);

        $viewOnline = $this->get('/newsletter/editions/1/view')->assertOk()->getContent();
        $this->assertOrder('Post C', 'Post A', 'Post B', $viewOnline);

        $public = $this->get($this->archive($this->user, 1))->assertOk()->getContent();
        $this->assertOrder('Post C', 'Post A', 'Post B', $public);

        // The next edition arranged differently leaves the sent one alone
        foreach (['d', 'e'] as $letter) {
            $this->add($letter);
        }
        $this->arrange(['e', 'd'])->assertNoContent();

        $this->assertOrder('Post C', 'Post A', 'Post B', (string) $sent->fresh()?->html);
        $this->assertSame('Post C', $sent->fresh()?->snapshot['items'][0]['title']);
        $this->assertSame(['Post E', 'Post D'], $this->titles());
    }

    protected function assertOrder(string $first, string $second, string $third, string $content): void
    {
        $positions = array_map(fn (string $title) => strpos($content, $title), [$first, $second, $third]);
        $this->assertNotFalse($positions[0], "{$first} is missing");
        $this->assertLessThan($positions[1], $positions[0]);
        $this->assertLessThan($positions[2], $positions[1]);
    }
}

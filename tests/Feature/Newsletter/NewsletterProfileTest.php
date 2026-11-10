<?php

namespace Tests\Feature\Newsletter;

use App\Models\NewsletterHandle;
use App\Models\User;
use App\Newsletter\NewsletterProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class NewsletterProfileTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        $this->user = $this->actingAsUser();
    }

    protected function save(string $name, array $values = []): \Illuminate\Testing\TestResponse
    {
        return $this->putJson('/settings/newsletter/profile', ['name' => $name, 'introduction' => '', 'archive_public' => false, ...$values]);
    }

    /**
     * @return string[] The user's handles, current first
     */
    protected function handles(User $user): array
    {
        return NewsletterHandle::query()->whereHas('newsletter', fn ($query) => $query->where('user_id', $user->id))
            ->orderByRaw('retired_at IS NOT NULL')->pluck('handle')->all();
    }

    public function test_handle_from_the_name(): void
    {
        $this->save('Running On Clouds', ['introduction' => 'Notes on the cloud.', 'archive_public' => true])
            ->assertOk()
            ->assertJson(['name' => 'Running On Clouds', 'handle' => 'running_on_clouds', 'introduction' => 'Notes on the cloud.', 'archive_public' => true]);

        $newsletter = $this->user->newsletter()->sole();
        $this->assertSame('Running On Clouds', $newsletter->name);
        $this->assertTrue($newsletter->archive_public);
        $this->assertSame(['running_on_clouds'], $this->handles($this->user));
    }

    public function test_saving_again_keeps_the_handle(): void
    {
        $this->save('Running On Clouds')->assertOk();
        $this->save('Running on clouds!', ['introduction' => 'Changed'])->assertOk();

        $this->assertSame('Running on clouds!', $this->user->newsletter()->sole()->name);
        $this->assertSame(['running_on_clouds'], $this->handles($this->user));
    }

    public function test_taken(): void
    {
        $other = User::factory()->create();
        $this->assertNull(NewsletterProfile::save($other, 'Running On Clouds', '', false));
        $this->save('Cloud Notes', ['introduction' => 'Mine'])->assertOk();

        $this->save('Running on clouds!', ['introduction' => 'Changed'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'This name is already taken.']);

        $newsletter = $this->user->newsletter()->sole();
        $this->assertSame('Cloud Notes', $newsletter->name);
        $this->assertSame('Mine', $newsletter->introduction);
        $this->assertSame(['cloud_notes'], $this->handles($this->user));
        $this->assertSame(['running_on_clouds'], $this->handles($other));
    }

    public function test_reserved_or_too_short(): void
    {
        config(['mail.from.address' => 'rss@example.org']);

        foreach (['Postmaster', 'Abuse', 'Admin', 'RSS', 'A!'] as $name) {
            $this->save($name)->assertUnprocessable()->assertJsonValidationErrors('name');
        }
        $this->save('Postmaster')->assertJsonValidationErrors(['name' => NewsletterHandle::UNUSABLE]);
        // Three characters of which only two make the handle
        $this->save('Ab!')->assertJsonValidationErrors(['name' => NewsletterHandle::TOO_SHORT]);
        $this->assertNull($this->user->newsletter()->first());
    }

    public function test_name_and_introduction_limits(): void
    {
        $this->save('ab')->assertJsonValidationErrors('name');
        $this->save(str_repeat('a', 61))->assertJsonValidationErrors('name');
        $this->save('Running On Clouds', ['introduction' => str_repeat('a', 2001)])->assertJsonValidationErrors('introduction');
        $this->assertNull($this->user->newsletter()->first());
    }

    public function test_rename(): void
    {
        $this->save('Running On Clouds')->assertOk();
        $this->save('Cloud Notes')->assertOk()->assertJson(['handle' => 'cloud_notes']);

        $this->assertSame(['cloud_notes', 'running_on_clouds'], $this->handles($this->user));
        $this->assertNotNull(NewsletterHandle::query()->where('handle', 'running_on_clouds')->value('retired_at'));

        $this->travel(89)->days();
        $other = User::factory()->create();
        $this->assertSame(NewsletterHandle::TAKEN, NewsletterProfile::save($other, 'Running On Clouds', '', false));
        $this->assertNull($other->newsletter()->first());
    }

    public function test_taking_it_back(): void
    {
        $this->save('Running On Clouds')->assertOk();
        $this->save('Cloud Notes')->assertOk();
        $this->travel(30)->days();

        $this->save('Running On Clouds')->assertOk()->assertJson(['handle' => 'running_on_clouds']);

        $this->assertSame(['running_on_clouds', 'cloud_notes'], $this->handles($this->user));
    }

    public function test_free_again_after_90_days(): void
    {
        $this->save('Running On Clouds')->assertOk();
        $this->save('Cloud Notes')->assertOk();
        $this->travel(91)->days();

        $other = User::factory()->create();
        $this->assertNull(NewsletterProfile::save($other, 'Running On Clouds', '', false));

        $this->assertSame(['running_on_clouds'], $this->handles($other));
        $this->assertSame(['cloud_notes'], $this->handles($this->user));
    }

    public function test_two_parallel_claims_leave_one_owner(): void
    {
        $other = User::factory()->create();
        $otherResult = 'not run';

        // Right before this request inserts the handle, another user's claim of the same handle gets in. A claim that
        // looked the handle up first and inserted without the index deciding would let both newsletters take it.
        DB::connection()->beforeExecuting(function (string $query) use ($other, &$otherResult) {
            if ($otherResult === 'not run' && str_starts_with($query, 'insert into "newsletter_handles"')) {
                $otherResult = null;
                $otherResult = NewsletterProfile::save($other, 'Running On Clouds', '', false);
                $this->assertSame(['running_on_clouds'], $this->handles($other));
            }
        });

        $this->assertSame(NewsletterHandle::TAKEN, NewsletterProfile::save($this->user, 'Running on clouds!', '', false));
        $this->assertNull($otherResult);
        $this->assertNull($this->user->newsletter()->first());
        // Both claims share the test's one connection, so this request's rollback undoes the other claim as well;
        // with two connections it stays committed. What matters is that this one was refused.
    }

    public function test_menu_props_before_a_name(): void
    {
        config(['newsletter.from_domain' => null, 'mail.from.address' => 'rss@example.org']);

        $this->get('/settings/newsletter')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('newsletter_menu.profile', ['name' => '', 'handle' => null, 'introduction' => '', 'archive_public' => false])
            ->where('newsletter_menu.addresses', ['from_domain' => null, 'from_address' => 'rss@example.org', 'archive_base' => 'https://news.example/n/']));
    }

    public function test_menu_props_after_saving(): void
    {
        config(['newsletter.from_domain' => 'News.Example.com']);
        $this->save('Running On Clouds', ['introduction' => 'Hello', 'archive_public' => true])->assertOk();

        $this->get('/settings/newsletter')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('newsletter_menu.profile', ['name' => 'Running On Clouds', 'handle' => 'running_on_clouds', 'introduction' => 'Hello', 'archive_public' => true])
            ->where('newsletter_menu.addresses.from_domain', 'news.example.com'));
    }

    public function test_turning_the_archive_off_keeps_the_published_states(): void
    {
        $this->save('Running On Clouds', ['archive_public' => true])->assertOk();
        $edition = $this->markSent($this->user);
        $edition->update(['published' => false]);

        $this->save('Running On Clouds', ['archive_public' => false])->assertOk();
        $this->save('Running On Clouds', ['archive_public' => true])->assertOk();

        $this->assertFalse($edition->fresh()->published);
    }
}

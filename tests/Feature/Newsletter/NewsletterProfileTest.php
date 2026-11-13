<?php

namespace Tests\Feature\Newsletter;

use App\Models\User;
use App\Newsletter\NewsletterProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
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

    public function test_the_first_save_creates_the_newsletter_with_its_id(): void
    {
        $response = $this->save('Running On Clouds', ['introduction' => 'Notes on the cloud.', 'archive_public' => true])
            ->assertOk()
            ->assertJson(['name' => 'Running On Clouds', 'introduction' => 'Notes on the cloud.', 'archive_public' => true]);

        $newsletter = $this->user->newsletter()->sole();
        $this->assertSame($newsletter->public_id, $response->json('public_id'));
        $this->assertMatchesRegularExpression('/^[a-z0-9]{12}$/', $newsletter->public_id);
        $this->assertSame('Running On Clouds', $newsletter->name);
        $this->assertTrue($newsletter->archive_public);
    }

    public function test_saving_again_updates_in_place_and_keeps_the_id(): void
    {
        $id = $this->save('Running On Clouds')->json('public_id');
        $this->save('Cloud Notes', ['introduction' => 'Changed'])->assertOk()->assertJson(['public_id' => $id, 'name' => 'Cloud Notes']);

        $this->assertSame(1, $this->user->newsletter()->count());
        $newsletter = $this->user->newsletter()->sole();
        $this->assertSame($id, $newsletter->public_id);
        $this->assertSame('Cloud Notes', $newsletter->name);
        $this->assertSame('Changed', $newsletter->introduction);
    }

    public function test_two_users_can_use_the_same_name(): void
    {
        $other = User::factory()->create();
        NewsletterProfile::save($other, 'Running On Clouds', '', false);

        $this->save('Running On Clouds')->assertOk();
        $this->save('running on clouds!')->assertOk();
        // Names that were reserved handles are just names now
        $this->save('Postmaster')->assertOk();

        $this->assertNotSame($other->newsletter()->sole()->public_id, $this->user->newsletter()->sole()->public_id);
        $this->assertSame('Running On Clouds', $other->newsletter()->sole()->name);
    }

    public function test_name_and_introduction_limits(): void
    {
        $this->save('ab')->assertJsonValidationErrors('name');
        $this->save(str_repeat('a', 61))->assertJsonValidationErrors('name');
        $this->save('Running On Clouds', ['introduction' => str_repeat('a', 1001)])->assertJsonValidationErrors(['introduction' => 'The description can have at most 1000 characters.']);
        $this->assertNull($this->user->newsletter()->first());
    }

    public function test_the_introduction_limit_is_1000_characters(): void
    {
        $this->save('Running On Clouds', ['introduction' => str_repeat('a', 1000)])->assertOk();
        $this->assertSame(1000, mb_strlen($this->user->newsletter()->sole()->introduction));
        $this->save('Running On Clouds', ['introduction' => ''])->assertOk();
        $this->assertSame('', $this->user->newsletter()->sole()->introduction);
    }

    public function test_an_unchanged_longer_introduction_survives_saves_but_cannot_grow(): void
    {
        $this->save('Running On Clouds')->assertOk();
        $long = str_repeat('a', 1500);
        $this->user->newsletter()->sole()->update(['introduction' => $long]);
        $this->user->unsetRelation('newsletter');

        $this->save('Cloud Notes', ['introduction' => $long])->assertOk();
        $this->assertSame($long, $this->user->newsletter()->sole()->introduction);
        $this->save('Cloud Notes', ['introduction' => $long . 'b'])->assertJsonValidationErrors('introduction');
        $this->assertSame($long, $this->user->newsletter()->sole()->introduction);
    }

    public function test_the_limits_themselves_are_fine(): void
    {
        $this->save('abc')->assertOk();
        $this->save(str_repeat('a', 60))->assertOk();
        $this->assertSame(60, mb_strlen($this->user->newsletter()->sole()->name));
    }

    public function test_rename_keeps_the_id(): void
    {
        $first = $this->save('Running On Clouds')->assertOk()->json('public_id');
        $second = $this->save('Cloud Notes')->assertOk()->json('public_id');

        $this->assertSame($first, $second);
        $this->assertSame($first, $this->user->newsletter()->sole()->public_id);
    }

    public function test_menu_props_before_a_name(): void
    {
        config(['newsletter.from_domain' => null, 'mail.from.address' => 'rss@example.org']);

        $this->get('/settings/newsletter')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('newsletter_menu.profile', ['name' => '', 'public_id' => null, 'introduction' => '', 'archive_public' => false, 'archive_layout' => 'list', 'header_image' => null, 'author_name' => '', 'author_linkedin' => '', 'author_picture' => null])
            ->where('newsletter_menu.addresses', ['from_domain' => null, 'from_address' => 'rss@example.org', 'archive_base' => 'https://news.example/newsletter/']));
    }

    public function test_menu_props_after_saving(): void
    {
        config(['newsletter.from_domain' => 'News.Example.com']);
        $id = $this->save('Running On Clouds', ['introduction' => 'Hello', 'archive_public' => true])->assertOk()->json('public_id');

        $this->get('/settings/newsletter')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('newsletter_menu.profile', ['name' => 'Running On Clouds', 'public_id' => $id, 'introduction' => 'Hello', 'archive_public' => true, 'archive_layout' => 'list', 'header_image' => null, 'author_name' => '', 'author_linkedin' => '', 'author_picture' => null])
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

    public function test_the_author_name_and_linkedin_profile_are_saved_and_cleared(): void
    {
        $this->save('Running On Clouds', ['author_name' => ' Jane Doe ', 'author_linkedin' => 'https://www.linkedin.com/in/jane-doe'])
            ->assertOk()
            ->assertJson(['author_name' => 'Jane Doe', 'author_linkedin' => 'https://www.linkedin.com/in/jane-doe']);

        $this->save('Running On Clouds', ['author_name' => '', 'author_linkedin' => '', 'author_picture' => null])
            ->assertOk()
            ->assertJson(['author_name' => '', 'author_linkedin' => '', 'author_picture' => null]);
        $newsletter = $this->user->newsletter()->sole();
        $this->assertNull($newsletter->author_name);
        $this->assertNull($newsletter->author_linkedin);
    }

    public function test_a_long_author_name_is_refused(): void
    {
        $this->save('Running On Clouds', ['author_name' => str_repeat('a', 61)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['author_name' => 'The name can have at most 60 characters.']);
        $this->assertNull($this->user->newsletter);
    }

    #[DataProvider('notLinkedinProfiles')]
    public function test_other_addresses_are_refused_as_linkedin_profile(string $address): void
    {
        $this->save('Running On Clouds', ['author_linkedin' => $address])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['author_linkedin' => 'Enter your LinkedIn profile address, like https://www.linkedin.com/in/your-name.']);
    }

    public function test_editions_layout_defaults_to_list_and_can_be_switched(): void
    {
        $this->save('Running On Clouds')->assertOk()->assertJson(['archive_layout' => 'list']);

        $this->save('Running On Clouds', ['archive_layout' => 'gallery'])->assertOk()->assertJson(['archive_layout' => 'gallery']);
        $this->assertSame('gallery', $this->user->fresh()->newsletter->archive_layout);

        // A save that doesn't name a layout keeps it
        $this->save('Running On Clouds')->assertOk()->assertJson(['archive_layout' => 'gallery']);
        $this->get('/settings/account/export')->assertOk()->assertJsonPath('newsletter.archive_layout', 'gallery');
    }

    public function test_editions_layout_refuses_other_values(): void
    {
        $this->save('Running On Clouds')->assertOk();

        $this->save('Running On Clouds', ['archive_layout' => 'grid'])->assertUnprocessable()->assertJsonValidationErrors('archive_layout');
        $this->assertSame('list', $this->user->fresh()->newsletter->archive_layout);
    }

    public function test_editions_layout_is_per_user(): void
    {
        $this->save('Running On Clouds', ['archive_layout' => 'gallery'])->assertOk();
        $other = User::factory()->create();
        $this->actingAs($other);
        $this->save('Other Clouds')->assertOk()->assertJson(['archive_layout' => 'list']);
        $this->assertSame('gallery', $this->user->fresh()->newsletter->archive_layout);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function notLinkedinProfiles(): array
    {
        return [
            'other site' => ['https://example.com/in/jane'],
            'look-alike host' => ['https://linkedin.com.evil.example/in/jane'],
            'script' => ['javascript:alert(1)'],
            'plain http' => ['http://www.linkedin.com/in/jane'],
            'company page' => ['https://www.linkedin.com/company/acme'],
        ];
    }
}

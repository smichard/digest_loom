<?php

namespace Tests\Feature\Newsletter;

use App\Http\Controllers\NewsletterController;
use App\Models\User;
use App\Newsletter\Newsletter;
use App\Newsletter\NewsletterProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class NewsletterSecondaryTextTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        Queue::fake();
        $this->user = $this->actingAsUser(User::factory()->create(['email_verified_at' => now()]));
        NewsletterProfile::save($this->user, 'Running On Clouds', '', true);
    }

    protected function save(array $values, ?int $number = null)
    {
        return $this->putJson('/newsletter', ['number' => $number ?? Newsletter::current($this->user)->number, 'subject' => 'S', 'free_text' => '', ...$values]);
    }

    public function test_it_is_saved_with_the_edition_and_shown_on_the_page(): void
    {
        $this->save(['secondary_text' => "See you\nsoon"])->assertNoContent();

        $this->assertSame("See you\nsoon", Newsletter::current($this->user)->secondary_text);
        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page->where('edition.secondary_text', "See you\nsoon"));
    }

    public function test_the_page_knows_whether_its_block_is_on(): void
    {
        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page->where('secondary_shown', false));

        $this->design($this->user, ['design_blocks' => ['links', 'closing']]);
        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page->where('secondary_shown', true));
    }

    public function test_the_limit_is_2000_characters(): void
    {
        $this->save(['secondary_text' => str_repeat('x', 2000)])->assertNoContent();
        $this->save(['secondary_text' => str_repeat('y', 2001)])->assertUnprocessable()
            ->assertJsonPath('errors.secondary_text.0', 'The secondary text can have at most 2000 characters.');

        $this->assertSame(str_repeat('x', 2000), Newsletter::current($this->user)->secondary_text);
    }

    public function test_a_save_without_the_field_keeps_the_text(): void
    {
        $this->save(['secondary_text' => 'Kept'])->assertNoContent();
        $this->save(['subject' => 'New subject'])->assertNoContent();

        $this->assertSame('Kept', Newsletter::current($this->user)->secondary_text);
    }

    public function test_a_sent_edition_is_refused(): void
    {
        $this->save(['secondary_text' => 'Before'])->assertNoContent();
        $sent = $this->markSent($this->user);

        $this->save(['secondary_text' => 'After'], $sent->number)
            ->assertJsonPath('errors.number.0', NewsletterController::ALREADY_SENT);

        $this->assertSame('Before', $sent->fresh()->secondary_text);
    }

    public function test_each_edition_has_its_own_text(): void
    {
        $this->save(['secondary_text' => 'Five'])->assertNoContent();
        $this->markSent($this->user);

        $this->assertNull(Newsletter::current($this->user)->secondary_text);
        $this->save(['secondary_text' => 'Six'])->assertNoContent();
        $this->assertSame('Five', $this->user->newsletterEditions()->where('number', 1)->value('secondary_text'));
    }

    public function test_the_mail_shows_it_while_the_block_is_on_and_keeps_it_while_off(): void
    {
        $this->save(['secondary_text' => '<b>SECOND</b>'])->assertNoContent();

        $this->design($this->user, ['design_blocks' => ['links', 'closing']]);
        $html = (string) $this->get('/newsletter/preview')->getContent();
        $this->assertStringContainsString('&lt;b&gt;SECOND&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>SECOND', $html);

        $this->design($this->user, ['design_blocks' => ['links']]);
        $this->assertStringNotContainsString('SECOND', (string) $this->get('/newsletter/preview')->getContent());
        $this->assertSame('<b>SECOND</b>', Newsletter::current($this->user)->secondary_text);
    }

    public function test_an_old_snapshot_without_it_still_renders(): void
    {
        $edition = $this->markSent($this->user);
        $edition->update(['snapshot' => ['design' => ['template' => 'list', 'blocks' => ['links', 'closing'], 'title' => 'T', 'tagline' => '', 'footer' => '', 'accent' => '#2563eb'], 'items' => []]]);

        $documents = app(\App\Newsletter\NewsletterRenderer::class)->render($edition, $edition->snapshot);

        $this->assertNotSame('', $documents['html']);
    }
}

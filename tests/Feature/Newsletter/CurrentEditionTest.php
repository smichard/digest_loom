<?php

namespace Tests\Feature\Newsletter;

use App\Http\Controllers\NewsletterController;
use App\Models\NewsletterEdition;
use App\Models\User;
use App\Newsletter\NewsletterProfile;
use App\Newsletter\Newsletter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class CurrentEditionTest extends TestCase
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

    public function test_first_visit(): void
    {
        NewsletterProfile::save($this->user, 'Links of the Week', '', false);

        $this->get('/newsletter')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Newsletter')
            ->where('edition.number', 1)
            ->where('edition.subject', 'Links of the Week #1')
            ->where('edition.free_text', '')
            ->where('edition.items', [])
            ->where('past', []));
    }

    public function test_before_a_name(): void
    {
        $this->get('/newsletter')->assertOk()->assertInertia(fn (Assert $page) => $page->where('edition.subject', 'Newsletter #1'));
    }

    public function test_after_sending(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->markSent($this->user);
        }

        $this->get('/newsletter')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('edition.number', 4)
            ->where('edition.items', [])
            ->where('past.0.number', 3)
            ->where('past.2.number', 1)
            ->has('past', 3));
    }

    public function test_edit_and_reload(): void
    {
        $this->get('/newsletter');

        $this->putJson('/newsletter', ['number' => 1, 'subject' => 'Issue one', 'free_text' => "Hi all\n\nLinks below"])->assertNoContent();

        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page
            ->where('edition.subject', 'Issue one')
            ->where('edition.free_text', "Hi all\n\nLinks below")
            ->missing('edition.template_id')
            ->missing('templates'));
    }

    public function test_the_page_says_whether_the_design_shows_the_body_text(): void
    {
        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page->where('body_shown', true));

        $this->design($this->user, ['design_blocks' => ['title', 'links']]);
        $this->putJson('/newsletter', ['number' => 1, 'subject' => 'S', 'free_text' => 'Kept'])->assertNoContent();

        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page
            ->where('body_shown', false)
            ->where('edition.free_text', 'Kept'));
        $this->assertStringNotContainsString('Kept', $this->get('/newsletter/preview')->getContent());
    }

    public function test_put_on_a_sent_edition_is_refused(): void
    {
        $sent = $this->markSent($this->user);

        $this->putJson('/newsletter', ['number' => $sent->number, 'subject' => 'Changed', 'free_text' => 'Changed'])
            ->assertUnprocessable()
            ->assertJsonPath('message', NewsletterController::ALREADY_SENT);

        $this->assertSame('Newsletter #1', $sent->fresh()->subject);
        $this->assertSame('', $sent->fresh()->free_text);
    }

    public function test_put_on_another_users_edition_is_not_found(): void
    {
        $other = User::factory()->create();
        $edition = Newsletter::current($other);
        Newsletter::current($this->user);

        $this->putJson('/newsletter', ['number' => $edition->number + 1, 'subject' => 'x'])->assertNotFound();
        $this->assertSame('Newsletter #1', $edition->fresh()->subject);
    }

    public function test_validation(): void
    {
        Newsletter::current($this->user);

        $this->putJson('/newsletter', [
            'number' => 1,
            'subject' => str_repeat('s', 201),
            'free_text' => str_repeat('f', 5001),
        ])->assertUnprocessable()->assertJsonValidationErrors(['subject', 'free_text']);
    }

    public function test_current_is_created_once(): void
    {
        $first = Newsletter::current($this->user);
        $second = Newsletter::current($this->user->fresh());

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, $this->user->newsletterEditions()->where('status', NewsletterEdition::DRAFT)->count());
    }
}

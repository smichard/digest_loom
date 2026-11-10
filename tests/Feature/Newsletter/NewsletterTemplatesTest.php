<?php

namespace Tests\Feature\Newsletter;

use App\Http\Controllers\NewsletterSettingsController;
use App\Models\NewsletterTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class NewsletterTemplatesTest extends TestCase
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

    protected function values(array $overrides = []): array
    {
        return [
            'name' => 'Weekly',
            'title' => 'The Weekly',
            'header' => 'Hello',
            'footer' => 'Imprint',
            'accent_color' => '#AABBCC',
            'layout' => 'cards',
            ...$overrides,
        ];
    }

    public function test_save_and_change_a_template(): void
    {
        $id = $this->putJson('/settings/newsletter/templates', $this->values())->assertOk()->json('id');

        $template = NewsletterTemplate::query()->findOrFail($id);
        $this->assertSame($this->user->id, $template->user_id);
        $this->assertSame('#aabbcc', $template->accent_color);
        $this->assertSame('cards', $template->layout);

        $this->putJson("/settings/newsletter/templates/{$id}", $this->values(['name' => 'Renamed', 'header' => null]))->assertOk();
        $this->assertSame('Renamed', $template->fresh()->name);
        $this->assertSame('', $template->fresh()->header);

        $this->get('/settings/newsletter')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('newsletter_menu.templates.0.name', 'Renamed')
            ->where('newsletter_menu.max_templates', 4));
    }

    public function test_fifth_template(): void
    {
        for ($i = 1; $i <= 4; $i++) {
            $this->putJson('/settings/newsletter/templates', $this->values(['name' => "T{$i}"]))->assertOk();
        }

        $this->putJson('/settings/newsletter/templates', $this->values(['name' => 'T5']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.template.0', NewsletterSettingsController::TOO_MANY_TEMPLATES);
        $this->assertSame('You can keep at most 4 templates.', NewsletterSettingsController::TOO_MANY_TEMPLATES);
        $this->assertSame(4, $this->user->newsletterTemplates()->count());
    }

    public function test_validation_errors(): void
    {
        $this->putJson('/settings/newsletter/templates', $this->values([
            'name' => '',
            'title' => str_repeat('t', 151),
            'header' => str_repeat('h', 2001),
            'footer' => str_repeat('f', 2001),
            'accent_color' => 'red',
            'layout' => 'grid',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['name', 'title', 'header', 'footer', 'accent_color', 'layout']);

        foreach (['#abc', '#abcdefg', 'abcdef', '#ab"def'] as $color) {
            $this->putJson('/settings/newsletter/templates', $this->values(['accent_color' => $color]))->assertJsonValidationErrors('accent_color');
        }
        $this->assertSame(0, NewsletterTemplate::query()->count());
    }

    public function test_another_users_template_cant_be_changed_or_deleted(): void
    {
        $other = $this->template(User::factory()->create());

        $this->putJson("/settings/newsletter/templates/{$other->id}", $this->values())->assertNotFound();
        $this->deleteJson("/settings/newsletter/templates/{$other->id}")->assertNotFound();
        $this->assertSame('Weekly', $other->fresh()->name);
    }

    public function test_template_deleted(): void
    {
        $first = $this->template($this->user, ['name' => 'First']);
        $chosen = $this->template($this->user, ['name' => 'Chosen']);
        $this->get('/newsletter')->assertOk();
        $this->putJson('/newsletter', ['number' => 1, 'subject' => 'S', 'template_id' => $chosen->id])->assertNoContent();

        $this->deleteJson("/settings/newsletter/templates/{$chosen->id}")->assertNoContent();
        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page->where('edition.template_id', $first->id));

        $this->deleteJson("/settings/newsletter/templates/{$first->id}")->assertNoContent();
        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page
            ->where('edition.template_id', null)
            ->where('templates', []));
    }

    public function test_default_until_a_template_is_saved(): void
    {
        $this->get('/newsletter')->assertInertia(fn (Assert $page) => $page
            ->where('edition.subject', 'Newsletter #1')
            ->where('edition.template_id', null));
        $this->get('/settings/newsletter')->assertInertia(fn (Assert $page) => $page
            ->where('newsletter_menu.templates', [])
            ->where('newsletter_menu.default_template.name', 'Default'));
    }
}

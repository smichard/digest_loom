<?php

namespace Tests\Feature\Newsletter;

use App\Models\User;
use App\Newsletter\NewsletterDesign;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class NewsletterDesignSettingsTest extends TestCase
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
            'template' => 'grid',
            'blocks' => ['header_image', 'links', 'title', 'closing'],
            'tagline' => 'Cloud news, weekly',
            'closing' => 'See you',
            'footer' => 'Imprint',
            'accent' => '#CC3300',
            ...$overrides,
        ];
    }

    protected function named(): void
    {
        $this->putJson('/settings/newsletter/profile', ['name' => 'Running On Clouds', 'archive_public' => false])->assertOk();
    }

    public function test_default_design_in_the_menu(): void
    {
        $this->get('/settings/newsletter')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('newsletter_menu.design', [...NewsletterDesign::DEFAULT, 'image' => null])
            ->where('newsletter_menu.design_limits.templates', ['list', 'cards', 'grid'])
            ->where('newsletter_menu.design_limits.max_text', 2000)
            ->missing('newsletter_menu.templates'));
    }

    public function test_save_and_reload(): void
    {
        $this->named();

        $this->putJson('/settings/newsletter/design', $this->values())->assertOk()
            ->assertJsonPath('template', 'grid')
            ->assertJsonPath('blocks', ['header_image', 'links', 'title', 'closing'])
            ->assertJsonPath('accent', '#cc3300');

        $newsletter = $this->user->newsletter()->firstOrFail();
        $this->assertSame('grid', $newsletter->design_template);
        $this->assertSame('Cloud news, weekly', $newsletter->design_tagline);
        $this->assertSame('See you', $newsletter->design_closing);
        $this->assertSame('Imprint', $newsletter->design_footer);

        $this->putJson('/settings/newsletter/design', $this->values(['tagline' => null, 'blocks' => ['links']]))->assertOk();
        $this->get('/settings/newsletter')->assertInertia(fn (Assert $page) => $page
            ->where('newsletter_menu.design.tagline', '')
            ->where('newsletter_menu.design.blocks', ['links']));
    }

    public function test_invalid_input_changes_nothing(): void
    {
        $this->named();
        $this->putJson('/settings/newsletter/design', $this->values())->assertOk();

        foreach ([
            'template' => ['template' => 'gallery'],
            'blocks' => ['blocks' => ['title', 'body']],
            'blocks ' => ['blocks' => ['links', 'links']],
            'blocks  ' => ['blocks' => ['links', 'banner']],
            'blocks   ' => ['blocks' => 'links'],
            'accent' => ['accent' => 'red'],
            'accent ' => ['accent' => '#abc'],
        ] as $field => $override) {
            $this->putJson('/settings/newsletter/design', $this->values($override))
                ->assertUnprocessable()->assertJsonValidationErrors(trim($field));
        }
        $this->putJson('/settings/newsletter/design', $this->values(['blocks' => ['title']]))
            ->assertJsonPath('errors.blocks.0', NewsletterDesign::BLOCKS_MESSAGE);
        $this->putJson('/settings/newsletter/design', $this->values(['accent' => 'red']))
            ->assertJsonPath('errors.accent.0', 'The accent colour must be a colour like #2563eb.');

        $newsletter = $this->user->newsletter()->firstOrFail();
        $this->assertSame('grid', $newsletter->design_template);
        $this->assertSame('#cc3300', $newsletter->design_accent);
        $this->assertSame(['header_image', 'links', 'title', 'closing'], $newsletter->design_blocks);
    }

    public function test_text_limits(): void
    {
        $this->named();

        foreach (['tagline', 'closing', 'footer'] as $field) {
            $this->putJson('/settings/newsletter/design', $this->values([$field => str_repeat('x', 2000)]))->assertOk();
        }
        $this->putJson('/settings/newsletter/design', $this->values(['closing' => str_repeat('x', 2001)]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.closing.0', 'The closing text can have at most 2000 characters.');
        $this->putJson('/settings/newsletter/design', $this->values(['tagline' => str_repeat('x', 2001)]))->assertJsonValidationErrors('tagline');
        $this->putJson('/settings/newsletter/design', $this->values(['footer' => str_repeat('x', 2001)]))->assertJsonValidationErrors('footer');

        $this->assertSame('See you', $this->user->newsletter()->firstOrFail()->design_closing);
    }

    public function test_without_a_newsletter_name(): void
    {
        $this->putJson('/settings/newsletter/design', $this->values())->assertNotFound();
        $this->assertNull($this->user->newsletter()->first());
    }

    public function test_another_users_design_is_untouched(): void
    {
        $other = User::factory()->create();
        $this->design($other, ['design_template' => 'cards']);
        $this->named();

        $this->putJson('/settings/newsletter/design', $this->values())->assertOk();

        $this->assertSame('cards', $other->newsletter()->firstOrFail()->design_template);
        $this->assertSame('grid', $this->user->newsletter()->firstOrFail()->design_template);
    }

    public function test_template_routes_are_gone(): void
    {
        $this->named();
        $this->putJson('/settings/newsletter/templates', ['name' => 'W'])->assertNotFound();
        $this->deleteJson('/settings/newsletter/templates/1')->assertNotFound();
    }
}

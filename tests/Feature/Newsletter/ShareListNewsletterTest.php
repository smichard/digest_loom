<?php

namespace Tests\Feature\Newsletter;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class ShareListNewsletterTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        $this->user = $this->actingAsUser();
        $this->sharePost($this->user, 'https://example.com/a');
    }

    protected function assertState(?string $state, ?int $edition): void
    {
        $this->get('/share')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('posts.0.newsletter.state', $state)
            ->where('posts.0.newsletter.edition', $edition));
    }

    public function test_not_in_the_newsletter(): void
    {
        $this->assertState(null, null);
    }

    public function test_add(): void
    {
        $this->postJson('/newsletter/items', ['url' => 'https://example.com/a'])->assertNoContent();

        $this->assertState('current', 1);
    }

    public function test_already_sent(): void
    {
        $this->markSent($this->user);
        $this->postJson('/newsletter/items', ['url' => 'https://example.com/a'])->assertNoContent();
        $this->markSent($this->user);

        $this->assertState('sent', 2);
    }

    public function test_removed_from_the_edition(): void
    {
        $this->postJson('/newsletter/items', ['url' => 'https://example.com/a']);
        $this->deleteJson('/newsletter/items', ['url' => 'https://example.com/a'])->assertNoContent();

        $this->assertState(null, null);
    }

    public function test_other_users_editions_dont_count(): void
    {
        $other = User::factory()->create();
        $this->sharePost($other, 'https://example.com/a');
        $this->actingAs($other)->postJson('/newsletter/items', ['url' => 'https://example.com/a']);
        $this->markSent($other);

        $this->actingAs($this->user);
        $this->assertState(null, null);
    }
}

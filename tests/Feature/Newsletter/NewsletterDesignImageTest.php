<?php

namespace Tests\Feature\Newsletter;

use App\Auth\AccountDeleter;
use App\Models\NewsletterEdition;
use App\Models\User;
use App\Newsletter\NewsletterProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class NewsletterDesignImageTest extends TestCase
{
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        Storage::fake('public');
        $this->user = $this->actingAsUser(User::factory()->create(['email_verified_at' => now()]));
        NewsletterProfile::save($this->user, 'Running On Clouds', '', true);
    }

    protected function upload(int $width = 1200, int $height = 400): TestResponse
    {
        return $this->send(UploadedFile::fake()->image('header.jpg', $width, $height));
    }

    protected function send(UploadedFile $file): TestResponse
    {
        return $this->post('/settings/newsletter/design/image', ['image' => $file], ['Accept' => 'application/json']);
    }

    /**
     * @return list<string>
     */
    protected function files(): array
    {
        return Storage::disk('public')->allFiles('newsletter-designs');
    }

    protected function base(): ?string
    {
        return $this->user->newsletter()->sole()->design_image;
    }

    public function test_upload_stores_the_image(): void
    {
        $response = $this->upload()->assertOk();

        $newsletter = $this->user->newsletter()->sole();
        $this->assertStringStartsWith('newsletter-designs/' . $newsletter->public_id . '/', $newsletter->design_image);
        $this->assertSame(1200, $newsletter->design_image_width);
        $this->assertSame(400, $newsletter->design_image_height);
        $this->assertCount(3, $this->files());
        $this->assertStringContainsString($newsletter->design_image . '-1200.jpg', (string) $response->json('image'));
        // The public page's image is a different one
        $this->assertNull($newsletter->header_image);
        $this->assertSame([], Storage::disk('public')->allFiles('newsletter-headers'));
    }

    public function test_refused_uploads_keep_the_current_image(): void
    {
        $this->upload()->assertOk();
        $current = $this->base();

        $this->send(UploadedFile::fake()->image('header.gif', 1200, 400))->assertJsonValidationErrors('image');
        $this->send(UploadedFile::fake()->createWithContent('big.png', str_repeat('x', 3 * 1024 * 1024)))
            ->assertJsonPath('errors.image.0', 'The image must be at most 2 MB.');
        $this->upload(399, 300)->assertJsonPath('errors.image.0', 'The image must be at least 400 pixels wide.');
        $this->send(UploadedFile::fake()->createWithContent('x.jpg', 'plain text'))->assertJsonValidationErrors('image');

        $this->assertSame($current, $this->base());
        $this->assertCount(3, $this->files());
    }

    public function test_replace_and_remove(): void
    {
        $this->upload()->assertOk();
        $first = $this->base();

        $this->upload(800, 400)->assertOk();
        $this->assertNotSame($first, $this->base());
        $this->assertCount(2, $this->files());

        $this->deleteJson('/settings/newsletter/design/image')->assertOk()->assertJsonPath('image', null);
        $this->assertNull($this->base());
        $this->assertSame([], $this->files());
    }

    public function test_files_a_sent_edition_shows_are_kept(): void
    {
        $this->upload()->assertOk();
        $sent = $this->base();
        $this->markSent($this->user)->update(['html' => '<img src="https://news.example/storage/' . $sent . '-1200.jpg">']);

        $this->upload(800, 400)->assertOk();
        $this->assertCount(5, $this->files());
        $this->assertTrue(Storage::disk('public')->exists($sent . '-1200.jpg'));

        // The replacement no sent edition shows goes on removal
        $this->deleteJson('/settings/newsletter/design/image')->assertOk();
        $this->assertCount(3, $this->files());
        $this->assertTrue(Storage::disk('public')->exists($sent . '-400.jpg'));
    }

    public function test_a_draft_does_not_keep_files(): void
    {
        $this->upload()->assertOk();
        NewsletterEdition::query()->create(['user_id' => $this->user->id, 'number' => 1, 'status' => 'draft', 'subject' => 'S', 'free_text' => '', 'html' => $this->base()]);

        $this->deleteJson('/settings/newsletter/design/image')->assertOk();
        $this->assertSame([], $this->files());
    }

    public function test_another_user_cannot_change_it(): void
    {
        $this->upload()->assertOk();
        $mine = $this->base();

        $other = $this->actingAsUser(User::factory()->create());
        $this->upload()->assertNotFound();
        $this->deleteJson('/settings/newsletter/design/image')->assertNotFound();
        $this->assertNull($other->newsletter);

        NewsletterProfile::save($other, 'Other News', '', false);
        $this->upload()->assertOk();
        $this->deleteJson('/settings/newsletter/design/image')->assertOk();
        $this->assertSame($mine, $this->base());
        $this->assertCount(3, $this->files());
    }

    public function test_guests_cannot_upload(): void
    {
        auth()->logout();

        $this->post('/settings/newsletter/design/image', [], ['Accept' => 'application/json'])->assertUnauthorized();
    }

    public function test_deleting_the_account_removes_every_file(): void
    {
        $this->upload()->assertOk();
        $this->markSent($this->user)->update(['html' => $this->base()]);
        $this->upload(800, 400)->assertOk();
        $this->assertCount(5, $this->files());

        app(AccountDeleter::class)->delete($this->user);

        $this->assertSame([], $this->files());
    }
}

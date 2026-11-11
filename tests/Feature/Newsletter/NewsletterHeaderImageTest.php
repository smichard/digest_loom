<?php

namespace Tests\Feature\Newsletter;

use App\Auth\AccountDeleter;
use App\Models\User;
use App\Newsletter\NewsletterProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class NewsletterHeaderImageTest extends TestCase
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

    protected function upload(int $width = 1200, int $height = 600): \Illuminate\Testing\TestResponse
    {
        return $this->post('/settings/newsletter/header-image', ['image' => UploadedFile::fake()->image('header.jpg', $width, $height)], ['Accept' => 'application/json']);
    }

    /**
     * @return list<string>
     */
    protected function files(): array
    {
        return Storage::disk('public')->allFiles('newsletter-headers');
    }

    public function test_upload_stores_the_image(): void
    {
        $this->upload()->assertOk();

        $newsletter = $this->user->newsletter()->sole();
        $this->assertStringStartsWith('newsletter-headers/' . $newsletter->public_id . '/', $newsletter->header_image);
        $this->assertSame(1200, $newsletter->header_image_width);
        $this->assertCount(3, $this->files());
    }

    public function test_replace_and_remove(): void
    {
        $this->upload()->assertOk();
        $first = $this->user->newsletter()->sole()->header_image;

        $this->upload(800, 400)->assertOk();
        $this->assertNotSame($first, $this->user->newsletter()->sole()->header_image);
        $this->assertCount(2, $this->files());

        $this->deleteJson('/settings/newsletter/header-image')->assertOk();
        $this->assertNull($this->user->newsletter()->sole()->header_image);
        $this->assertSame([], $this->files());
    }

    public function test_a_refused_image_is_a_validation_error(): void
    {
        $this->upload(300, 300)->assertJsonValidationErrors('image');
        $this->post('/settings/newsletter/header-image', [], ['Accept' => 'application/json'])->assertJsonValidationErrors('image');
        $this->post('/settings/newsletter/header-image', ['image' => UploadedFile::fake()->createWithContent('header.jpg', 'plain text')], ['Accept' => 'application/json'])->assertJsonValidationErrors('image');
        $this->assertSame([], $this->files());
    }

    public function test_a_user_acts_on_their_own_newsletter_only(): void
    {
        $this->upload()->assertOk();
        $mine = $this->user->newsletter()->sole()->header_image;

        // No newsletter yet: nothing to attach the image to
        $other = $this->actingAsUser(User::factory()->create());
        $this->upload()->assertNotFound();
        $this->deleteJson('/settings/newsletter/header-image')->assertNotFound();
        $this->assertNull($other->newsletter);

        // With one, the first user's image is not touched
        NewsletterProfile::save($other, 'Other News', '', false);
        $this->upload()->assertOk();
        $this->deleteJson('/settings/newsletter/header-image')->assertOk();
        $this->assertSame($mine, $this->user->newsletter()->sole()->header_image);
        $this->assertCount(3, $this->files());
    }

    public function test_guests_cannot_upload(): void
    {
        auth()->logout();

        $this->post('/settings/newsletter/header-image', [], ['Accept' => 'application/json'])->assertUnauthorized();
    }

    public function test_deleting_the_account_removes_the_files(): void
    {
        $this->upload()->assertOk();
        $this->assertCount(3, $this->files());

        app(AccountDeleter::class)->delete($this->user);

        $this->assertSame([], $this->files());
    }
}

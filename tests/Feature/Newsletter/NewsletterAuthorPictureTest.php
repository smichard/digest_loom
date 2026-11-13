<?php

namespace Tests\Feature\Newsletter;

use App\Auth\AccountDeleter;
use App\Models\User;
use App\Newsletter\NewsletterProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class NewsletterAuthorPictureTest extends TestCase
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

    protected function upload(int $width = 600, int $height = 800, string $name = 'me.jpg'): \Illuminate\Testing\TestResponse
    {
        return $this->post('/settings/newsletter/author-picture', ['picture' => UploadedFile::fake()->image($name, $width, $height)], ['Accept' => 'application/json']);
    }

    /**
     * @return list<string>
     */
    protected function files(): array
    {
        return Storage::disk('public')->allFiles('newsletter-authors');
    }

    public function test_upload_stores_a_square_picture_in_two_sizes(): void
    {
        $this->upload()->assertOk()->assertJsonPath('author_picture', fn ($url) => str_ends_with($url, '-256.jpg'));

        $newsletter = $this->user->newsletter()->sole();
        $this->assertStringStartsWith('newsletter-authors/' . $newsletter->public_id . '/', $newsletter->author_picture);
        $this->assertCount(2, $this->files());
        foreach ($this->files() as $file) {
            [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($file));
            $this->assertSame($width, $height);
        }
    }

    public function test_png_and_webp_are_accepted(): void
    {
        $this->upload(300, 300, 'me.png')->assertOk();
        $this->assertSame('png', $this->user->newsletter()->sole()->author_picture_ext);
    }

    public function test_replace_and_remove(): void
    {
        $this->upload()->assertOk();
        $first = $this->user->newsletter()->sole()->author_picture;

        $this->upload(300, 300)->assertOk();
        $this->assertNotSame($first, $this->user->newsletter()->sole()->author_picture);
        $this->assertCount(2, $this->files());

        $this->deleteJson('/settings/newsletter/author-picture')->assertOk()->assertJson(['author_picture' => null]);
        $this->assertNull($this->user->newsletter()->sole()->author_picture);
        $this->assertSame([], $this->files());
    }

    public function test_refused_pictures_are_validation_errors(): void
    {
        $this->upload(150, 150)->assertJsonValidationErrors(['picture' => 'The picture must be at least 200 pixels wide and high.']);
        $this->upload(200, 100)->assertJsonValidationErrors('picture');
        $this->post('/settings/newsletter/author-picture', [], ['Accept' => 'application/json'])->assertJsonValidationErrors('picture');
        $this->post('/settings/newsletter/author-picture', ['picture' => UploadedFile::fake()->createWithContent('me.jpg', 'plain text')], ['Accept' => 'application/json'])->assertJsonValidationErrors('picture');
        $this->post('/settings/newsletter/author-picture', ['picture' => UploadedFile::fake()->createWithContent('big.jpg', str_repeat('a', 4 * 1024 * 1024 + 1))], ['Accept' => 'application/json'])->assertJsonValidationErrors(['picture' => 'The picture must be at most 4 MB.']);
        $this->assertSame([], $this->files());
    }

    public function test_a_user_acts_on_their_own_newsletter_only(): void
    {
        $this->upload()->assertOk();
        $mine = $this->user->newsletter()->sole()->author_picture;

        $other = $this->actingAsUser(User::factory()->create());
        $this->upload()->assertNotFound();
        $this->deleteJson('/settings/newsletter/author-picture')->assertNotFound();
        $this->assertNull($other->newsletter);

        NewsletterProfile::save($other, 'Other News', '', false);
        $this->upload()->assertOk();
        $this->deleteJson('/settings/newsletter/author-picture')->assertOk();
        $this->assertSame($mine, $this->user->newsletter()->sole()->author_picture);
        $this->assertCount(2, $this->files());
    }

    public function test_guests_cannot_upload(): void
    {
        auth()->logout();

        $this->post('/settings/newsletter/author-picture', [], ['Accept' => 'application/json'])->assertUnauthorized();
    }

    public function test_deleting_the_account_removes_the_files(): void
    {
        $this->upload()->assertOk();

        app(AccountDeleter::class)->delete($this->user);

        $this->assertSame([], $this->files());
    }
}

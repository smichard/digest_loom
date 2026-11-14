<?php

namespace Tests\Feature\Newsletter;

use App\Auth\AccountDeleter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\InteractsWithBilling;
use Tests\TestCase;

final class AccountAuthorPictureTest extends TestCase
{
    use InteractsWithBilling;
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        Storage::fake('public');
        // No saved newsletter title: the picture belongs to the account
        $this->user = $this->actingAsUser(User::factory()->create(['email_verified_at' => now()]));
    }

    protected function upload(int $width = 600, int $height = 800, string $name = 'me.jpg'): \Illuminate\Testing\TestResponse
    {
        return $this->post('/settings/account/author-picture', ['picture' => UploadedFile::fake()->image($name, $width, $height)], ['Accept' => 'application/json']);
    }

    /**
     * @return list<string>
     */
    protected function files(): array
    {
        return Storage::disk('public')->allFiles('author-pictures');
    }

    public function test_upload_stores_a_square_picture_in_two_sizes(): void
    {
        $this->upload()->assertOk()->assertJsonPath('author_picture', fn ($url) => str_ends_with($url, '-256.jpg'));

        $this->assertStringStartsWith('author-pictures/' . $this->user->id . '/', $this->user->fresh()->author_picture);
        // Before any newsletter title exists
        $this->assertNull($this->user->newsletter);
        $this->assertCount(2, $this->files());
        foreach ($this->files() as $file) {
            [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($file));
            $this->assertSame($width, $height);
        }
    }

    public function test_png_and_webp_are_accepted(): void
    {
        $this->upload(300, 300, 'me.png')->assertOk();
        $this->assertSame('png', $this->user->fresh()->author_picture_ext);
    }

    public function test_replace_and_remove(): void
    {
        $this->upload()->assertOk();
        $first = $this->user->fresh()->author_picture;

        $this->upload(300, 300)->assertOk();
        $this->assertNotSame($first, $this->user->fresh()->author_picture);
        $this->assertCount(2, $this->files());

        $this->deleteJson('/settings/account/author-picture')->assertOk()->assertJson(['author_picture' => null]);
        $this->assertNull($this->user->fresh()->author_picture);
        $this->assertSame([], $this->files());
    }

    public function test_refused_pictures_are_validation_errors(): void
    {
        $this->upload(150, 150)->assertJsonValidationErrors(['picture' => 'The picture must be at least 200 pixels wide and high.']);
        $this->upload(200, 100)->assertJsonValidationErrors('picture');
        $this->post('/settings/account/author-picture', [], ['Accept' => 'application/json'])->assertJsonValidationErrors('picture');
        $this->post('/settings/account/author-picture', ['picture' => UploadedFile::fake()->createWithContent('me.jpg', 'plain text')], ['Accept' => 'application/json'])->assertJsonValidationErrors('picture');
        $this->post('/settings/account/author-picture', ['picture' => UploadedFile::fake()->createWithContent('big.jpg', str_repeat('a', 4 * 1024 * 1024 + 1))], ['Accept' => 'application/json'])->assertJsonValidationErrors(['picture' => 'The picture must be at most 4 MB.']);
        $this->assertSame([], $this->files());
    }

    public function test_a_user_acts_on_their_own_account_only(): void
    {
        $this->upload()->assertOk();
        $mine = $this->user->fresh()->author_picture;

        $other = $this->actingAsUser(User::factory()->create());
        $this->upload()->assertOk();
        $this->deleteJson('/settings/account/author-picture')->assertOk();
        $this->assertSame($mine, $this->user->fresh()->author_picture);
        $this->assertCount(2, $this->files());
    }

    public function test_accounts_with_neither_newsletters_nor_the_favorites_page_get_a_404(): void
    {
        $this->enableBilling();

        $this->upload()->assertNotFound();
        $this->deleteJson('/settings/account/author-picture')->assertNotFound();
        $this->assertSame([], $this->files());
    }

    public function test_a_picture_from_before_the_move_is_replaced_and_its_files_removed(): void
    {
        $old = 'newsletter-authors/abc123def456/0123456789abcdef';
        foreach ([96, 256] as $size) {
            Storage::disk('public')->put("{$old}-{$size}.jpg", 'x');
        }
        $this->user->update(['author_picture' => $old, 'author_picture_ext' => 'jpg']);

        $this->upload()->assertOk();

        $this->assertSame([], Storage::disk('public')->allFiles('newsletter-authors'));
        $this->assertCount(2, $this->files());
    }

    public function test_guests_cannot_upload(): void
    {
        auth()->logout();

        $this->post('/settings/account/author-picture', [], ['Accept' => 'application/json'])->assertUnauthorized();
    }

    public function test_deleting_the_account_removes_the_files_of_both_folders(): void
    {
        $this->upload()->assertOk();
        $old = 'newsletter-authors/abc123def456/0123456789abcdef-256.jpg';
        Storage::disk('public')->put($old, 'x');

        app(AccountDeleter::class)->delete($this->user);

        $this->assertSame([], $this->files());
    }
}

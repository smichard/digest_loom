<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Newsletter\NewsletterHelpers;
use Tests\InteractsWithBilling;
use Tests\TestCase;

final class AccountAuthorTest extends TestCase
{
    use InteractsWithBilling;
    use NewsletterHelpers;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableNewsletters();
        $this->user = $this->actingAsUser(User::factory()->create(['email_verified_at' => now()]));
    }

    protected function save(array $values)
    {
        return $this->putJson('/settings/account/author', $values);
    }

    public function test_name_and_linkedin_are_saved_and_cleared(): void
    {
        $this->save(['author_name' => ' Jane Doe ', 'author_linkedin' => 'https://www.linkedin.com/in/jane-doe'])
            ->assertOk()
            ->assertJson(['author_name' => 'Jane Doe', 'author_linkedin' => 'https://www.linkedin.com/in/jane-doe']);
        $this->assertSame('Jane Doe', $this->user->fresh()->author_name);

        $this->save(['author_name' => '', 'author_linkedin' => ''])
            ->assertOk()
            ->assertJson(['author_name' => '', 'author_linkedin' => '', 'author_picture' => null]);
        $this->assertNull($this->user->fresh()->author_name);
        $this->assertNull($this->user->fresh()->author_linkedin);
        // No newsletter title is needed
        $this->assertNull($this->user->newsletter);
    }

    public function test_a_long_name_is_refused(): void
    {
        $this->save(['author_name' => str_repeat('a', 60)])->assertOk();
        $this->save(['author_name' => str_repeat('b', 61)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['author_name' => 'The name can have at most 60 characters.']);

        $this->assertSame(str_repeat('a', 60), $this->user->fresh()->author_name);
    }

    #[DataProvider('notLinkedinProfiles')]
    public function test_other_addresses_are_refused_as_linkedin_profile(string $address): void
    {
        $this->save(['author_linkedin' => $address])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['author_linkedin' => 'Enter your LinkedIn profile address, like https://www.linkedin.com/in/your-name.']);

        $this->assertNull($this->user->fresh()->author_linkedin);
    }

    public function test_accounts_with_neither_newsletters_nor_the_favorites_page_get_a_404(): void
    {
        // Starter has neither
        $this->enableBilling();

        $this->save(['author_name' => 'Jane'])->assertNotFound();
        $this->assertNull($this->user->fresh()->author_name);
    }

    public function test_guests_are_refused(): void
    {
        auth()->logout();

        $this->putJson('/settings/account/author', ['author_name' => 'Jane'])->assertUnauthorized();
    }

    public function test_the_account_menu_has_the_details_with_newsletters_or_the_favorites_page(): void
    {
        $this->user->update(['author_name' => 'Jane Doe', 'author_linkedin' => 'https://www.linkedin.com/in/jane-doe']);

        $this->get('/settings/account')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('account.author', ['author_name' => 'Jane Doe', 'author_linkedin' => 'https://www.linkedin.com/in/jane-doe', 'author_picture' => null]));

        $this->enableBilling();
        $this->get('/settings/account')->assertOk()->assertInertia(fn (Assert $page) => $page->where('account.author', null));

        // The favorites page alone is enough: Pro has it, the newsletter is Publisher's
        $this->subscribe($this->user, 'pro');
        app(\App\Billing\Entitlements::class)->forget($this->user->id);
        $this->get('/settings/account')->assertOk()->assertInertia(fn (Assert $page) => $page->where('account.author.author_name', 'Jane Doe'));
        $this->save(['author_name' => 'Jane Q'])->assertOk();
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

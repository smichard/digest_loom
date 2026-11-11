<?php

namespace Tests\Feature\Newsletter;

use App\Models\User;
use App\Newsletter\Newsletters;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class NewsletterPublicPageSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_public_page_columns_exist(): void
    {
        $this->assertTrue(Schema::hasColumns('newsletters', ['header_image', 'header_image_ext', 'header_image_width', 'header_image_height']));
        $this->assertTrue(Schema::hasColumns('newsletter_recipients', ['source', 'consent_source', 'consented_at']));
    }

    public function test_recipients_default_to_the_owner_as_source(): void
    {
        $user = User::factory()->create();
        DB::table('newsletter_recipients')->insert(['user_id' => $user->id, 'email' => 'a@example.com', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);

        $row = DB::table('newsletter_recipients')->first();
        $this->assertSame('owner', $row->source);
        $this->assertNull($row->consent_source);
        $this->assertNull($row->consented_at);
    }

    public function test_a_valid_privacy_url_is_used(): void
    {
        config(['newsletter.privacy_url' => ' https://example.com/privacy ']);

        $this->assertSame('https://example.com/privacy', Newsletters::privacyUrl());
    }

    public function test_an_unset_privacy_url_is_null_without_a_warning(): void
    {
        Log::shouldReceive('warning')->never();
        config(['newsletter.privacy_url' => null]);

        $this->assertNull(Newsletters::privacyUrl());
    }

    public function test_an_invalid_privacy_url_is_null_with_a_warning(): void
    {
        $values = ['javascript:alert(1)', 'example.com/privacy', 'ftp://example.com/p'];
        Log::shouldReceive('warning')->times(count($values));

        foreach ($values as $value) {
            config(['newsletter.privacy_url' => $value]);
            $this->assertNull(Newsletters::privacyUrl(), $value);
        }
    }
}

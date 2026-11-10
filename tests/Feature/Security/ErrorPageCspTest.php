<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// The production CSP allows style attributes but no <style> blocks, so error pages must not use them
final class ErrorPageCspTest extends TestCase
{
    use RefreshDatabase;

    public function test_not_found_page_has_no_style_block(): void
    {
        $resp = $this->get('/definitely-missing');
        $resp->assertNotFound();
        $resp->assertSee('Not Found');
        $resp->assertDontSee('<style', false);
    }

    public function test_status_without_own_page_falls_back_to_the_same_layout(): void
    {
        $resp = $this->get('/logout');
        $resp->assertStatus(405);
        $resp->assertSee('Method Not Allowed');
        $resp->assertDontSee('<style', false);
    }
}

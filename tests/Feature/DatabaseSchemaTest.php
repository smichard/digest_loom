<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_owned_tables_have_per_user_unique_indexes(): void
    {
        $this->assertTrue(Schema::hasIndex('user_feeds', ['user_id', 'feed_id'], 'unique'));
        $this->assertTrue(Schema::hasIndex('starred_posts', ['user_id', 'url'], 'unique'));
        $this->assertTrue(Schema::hasIndex('shared_posts', ['user_id', 'url'], 'unique'));
        $this->assertTrue(Schema::hasIndex('settings', ['user_id', 'key'], 'primary'));
    }
}

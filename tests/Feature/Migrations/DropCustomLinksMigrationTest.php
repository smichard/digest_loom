<?php

namespace Tests\Feature\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class DropCustomLinksMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function migration(): Migration
    {
        return require database_path('migrations/2026_11_20_000000_drop_custom_links_table.php');
    }

    public function test_a_fresh_database_has_no_custom_links_table(): void
    {
        $this->assertFalse(Schema::hasTable('custom_links'));
    }

    public function test_up_removes_the_table_and_is_a_no_op_without_it(): void
    {
        $migration = $this->migration();
        $migration->down();
        $this->assertTrue(Schema::hasTable('custom_links'));

        $migration->up();
        $this->assertFalse(Schema::hasTable('custom_links'));

        $migration->up();
        $this->assertFalse(Schema::hasTable('custom_links'));
    }

    public function test_down_recreates_the_empty_table_with_its_index(): void
    {
        $this->migration()->down();

        $this->assertTrue(Schema::hasColumns('custom_links', ['user_id', 'post_url', 'post_hash', 'url', 'label', 'position']));
        $this->assertTrue(Schema::hasIndex('custom_links', ['user_id', 'post_hash']));
        $this->assertSame(0, \DB::table('custom_links')->count());
    }
}

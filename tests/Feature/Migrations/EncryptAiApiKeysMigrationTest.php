<?php

namespace Tests\Feature\Migrations;

use App\Config\AppSettings;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class EncryptAiApiKeysMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function migration(): Migration
    {
        return require database_path('migrations/2026_11_08_000000_encrypt_ai_api_keys.php');
    }

    protected function storedKey(User $user): string
    {
        return DB::table('settings')->where('user_id', $user->id)->where('key', 'ai_api_key')->value('value');
    }

    public function test_plain_key_is_encrypted_once_and_restored_on_rollback(): void
    {
        $user = User::factory()->create();
        DB::table('settings')->insert(['user_id' => $user->id, 'key' => 'ai_api_key', 'value' => 'sk-plain-123', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('settings')->insert(['user_id' => $user->id, 'key' => 'ai_model', 'value' => 'gpt-test', 'created_at' => now(), 'updated_at' => now()]);

        $this->migration()->up();
        $encrypted = $this->storedKey($user);
        $this->assertStringNotContainsString('sk-plain-123', $encrypted);
        $this->assertEquals('sk-plain-123', (new AppSettings($user))->aiApiKey());

        $this->migration()->up();
        $this->assertEquals($encrypted, $this->storedKey($user));
        $this->assertEquals('sk-plain-123', (new AppSettings($user))->aiApiKey());
        $this->assertEquals('gpt-test', DB::table('settings')->where('key', 'ai_model')->value('value'));

        $this->migration()->down();
        $this->assertEquals('sk-plain-123', $this->storedKey($user));
    }
}

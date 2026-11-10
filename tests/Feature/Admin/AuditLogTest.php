<?php

namespace Tests\Feature\Admin;

use App\Models\AdminAuditEntry;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

final class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_entries_cannot_be_changed_or_deleted(): void
    {
        $admin = User::factory()->create();
        $entry = AdminAuditEntry::record($admin, User::factory()->create(), AdminAuditEntry::SUSPENDED, ['reason' => 'Spam'], '127.0.0.1');

        try {
            $entry->forceFill(['action' => 'unsuspended'])->save();
            $this->fail('An audit entry was changed');
        } catch (LogicException) {
        }
        try {
            $entry->delete();
            $this->fail('An audit entry was deleted');
        } catch (LogicException) {
        }

        $this->assertSame('suspended', AdminAuditEntry::query()->sole()->action);
    }

    public function test_entries_survive_deleting_the_admin_and_the_target(): void
    {
        $admin = User::factory()->create(['name' => 'ops', 'email' => 'ops@example.com']);
        $target = User::factory()->create(['name' => 'spam', 'email' => 'spam@example.net']);
        AdminAuditEntry::record($admin, $target, AdminAuditEntry::SUSPENDED, ['reason' => 'Spam'], null);

        $target->delete();
        $admin->delete();

        $entry = AdminAuditEntry::query()->sole();
        $this->assertSame($admin->id, $entry->admin_user_id);
        $this->assertSame('ops@example.com', $entry->admin_email);
        $this->assertSame($target->id, $entry->target_user_id);
        $this->assertSame('spam', $entry->target_name);
    }

    public function test_migration_round_trips(): void
    {
        /** @var Migration $migration */
        $migration = require database_path('migrations/2026_11_12_000003_create_admin_audit_log_table.php');

        $migration->down();
        $this->assertFalse(Schema::hasTable('admin_audit_log'));
        $migration->up();
        $this->assertTrue(Schema::hasTable('admin_audit_log'));
    }
}

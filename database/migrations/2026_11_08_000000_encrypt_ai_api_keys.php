<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Encrypts API keys saved as plain text by earlier versions.
 * Values that already decrypt are skipped, so running it again changes nothing.
 */
return new class () extends Migration {
    public function up(): void
    {
        foreach (DB::table('settings')->where('key', 'ai_api_key')->get() as $row) {
            try {
                Crypt::decryptString($row->value);
                continue;
            } catch (DecryptException) {
                // Plain text, encrypted below
            }

            $this->write($row->user_id, Crypt::encryptString($row->value));
        }
    }

    /**
     * Back to plain text for a rollback. Values that can't be decrypted are left as they are.
     */
    public function down(): void
    {
        foreach (DB::table('settings')->where('key', 'ai_api_key')->get() as $row) {
            try {
                $this->write($row->user_id, Crypt::decryptString($row->value));
            } catch (DecryptException) {
                // Plain already, or encrypted with another key
            }
        }
    }

    protected function write(int $userId, string $value): void
    {
        DB::table('settings')->where('user_id', $userId)->where('key', 'ai_api_key')->update(['value' => $value]);
    }
};

<?php

namespace Tests\Feature\Backups;

use App\Backups\BackupCipher;
use Illuminate\Support\Facades\Storage;
use Tests\InteractsWithBackupBucket;
use Tests\TestCase;

/**
 * The encrypting stream as the backup command uses it: read from a pipe, uploaded with writeStream.
 * Needs the s3 service of docker-compose.testing.yml, skipped otherwise.
 */
final class EncryptedUploadTest extends TestCase
{
    use InteractsWithBackupBucket;

    public function test_piped_data_is_uploaded_encrypted_and_decrypts(): void
    {
        $this->useBackupBucket();
        $cipher = new BackupCipher('upload test passphrase', SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE, SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE);
        // 3 MiB from a process, like tar | gzip, with its short pipe reads
        $source = popen('head -c 3145728 /dev/zero | tr "\0" "a"', 'r');

        Storage::disk('backups')->writeStream('rss-backup-20261109-033000.tar.gz.enc', $cipher->encryptingStream($source));
        pclose($source);

        $this->assertEquals(3 * 1024 * 1024 + 4 * 17 + 78, Storage::disk('backups')->size('rss-backup-20261109-033000.tar.gz.enc'));
        $out = tmpfile();
        $cipher->decrypt(Storage::disk('backups')->readStream('rss-backup-20261109-033000.tar.gz.enc'), $out);
        rewind($out);
        $this->assertEquals(str_repeat('a', 3 * 1024 * 1024), stream_get_contents($out));
        fclose($out);
    }
}

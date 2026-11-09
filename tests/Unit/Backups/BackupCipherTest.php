<?php

namespace Tests\Unit\Backups;

use App\Backups\BackupCipher;
use App\Backups\BackupException;
use PHPUnit\Framework\TestCase;

final class BackupCipherTest extends TestCase
{
    /** @var resource[] */
    protected array $streams = [];

    protected function tearDown(): void
    {
        foreach ($this->streams as $stream) {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
        parent::tearDown();
    }

    /**
     * Fast key derivation for tests; the format stores the parameters, so decryption reads them back.
     */
    protected function cipher(string $passphrase = 'correct horse battery staple'): BackupCipher
    {
        return new BackupCipher($passphrase, SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE, SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE);
    }

    /**
     * A temporary file stream (not memory), so large contents don't count against PHP memory.
     * @return resource
     */
    protected function tempStream(string $contents = '')
    {
        $stream = tmpfile();
        $this->streams[] = $stream;
        fwrite($stream, $contents);
        rewind($stream);

        return $stream;
    }

    /**
     * A temporary file with $bytes of random data, written in pieces.
     * @return resource
     */
    protected function randomStream(int $bytes)
    {
        $stream = $this->tempStream();
        for ($written = 0; $written < $bytes; $written += 65536) {
            fwrite($stream, random_bytes(min(65536, $bytes - $written)));
        }
        rewind($stream);

        return $stream;
    }

    protected function encrypt(string $plain, ?BackupCipher $cipher = null): string
    {
        return stream_get_contents(($cipher ?? $this->cipher())->encryptingStream($this->tempStream($plain)));
    }

    protected function decrypt(string $encrypted, ?BackupCipher $cipher = null): string
    {
        $out = $this->tempStream();
        ($cipher ?? $this->cipher())->decrypt($this->tempStream($encrypted), $out);
        rewind($out);

        return stream_get_contents($out);
    }

    protected function assertDecryptFails(string $encrypted, string $message, ?BackupCipher $cipher = null): string
    {
        $out = $this->tempStream();
        try {
            ($cipher ?? $this->cipher())->decrypt($this->tempStream($encrypted), $out);
            $this->fail('Decryption must fail.');
        } catch (BackupException $exception) {
            $this->assertEquals($message, $exception->getMessage());
        }
        rewind($out);

        return stream_get_contents($out);
    }

    public function test_round_trip_of_5_mib_in_constant_memory(): void
    {
        $plain = $this->randomStream(5 * 1024 * 1024);
        $plainHash = hash_file('sha256', stream_get_meta_data($plain)['uri']);

        memory_reset_peak_usage();
        $before = memory_get_usage();

        $encrypted = $this->tempStream();
        stream_copy_to_stream($this->cipher()->encryptingStream($plain), $encrypted);
        rewind($encrypted);
        $decrypted = $this->tempStream();
        $this->cipher()->decrypt($encrypted, $decrypted);

        // A few 1 MiB chunk buffers, not the 5 MiB stream
        $this->assertLessThan(4 * 1024 * 1024, memory_get_peak_usage() - $before);
        $this->assertEquals($plainHash, hash_file('sha256', stream_get_meta_data($decrypted)['uri']));
        // 6 chunks: five full ones and the empty final one, each with its 17-byte tag, plus the 78-byte header
        $this->assertEquals(5 * 1024 * 1024 + 6 * 17 + 78, filesize(stream_get_meta_data($encrypted)['uri']));
    }

    public function test_small_and_empty_contents(): void
    {
        $this->assertEquals('hello', $this->decrypt($this->encrypt('hello')));
        $this->assertEquals('', $this->decrypt($this->encrypt('')));
    }

    public function test_output_is_not_readable_and_differs_each_time(): void
    {
        $plain = str_repeat('SQLite format 3 users feeds stars ', 100);

        $first = $this->encrypt($plain);
        $second = $this->encrypt($plain);

        $this->assertStringStartsWith('RSSBK1', $first);
        $this->assertStringNotContainsString('SQLite format 3', $first);
        // Random salt and secretstream header per file
        $this->assertNotEquals($first, $second);
    }

    public function test_wrong_passphrase_fails_before_any_output(): void
    {
        $encrypted = $this->encrypt(str_repeat('secret data ', 200000));

        $output = $this->assertDecryptFails($encrypted, 'The backup could not be decrypted. Check BACKUP_PASSPHRASE.', $this->cipher('wrong passphrase'));

        $this->assertEquals('', $output);
    }

    public function test_truncation_is_detected(): void
    {
        $encrypted = $this->encrypt(str_repeat('x', 3 * 1024 * 1024));
        $chunk = BackupCipher::CHUNK_BYTES + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES;

        // Cut after the second full chunk: everything still authenticates, only the FINAL chunk is missing
        $this->assertDecryptFails(substr($encrypted, 0, 78 + 2 * $chunk), 'The backup file is incomplete.');
        // Cut inside a chunk
        $this->assertDecryptFails(substr($encrypted, 0, 78 + $chunk + 1000), 'Checksum mismatch: the backup file is damaged.');
        // Cut inside the header
        $this->assertDecryptFails(substr($encrypted, 0, 40), 'This is not a backup file of this application.');
    }

    public function test_modified_byte_is_detected(): void
    {
        $encrypted = $this->encrypt(str_repeat('y', 2 * 1024 * 1024 + 500));
        $chunk = BackupCipher::CHUNK_BYTES + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES;

        $inSecondChunk = $encrypted;
        $position = 78 + $chunk + 12345;
        $inSecondChunk[$position] = chr(ord($inSecondChunk[$position]) ^ 0x01);
        $this->assertDecryptFails($inSecondChunk, 'Checksum mismatch: the backup file is damaged.');

        $inSalt = $encrypted;
        $inSalt[10] = chr(ord($inSalt[10]) ^ 0x01);
        $this->assertDecryptFails($inSalt, 'The backup could not be decrypted. Check BACKUP_PASSPHRASE.');

        // A one-chunk file: the key check passes, so damage is reported as damage, not as a wrong passphrase
        $small = $this->encrypt('small backup');
        $small[strlen($small) - 3] = chr(ord($small[strlen($small) - 3]) ^ 0x01);
        $this->assertDecryptFails($small, 'Checksum mismatch: the backup file is damaged.');
    }

    public function test_extra_data_after_the_end_is_rejected(): void
    {
        // The final chunk is read together with the appended bytes, so it no longer authenticates
        $this->assertDecryptFails($this->encrypt('hello') . 'appended', 'Checksum mismatch: the backup file is damaged.');
        $this->assertDecryptFails($this->encrypt(str_repeat('z', BackupCipher::CHUNK_BYTES + 10)) . 'appended', 'Checksum mismatch: the backup file is damaged.');
    }

    public function test_foreign_files_and_crafted_parameters_are_rejected(): void
    {
        $this->assertDecryptFails("SQLite format 3\0" . str_repeat("\0", 100), 'This is not a backup file of this application.');

        // A header asking for 8 GiB of memory for the key derivation
        $encrypted = $this->encrypt('hello');
        $crafted = substr($encrypted, 0, 30) . pack('J', 8 * 1024 * 1024 * 1024) . substr($encrypted, 38);
        $this->assertDecryptFails($crafted, 'The backup file header is damaged.');
    }

    public function test_default_parameters_are_stored_in_the_header(): void
    {
        $encrypted = stream_get_contents((new BackupCipher('passphrase'))->encryptingStream($this->tempStream('hello')));

        $this->assertEquals(SODIUM_CRYPTO_PWHASH_OPSLIMIT_MODERATE, unpack('J', $encrypted, 22)[1]);
        $this->assertEquals(SODIUM_CRYPTO_PWHASH_MEMLIMIT_MODERATE, unpack('J', $encrypted, 30)[1]);
        // Decryption reads them from the header, whatever the decrypting instance was created with
        $this->assertEquals('hello', $this->decrypt($encrypted, $this->cipher('passphrase')));
    }

    public function test_empty_passphrase_is_refused(): void
    {
        $this->expectException(BackupException::class);
        new BackupCipher('');
    }
}

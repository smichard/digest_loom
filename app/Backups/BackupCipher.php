<?php

namespace App\Backups;

use GuzzleHttp\Psr7\PumpStream;
use GuzzleHttp\Psr7\StreamWrapper;
use SodiumException;

/**
 * Streaming encryption of backup archives with a key derived from the backup passphrase.
 *
 * File format: "RSSBK1", a 16-byte salt, the Argon2id opslimit and memlimit (8 bytes each, big endian),
 * the 24-byte secretstream header, a 16-byte key check over all of that, then XChaCha20-Poly1305
 * secretstream chunks of 1 MiB plaintext each. The key check tells a wrong passphrase apart from a damaged
 * file. The last chunk, possibly empty, carries the FINAL tag, so a truncated file is detected.
 */
class BackupCipher
{
    public const string MAGIC = 'RSSBK1';
    public const int CHUNK_BYTES = 1024 * 1024;

    protected const int SALT_BYTES = 16;
    protected const int CHECK_BYTES = 16;
    // Bounds for the key derivation parameters read from a file, so a crafted header can't demand huge memory
    protected const int MAX_OPSLIMIT = 16;
    protected const int MAX_MEMLIMIT = 1024 * 1024 * 1024;

    public function __construct(
        protected string $passphrase,
        protected int $opslimit = SODIUM_CRYPTO_PWHASH_OPSLIMIT_MODERATE,
        protected int $memlimit = SODIUM_CRYPTO_PWHASH_MEMLIMIT_MODERATE,
    ) {
        if ($passphrase === '') {
            throw new BackupException('The backup passphrase is empty.');
        }
    }

    /**
     * A readable stream with the encrypted form of $plain, produced while it is read, in constant memory.
     * @param resource $plain
     * @return resource
     */
    public function encryptingStream($plain)
    {
        $salt = random_bytes(self::SALT_BYTES);
        [$streamKey, $checkKey] = $this->deriveKeys($salt, $this->opslimit, $this->memlimit);
        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($streamKey);
        $pending = self::MAGIC . $salt . pack('J', $this->opslimit) . pack('J', $this->memlimit) . $header;
        $pending .= sodium_crypto_generichash($pending, $checkKey, self::CHECK_BYTES);
        $finished = false;

        $source = new PumpStream(function () use ($plain, &$state, &$pending, &$finished): string|false {
            if ($pending !== '') {
                [$out, $pending] = [$pending, ''];
                return $out;
            }
            if ($finished) {
                return false;
            }

            $chunk = self::readChunk($plain);
            $final = strlen($chunk) < self::CHUNK_BYTES;
            if ($final) {
                $finished = true;
            }

            return sodium_crypto_secretstream_xchacha20poly1305_push(
                $state,
                $chunk,
                '',
                $final ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE,
            );
        });

        return StreamWrapper::getResource($source);
    }

    /**
     * Decrypt $encrypted into $plain. Each chunk is written only after it was authenticated, so a wrong
     * passphrase writes nothing, and a damaged or truncated file throws.
     * @param resource $encrypted
     * @param resource $plain
     * @throws BackupException
     */
    public function decrypt($encrypted, $plain): void
    {
        $prefix = self::readExactly($encrypted, strlen(self::MAGIC) + self::SALT_BYTES + 16 + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES + self::CHECK_BYTES);
        if (!str_starts_with($prefix, self::MAGIC)) {
            throw new BackupException('This is not a backup file of this application.');
        }
        $offset = strlen(self::MAGIC);
        $salt = substr($prefix, $offset, self::SALT_BYTES);
        ['ops' => $opslimit] = unpack('Jops', $prefix, $offset + self::SALT_BYTES);
        ['mem' => $memlimit] = unpack('Jmem', $prefix, $offset + self::SALT_BYTES + 8);
        if ($opslimit < 1 || $opslimit > self::MAX_OPSLIMIT || $memlimit < 8192 || $memlimit > self::MAX_MEMLIMIT) {
            throw new BackupException('The backup file header is damaged.');
        }
        $header = substr($prefix, $offset + self::SALT_BYTES + 16, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
        $check = substr($prefix, -self::CHECK_BYTES);

        [$streamKey, $checkKey] = $this->deriveKeys($salt, $opslimit, $memlimit);
        if (!hash_equals(sodium_crypto_generichash(substr($prefix, 0, -self::CHECK_BYTES), $checkKey, self::CHECK_BYTES), $check)) {
            throw new BackupException('The backup could not be decrypted. Check BACKUP_PASSPHRASE.');
        }
        try {
            $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $streamKey);
        } catch (SodiumException) {
            throw new BackupException('The backup file header is damaged.');
        }

        $chunkBytes = self::CHUNK_BYTES + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES;
        while (true) {
            $chunk = self::readChunk($encrypted, $chunkBytes);
            if ($chunk === '') {
                throw new BackupException('The backup file is incomplete.');
            }

            // The key check passed, so a chunk that fails to authenticate was altered or damaged
            $result = sodium_crypto_secretstream_xchacha20poly1305_pull($state, $chunk);
            if ($result === false) {
                throw new BackupException('Checksum mismatch: the backup file is damaged.');
            }

            [$data, $tag] = $result;
            fwrite($plain, $data);
            if ($tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL) {
                // Data appended after the end is read together with the final chunk and fails its authentication
                return;
            }
        }
    }

    /**
     * The secretstream key and the key check key, both from one Argon2id derivation.
     * @return array{string, string}
     */
    protected function deriveKeys(string $salt, int $opslimit, int $memlimit): array
    {
        $keys = sodium_crypto_pwhash(
            SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES + SODIUM_CRYPTO_GENERICHASH_KEYBYTES,
            $this->passphrase,
            $salt,
            $opslimit,
            $memlimit,
            SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13,
        );

        return [substr($keys, 0, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES), substr($keys, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES)];
    }

    /**
     * Up to $bytes from $stream, fewer only at its end. Pipes and network streams return short reads.
     * @param resource $stream
     */
    protected static function readChunk($stream, int $bytes = self::CHUNK_BYTES): string
    {
        $data = '';
        while (strlen($data) < $bytes && !feof($stream)) {
            $read = fread($stream, $bytes - strlen($data));
            if ($read === false) {
                break;
            }
            $data .= $read;
        }

        return $data;
    }

    /**
     * @param resource $stream
     * @throws BackupException when the stream ends early
     */
    protected static function readExactly($stream, int $bytes): string
    {
        $data = self::readChunk($stream, $bytes);
        if (strlen($data) !== $bytes) {
            throw new BackupException('This is not a backup file of this application.');
        }

        return $data;
    }
}

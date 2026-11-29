<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\Crypt;
use RuntimeException;

class BackupArchiveCipher
{
    private const MAGIC = "SOMITY-BACKUP-1\n";
    private const CHUNK_BYTES = 262144;
    private const FRAME_BYTES = 524288;
    private const LEGACY_BYTES = 16 * 1024 * 1024;

    public function encrypt($source, $target): void
    {
        $id = bin2hex(random_bytes(16));
        $this->write($target, self::MAGIC.$id."\n");
        $index = 0;

        while (! feof($source)) {
            $chunk = fread($source, self::CHUNK_BYTES);
            if ($chunk === false || ($chunk === '' && ! feof($source))) {
                throw new RuntimeException('Could not read SQL snapshot.');
            }
            if ($chunk !== '') {
                $this->write($target, Crypt::encryptString("$id:$index:data:".$chunk)."\n");
                $index++;
            }
        }

        $this->write($target, Crypt::encryptString("$id:$index:end")."\n");
    }

    public function decrypt($source, $target): void
    {
        if (fgets($source, strlen(self::MAGIC) + 1) !== self::MAGIC) {
            rewind($source);
            $legacy = stream_get_contents($source, self::LEGACY_BYTES + 1);
            if ($legacy === false || strlen($legacy) > self::LEGACY_BYTES) {
                throw new RuntimeException('Legacy archive exceeds its supported size.');
            }
            $this->write($target, Crypt::decryptString($legacy));

            return;
        }

        $header = fgets($source, 34);
        if ($header === false || ! preg_match('/\A[a-f0-9]{32}\n\z/', $header)) {
            throw new RuntimeException('Invalid encrypted archive header.');
        }

        $id = rtrim($header, "\n");
        for ($index = 0; ($line = fgets($source, self::FRAME_BYTES)) !== false; $index++) {
            if (! str_ends_with($line, "\n")) {
                throw new RuntimeException('Truncated encrypted archive frame.');
            }
            $frame = Crypt::decryptString(rtrim($line, "\n"));
            if ($frame === "$id:$index:end" && fgetc($source) === false && feof($source)) {
                return;
            }
            $prefix = "$id:$index:data:";
            if (! str_starts_with($frame, $prefix)) {
                throw new RuntimeException('Invalid encrypted archive frame sequence.');
            }
            $this->write($target, substr($frame, strlen($prefix)));
        }

        throw new RuntimeException('Encrypted archive has no authenticated end marker.');
    }

    private function write($stream, string $data): void
    {
        if (fwrite($stream, $data) !== strlen($data)) {
            throw new RuntimeException('Could not write complete backup frame.');
        }
    }
}

<?php

namespace App\Services\Import;

use RuntimeException;

/**
 * Pembaca ZIP kecil khusus untuk XLSX. Ekstensi zip tidak selalu ada di
 * server, jadi entri dibaca dari central directory lalu di-inflate sendiri.
 */
final class ZipReader
{
    /**
     * @return array<string, string> nama entri => isi
     */
    public static function read(string $path): array
    {
        $data = @file_get_contents($path);

        if ($data === false) {
            throw new RuntimeException('File tidak bisa dibaca.');
        }

        $end = strrpos($data, "PK\x05\x06");

        if ($end === false) {
            throw new RuntimeException('File bukan arsip XLSX yang sah.');
        }

        $entryCount = self::u16($data, $end + 10);
        $offset = self::u32($data, $end + 16);
        $entries = [];

        for ($index = 0; $index < $entryCount; $index++) {
            if (substr($data, $offset, 4) !== "PK\x01\x02") {
                throw new RuntimeException('Struktur arsip XLSX tidak dikenali.');
            }

            $method = self::u16($data, $offset + 10);
            $compressedSize = self::u32($data, $offset + 20);
            $nameLength = self::u16($data, $offset + 28);
            $extraLength = self::u16($data, $offset + 30);
            $commentLength = self::u16($data, $offset + 32);
            $localOffset = self::u32($data, $offset + 42);
            $name = str_replace('\\', '/', substr($data, $offset + 46, $nameLength));

            if ($compressedSize === 0xFFFFFFFF || $localOffset === 0xFFFFFFFF) {
                throw new RuntimeException('File XLSX terlalu besar untuk dibaca.');
            }

            if (substr($data, $localOffset, 4) !== "PK\x03\x04") {
                throw new RuntimeException('Entri arsip XLSX rusak.');
            }

            $localNameLength = self::u16($data, $localOffset + 26);
            $localExtraLength = self::u16($data, $localOffset + 28);
            $dataStart = $localOffset + 30 + $localNameLength + $localExtraLength;
            $raw = substr($data, $dataStart, $compressedSize);

            $contents = match ($method) {
                0 => $raw,
                8 => gzinflate($raw),
                default => throw new RuntimeException('Metode kompresi XLSX tidak didukung.'),
            };

            if ($contents === false) {
                throw new RuntimeException('Isi arsip XLSX gagal dibuka.');
            }

            $entries[$name] = $contents;

            $offset += 46 + $nameLength + $extraLength + $commentLength;
        }

        return $entries;
    }

    private static function u16(string $data, int $offset): int
    {
        return (int) unpack('v', substr($data, $offset, 2))[1];
    }

    private static function u32(string $data, int $offset): int
    {
        return (int) unpack('V', substr($data, $offset, 4))[1];
    }
}

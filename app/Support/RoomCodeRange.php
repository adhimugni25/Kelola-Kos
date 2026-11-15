<?php

namespace App\Support;

class RoomCodeRange
{
    /**
     * @return list<string>|null
     */
    public static function generate(string $firstCode, string $lastCode): ?array
    {
        $firstParts = self::splitCode($firstCode);
        $lastParts = self::splitCode($lastCode);

        if ($firstParts === null || $lastParts === null || $firstParts['before'] !== $lastParts['before'] || $firstParts['after'] !== $lastParts['after']) {
            return null;
        }

        $firstNumber = (int) $firstParts['digits'];
        $lastNumber = (int) $lastParts['digits'];
        if ($lastNumber < $firstNumber || $lastNumber - $firstNumber + 1 > 300) {
            return null;
        }

        $width = max(strlen($firstParts['digits']), strlen($lastParts['digits']));
        $codes = [];
        for ($number = $firstNumber; $number <= $lastNumber; $number++) {
            $codes[] = $firstParts['before'].str_pad((string) $number, $width, '0', STR_PAD_LEFT).$firstParts['after'];
        }

        return $codes;
    }

    /**
     * @return array{before: string, digits: string, after: string}|null
     */
    private static function splitCode(string $code): ?array
    {
        if (! preg_match('/^(.*?)(\d+)(.*?)$/u', $code, $matches)) {
            return null;
        }

        return [
            'before' => $matches[1],
            'digits' => $matches[2],
            'after' => $matches[3],
        ];
    }
}

<?php

namespace App\Services;

use App\Enums\PaymentChannelType;

class PaymentCatalog
{
    /**
     * @return array<string, array<int, array{code: string, label: string, provider: string, logo: string, type: string}>>
     */
    public static function grouped(): array
    {
        $grouped = [];

        foreach (config('kelola.payment_catalog', []) as $type => $entries) {
            $grouped[$type] = array_map(
                fn (array $entry): array => $entry + ['type' => $type],
                $entries,
            );
        }

        return $grouped;
    }

    /**
     * @return array<string, array{code: string, label: string, provider: string, logo: string, type: string}>
     */
    public static function flat(): array
    {
        $flat = [];

        foreach (self::grouped() as $entries) {
            foreach ($entries as $entry) {
                $flat[$entry['code']] = $entry;
            }
        }

        return $flat;
    }

    /**
     * @return array{code: string, label: string, provider: string, logo: string, type: string}|null
     */
    public static function find(string $code): ?array
    {
        return self::flat()[$code] ?? null;
    }

    public static function logoFor(PaymentChannelType|string|null $type, ?string $provider): ?string
    {
        $typeValue = $type instanceof PaymentChannelType ? $type->value : $type;

        foreach (self::flat() as $entry) {
            if ($entry['type'] === $typeValue && strcasecmp($entry['provider'], (string) $provider) === 0) {
                return $entry['logo'];
            }
        }

        return null;
    }
}

<?php

namespace ApeZakat\Calculator;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Nisab in minor units from the saved method. Never a hardcoded money amount.
 */
final class Nisab
{
    /**
     * @param array<string, mixed> $calculation
     */
    public static function minor(array $calculation, int $decimals): int
    {
        $method = (string) ($calculation['nisab_method'] ?? 'silver');
        $decimals = Money::clampDecimals($decimals);

        if ($method === 'manual') {
            return max(0, (int) (Money::parse((string) ($calculation['manual_nisab'] ?? ''), $decimals, '.', '') ?? 0));
        }

        $metal = $method === 'gold' ? 'gold' : 'silver';
        $milligrams = (int) (Money::parse((string) ($calculation[$metal . '_grams'] ?? ''), 3, '.', '') ?? 0);
        $price = (int) (Money::parse((string) ($calculation[$metal . '_price_per_gram'] ?? ''), $decimals, '.', '') ?? 0);

        return MetalValue::nisabFromGrams($milligrams, $price);
    }
}

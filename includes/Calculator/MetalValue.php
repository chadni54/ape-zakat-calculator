<?php

namespace ApeZakat\Calculator;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Converts a metal weight into minor currency units.
 *
 * Grams are milligrams (10.5 g = 10500). Gold purity is karat against 24.
 * Silver purity is fineness against 1000. Nisab uses pure-metal grams.
 */
final class MetalValue
{
    public static function fromWeight(int $milligrams, int $purity, int $purityBase, int $priceMinor): int
    {
        if ($milligrams <= 0 || $purity <= 0 || $purityBase <= 0 || $priceMinor <= 0) {
            return 0;
        }

        if ($purity > $purityBase) {
            $purity = $purityBase;
        }

        return Money::mulDivRound($milligrams, $purity * $priceMinor, 1000 * $purityBase);
    }

    public static function nisabFromGrams(int $milligrams, int $priceMinor): int
    {
        if ($milligrams <= 0 || $priceMinor <= 0) {
            return 0;
        }

        return Money::mulDivRound($milligrams, $priceMinor, 1000);
    }
}

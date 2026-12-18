<?php

namespace ApeZakat\Calculator;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Integer money helpers. Amounts are minor units (for example pence).
 *
 * Percents are hundredths of one percent: 2.5% is 250, 25% is 2500, 100% is 10000.
 */
final class Money
{
    public static function parse(string $raw, int $decimals, string $decimalSep = '.', string $thousandSep = ','): ?int
    {
        $raw = trim($raw);
        if ($raw === '') {
            return 0;
        }

        if (str_contains($raw, '-') || str_contains($raw, '+')) {
            return null;
        }

        $decimals = self::clampDecimals($decimals);

        if ($thousandSep !== '' && $thousandSep !== $decimalSep) {
            $raw = str_replace($thousandSep, '', $raw);
        }

        if ($decimalSep !== '.' && $decimalSep !== '') {
            $raw = str_replace($decimalSep, '.', $raw);
        }

        if (!preg_match('/^\d+(\.\d+)?$/', $raw)) {
            return null;
        }

        $parts = explode('.', $raw, 2);
        if (strlen($parts[0]) > 12) {
            return null;
        }

        $whole = (int) $parts[0];
        $frac = $parts[1] ?? '';
        $factor = 10 ** $decimals;

        if ($decimals === 0) {
            $minor = $whole;
            $next = $frac === '' ? 0 : (int) $frac[0];
            if ($next >= 5) {
                $minor++;
            }
            return $minor;
        }

        if (strlen($frac) <= $decimals) {
            $frac = str_pad($frac, $decimals, '0');
            return ($whole * $factor) + (int) $frac;
        }

        $keep = substr($frac, 0, $decimals);
        $next = (int) $frac[$decimals];
        $minor = ($whole * $factor) + (int) $keep;
        if ($next >= 5) {
            $minor++;
        }

        return $minor;
    }

    public static function percentHundredths(string $raw): ?int
    {
        $value = self::parse($raw, 2, '.', '');
        if ($value === null || $value > 10000) {
            return null;
        }

        return $value;
    }

    /**
     * Half-up integer (amount * numerator) / denominator.
     */
    public static function mulDivRound(int $amount, int $numerator, int $denominator): int
    {
        if ($denominator === 0 || $amount === 0 || $numerator === 0) {
            return 0;
        }

        $negative = ($amount < 0) !== ($numerator < 0);
        $amount = abs($amount);
        $numerator = abs($numerator);
        $result = intdiv(($amount * $numerator) + intdiv($denominator, 2), $denominator);

        return $negative ? -$result : $result;
    }

    public static function format(
        int $minor,
        int $decimals,
        string $decimalSep,
        string $thousandSep,
        string $symbol,
        string $position
    ): string {
        $decimals = self::clampDecimals($decimals);
        $negative = $minor < 0;
        $minor = abs($minor);
        $factor = $decimals > 0 ? (10 ** $decimals) : 1;
        $whole = $decimals > 0 ? intdiv($minor, $factor) : $minor;
        $fraction = $decimals > 0 ? str_pad((string) ($minor % $factor), $decimals, '0', STR_PAD_LEFT) : '';

        $wholeText = (string) $whole;
        if ($thousandSep !== '' && $thousandSep !== $decimalSep) {
            $wholeText = preg_replace('/\B(?=(\d{3})+(?!\d))/', $thousandSep, $wholeText) ?? $wholeText;
        }

        $body = $decimals > 0 ? $wholeText . $decimalSep . $fraction : $wholeText;
        if ($negative) {
            $body = '-' . $body;
        }

        if ($symbol === '') {
            return $body;
        }

        return $position === 'after' ? $body . $symbol : $symbol . $body;
    }

    public static function clampDecimals(int $decimals): int
    {
        return max(0, min(4, $decimals));
    }
}

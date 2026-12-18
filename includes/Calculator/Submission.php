<?php

namespace ApeZakat\Calculator;

if (!defined('ABSPATH')) {
    exit;
}

use ApeZakat\Settings;

/**
 * Turns a save request into engine input using server-side rules.
 */
final class Submission
{
    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $settings
     * @return array{input: array<string, mixed>, error: string}
     */
    public static function build(array $data, array $settings): array
    {
        $general = $settings['general'] ?? [];
        $calculation = $settings['calculation'] ?? [];
        $decimals = (int) ($general['decimal_places'] ?? 2);
        $decimalSep = (string) ($general['decimal_separator'] ?? '.');
        $thousandSep = (string) ($general['thousand_separator'] ?? ',');
        $assets = is_array($settings['assets'] ?? null) ? $settings['assets'] : [];
        $debts = is_array($settings['liabilities'] ?? null) ? $settings['liabilities'] : [];

        $lines = [];
        $debtLines = [];
        $customCount = 0;
        $error = '';

        $postedLines = is_array($data['lines'] ?? null) ? $data['lines'] : [];
        if (count($postedLines) > 80) {
            return ['input' => [], 'error' => 'too_many'];
        }

        foreach ($postedLines as $line) {
            if (!is_array($line)) {
                $error = 'invalid';
                break;
            }

            $group = self::key((string) ($line['group'] ?? ''));
            $bucket = self::key((string) ($line['bucket'] ?? ''));
            if ($group === '' || !isset($assets[$group]) || empty($assets[$group]['enabled'])) {
                continue;
            }

            if ($group === 'metals' && ($bucket === 'gold' || $bucket === 'silver')) {
                $amount = self::metalAmount($line, $bucket, $calculation, $decimals, $decimalSep, $thousandSep);
                if ($amount === null) {
                    $error = 'invalid';
                    break;
                }
                $lines[] = [
                    'group' => 'metals',
                    'bucket' => $bucket,
                    'amount' => $amount,
                    'percent' => Settings::percent($calculation, 'metals'),
                ];
                continue;
            }

            if ($bucket === 'custom') {
                if (empty($assets[$group]['allow_custom'])) {
                    continue;
                }
                $customCount++;
                $amount = self::money($line['amount'] ?? '', $decimals, $decimalSep, $thousandSep);
                if ($amount === null) {
                    $error = 'invalid';
                    break;
                }
                $lines[] = [
                    'group' => $group,
                    'bucket' => 'custom',
                    'amount' => $amount,
                    'percent' => 10000,
                ];
                continue;
            }

            if ($bucket === 'defined') {
                $index = isset($line['index']) ? (int) $line['index'] : -1;
                $extra = $assets[$group]['extra'][$index] ?? null;
                if (!is_array($extra)) {
                    continue;
                }
                $amount = self::money($line['amount'] ?? '', $decimals, $decimalSep, $thousandSep);
                if ($amount === null) {
                    $error = 'invalid';
                    break;
                }
                $lines[] = [
                    'group' => $group,
                    'bucket' => 'defined',
                    'amount' => $amount,
                    'percent' => !empty($extra['zakatable']) ? 10000 : 0,
                ];
                continue;
            }

            $percentKey = self::percentKey($group, $bucket);
            if ($percentKey === '') {
                continue;
            }

            $amount = self::money($line['amount'] ?? '', $decimals, $decimalSep, $thousandSep);
            if ($amount === null) {
                $error = 'invalid';
                break;
            }

            $lines[] = [
                'group' => $group,
                'bucket' => $bucket,
                'amount' => $amount,
                'percent' => Settings::percent($calculation, $percentKey),
            ];
        }

        $postedDebts = is_array($data['debts'] ?? null) ? $data['debts'] : [];
        if (count($postedDebts) > 80) {
            return ['input' => [], 'error' => 'too_many'];
        }

        $customDebtAllowed = false;
        foreach ($debts as $debt) {
            if (!empty($debt['enabled']) && !empty($debt['allow_custom'])) {
                $customDebtAllowed = true;
                break;
            }
        }

        foreach ($postedDebts as $debt) {
            if (!is_array($debt)) {
                $error = 'invalid';
                break;
            }

            $group = self::key((string) ($debt['group'] ?? ''));
            $bucket = self::key((string) ($debt['bucket'] ?? ''));
            if ($bucket === 'custom') {
                if (!$customDebtAllowed) {
                    continue;
                }
                $customCount++;
                $amount = self::money($debt['amount'] ?? '', $decimals, $decimalSep, $thousandSep);
                if ($amount === null) {
                    $error = 'invalid';
                    break;
                }
                $debtLines[] = [
                    'group' => 'custom',
                    'bucket' => 'custom',
                    'amount' => $amount,
                    'deductible' => true,
                ];
                continue;
            }

            if (!isset($debts[$group]) || empty($debts[$group]['enabled'])) {
                continue;
            }

            if ($bucket === 'defined') {
                $index = isset($debt['index']) ? (int) $debt['index'] : -1;
                $extra = $debts[$group]['extra'][$index] ?? null;
                if (!is_array($extra)) {
                    continue;
                }
                $amount = self::money($debt['amount'] ?? '', $decimals, $decimalSep, $thousandSep);
                if ($amount === null) {
                    $error = 'invalid';
                    break;
                }
                $debtLines[] = [
                    'group' => $group,
                    'bucket' => 'defined',
                    'amount' => $amount,
                    'deductible' => !empty($extra['zakatable']),
                ];
                continue;
            }

            if ($bucket !== $group) {
                continue;
            }

            $amount = self::money($debt['amount'] ?? '', $decimals, $decimalSep, $thousandSep);
            if ($amount === null) {
                $error = 'invalid';
                break;
            }

            $debtLines[] = [
                'group' => $group,
                'bucket' => $bucket,
                'amount' => $amount,
                'deductible' => !empty($debts[$group]['deductible']),
            ];
        }

        if ($customCount > 30) {
            return ['input' => [], 'error' => 'too_many'];
        }

        $hawlRequired = !empty($calculation['hawl_enabled']);

        return [
            'input' => [
                'lines' => $lines,
                'debts' => $debtLines,
                'nisab' => \ApeZakat\Settings::nisabMinor($settings),
                'rate_hundredths' => Settings::percent($calculation, 'rate_percent'),
                'hawl_required' => $hawlRequired,
                'hawl_met' => $hawlRequired ? !empty($data['hawl_met']) : true,
            ],
            'error' => $error,
        ];
    }

    /**
     * @param array<string, mixed> $line
     * @param array<string, mixed> $calculation
     */
    private static function metalAmount(array $line, string $metal, array $calculation, int $decimals, string $decimalSep, string $thousandSep): ?int
    {
        $mode = ($line['mode'] ?? '') === 'value' ? 'value' : 'weight';
        if ($mode === 'value') {
            return self::money($line['amount'] ?? '', $decimals, $decimalSep, $thousandSep);
        }

        $milligrams = self::money($line['grams'] ?? '', 3, $decimalSep, $thousandSep);
        if ($milligrams === null) {
            return null;
        }

        $purity = (int) ($line['purity'] ?? 0);
        $price = (int) (Money::parse((string) ($calculation[$metal . '_price_per_gram'] ?? ''), $decimals, '.', '') ?? 0);
        $base = $metal === 'gold' ? 24 : 1000;
        $allowed = $metal === 'gold' ? [24, 22, 21, 18, 14, 9] : [999, 925];
        if (!in_array($purity, $allowed, true)) {
            $purity = $allowed[0];
        }

        return MetalValue::fromWeight($milligrams, $purity, $base, $price);
    }

    private static function money($value, int $decimals, string $decimalSep, string $thousandSep): ?int
    {
        return Money::parse((string) $value, $decimals, $decimalSep, $thousandSep);
    }

    private static function percentKey(string $group, string $bucket): string
    {
        $map = [
            'cash' => ['cash' => 'cash'],
            'receivables' => ['receivables' => 'receivables'],
            'shares' => [
                'shares_resale' => 'shares_resale',
                'shares_investment' => 'shares_investment',
            ],
            'pensions' => [
                'pension_known' => 'pension_known',
                'pension_unknown' => 'pension_unknown',
            ],
            'isas' => [
                'isa_stocks' => 'isa_stocks',
                'isa_cash' => 'isa_cash',
            ],
            'crypto' => ['crypto' => 'crypto'],
            'business' => [
                'business_cash' => 'business_cash',
                'business_receivables' => 'business_receivables',
                'business_stock' => 'business_stock',
                'business_other' => 'business_other',
            ],
        ];

        return $map[$group][$bucket] ?? '';
    }

    private static function key(string $value): string
    {
        $value = strtolower(trim($value));
        $clean = preg_replace('/[^a-z0-9_\-]/', '', $value);

        return is_string($clean) ? $clean : '';
    }
}

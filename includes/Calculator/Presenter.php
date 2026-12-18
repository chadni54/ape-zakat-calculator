<?php

namespace ApeZakat\Calculator;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Formats an engine result for the summary screen and email.
 */
final class Presenter
{
    /**
     * @param array<string, mixed> $result
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    public static function present(array $result, array $settings): array
    {
        $general = $settings['general'] ?? [];
        $assets = is_array($settings['assets'] ?? null) ? $settings['assets'] : [];
        $groups = [];

        foreach ($assets as $key => $asset) {
            if (!is_array($asset) || !isset($result['groups'][$key])) {
                continue;
            }
            $groups[] = [
                'key' => (string) $key,
                'label' => (string) ($asset['title'] ?? $key),
                'minor' => (int) $result['groups'][$key],
                'amount' => self::money((int) $result['groups'][$key], $general),
            ];
        }

        $rate = (string) ($settings['calculation']['rate_percent'] ?? '2.5');

        return [
            'nisab' => self::money((int) ($result['nisab'] ?? 0), $general),
            'groups' => $groups,
            'total_assets' => self::money((int) ($result['total_assets'] ?? 0), $general),
            'liabilities' => self::money((int) ($result['deductible_liabilities'] ?? 0), $general),
            'net' => self::money((int) ($result['net'] ?? 0), $general),
            'rate' => $rate,
            'zakat' => self::money((int) ($result['zakat'] ?? 0), $general),
            'zakat_if_due' => self::money((int) ($result['zakat_if_due'] ?? 0), $general),
            'hawl_required' => !empty($result['hawl_required']),
            'hawl_met' => !empty($result['hawl_met']),
            'nisab_met' => !empty($result['nisab_met']),
        ];
    }

    /**
     * @param array<string, mixed> $general
     */
    public static function money(int $minor, array $general): string
    {
        return Money::format(
            $minor,
            (int) ($general['decimal_places'] ?? 2),
            (string) ($general['decimal_separator'] ?? '.'),
            (string) ($general['thousand_separator'] ?? ','),
            (string) ($general['currency_symbol'] ?? ''),
            (string) ($general['currency_position'] ?? 'before')
        );
    }
}

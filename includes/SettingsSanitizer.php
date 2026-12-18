<?php

namespace ApeZakat;

if (!defined('ABSPATH')) {
    exit;
}

use ApeZakat\Calculator\Money;

/**
 * Whitelist posted settings before they are stored.
 */
class SettingsSanitizer
{
    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $existing
     * @return array{settings: array<string, mixed>, errors: string[]}
     */
    public static function sanitize(array $input, array $existing, string $activeTab): array
    {
        $errors = [];
        $defaults = Settings::defaults();
        $existing = Settings::merge($defaults, $existing);

        $general = self::general(
            is_array($input['general'] ?? null) ? $input['general'] : [],
            $existing['general']
        );

        $calculation = self::calculation(
            is_array($input['calculation'] ?? null) ? $input['calculation'] : [],
            $existing['calculation'],
            (int) $general['decimal_places'],
            $activeTab === 'calculation',
            $errors
        );

        $assets = self::categories(
            is_array($input['assets'] ?? null) ? $input['assets'] : [],
            $existing['assets'],
            false
        );

        $liabilities = self::categories(
            is_array($input['liabilities'] ?? null) ? $input['liabilities'] : [],
            $existing['liabilities'],
            true
        );

        if ($activeTab === 'general') {
            $assets = self::applyEnabled($assets, $input['asset_enabled'] ?? []);
            $liabilities = self::applyEnabled($liabilities, $input['debt_enabled'] ?? []);
        }

        $design = self::design(
            is_array($input['design'] ?? null) ? $input['design'] : [],
            $existing['design'],
            $errors
        );

        $email = self::email(
            is_array($input['email'] ?? null) ? $input['email'] : [],
            $existing['email']
        );

        $advanced = self::advanced(
            is_array($input['advanced'] ?? null) ? $input['advanced'] : [],
            $existing['advanced']
        );

        return [
            'settings' => [
                'general' => $general,
                'calculation' => $calculation,
                'assets' => $assets,
                'liabilities' => $liabilities,
                'design' => $design,
                'email' => $email,
                'advanced' => $advanced,
            ],
            'errors' => $errors,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $existing
     * @return array<string, mixed>
     */
    private static function general(array $input, array $existing): array
    {
        $currency = strtoupper(sanitize_text_field((string) ($input['currency'] ?? $existing['currency'])));
        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            $currency = (string) $existing['currency'];
        }

        $decimal = self::separator($input['decimal_separator'] ?? $existing['decimal_separator'], '.');
        $thousand = self::separator($input['thousand_separator'] ?? $existing['thousand_separator'], ',');
        if ($decimal === $thousand) {
            $thousand = $decimal === ',' ? '.' : ',';
        }

        $position = ($input['currency_position'] ?? '') === 'after' ? 'after' : 'before';
        $symbol = self::text($input['currency_symbol'] ?? '', (string) $existing['currency_symbol'], 8);

        $live = Settings::donationCurrency();
        if ($live !== null) {
            $choices = Settings::currencyChoices();
            if (!isset($choices[$currency])) {
                $currency = $live['currency'];
            }
            Settings::saveDonationCurrency($currency, $position);
            $symbol = Settings::symbolForCode($currency);
        } elseif (isset(Settings::currencyChoices()[$currency])) {
            $symbol = Settings::symbolForCode($currency);
        }

        return [
            'enabled' => self::bool($input['enabled'] ?? false),
            'title' => self::text($input['title'] ?? '', (string) $existing['title'], 120),
            'description' => self::textarea($input['description'] ?? '', 500),
            'currency' => $currency,
            'currency_symbol' => $symbol,
            'currency_position' => $position,
            'decimal_separator' => $decimal,
            'thousand_separator' => $thousand,
            'decimal_places' => self::intBetween($input['decimal_places'] ?? 2, 0, 4),
            'show_progress' => self::bool($input['show_progress'] ?? false),
            'show_back' => self::bool($input['show_back'] ?? false),
            'enable_save' => self::bool($input['enable_save'] ?? false),
            'enable_email' => self::bool($input['enable_email'] ?? false),
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $existing
     * @param string[] $errors
     * @return array<string, mixed>
     */
    private static function calculation(array $input, array $existing, int $decimals, bool $enforceNisab, array &$errors): array
    {
        $method = (string) ($input['nisab_method'] ?? 'silver');
        if (!in_array($method, ['silver', 'gold', 'manual'], true)) {
            $method = 'silver';
        }

        $rate = Money::percentHundredths((string) ($input['rate_percent'] ?? ''));
        if ($rate === null || $rate < 10 || $rate > 1000) {
            $errors[] = __('Zakat percentage must be between 0.1 and 10.', 'ape-zakat-calculator');
            $rateText = (string) $existing['rate_percent'];
        } else {
            $rateText = self::canonicalPercent($rate);
        }

        $clean = $existing;
        $clean['rate_percent'] = $rateText;
        $clean['nisab_method'] = $method;
        $clean['hawl_enabled'] = self::bool($input['hawl_enabled'] ?? false);
        $clean['gold_grams'] = self::decimalText($input['gold_grams'] ?? '', (string) $existing['gold_grams'], 3);
        $clean['silver_grams'] = self::decimalText($input['silver_grams'] ?? '', (string) $existing['silver_grams'], 3);
        $clean['gold_price_per_gram'] = self::decimalText($input['gold_price_per_gram'] ?? '', (string) $existing['gold_price_per_gram'], $decimals);
        $clean['silver_price_per_gram'] = self::decimalText($input['silver_price_per_gram'] ?? '', (string) $existing['silver_price_per_gram'], $decimals);
        $clean['manual_nisab'] = self::decimalText($input['manual_nisab'] ?? '', (string) $existing['manual_nisab'], $decimals);

        $priceKey = $method === 'gold' ? 'gold_price_per_gram' : 'silver_price_per_gram';
        $price = Money::parse((string) $clean[$priceKey], $decimals, '.', '');
        $manual = Money::parse((string) $clean['manual_nisab'], $decimals, '.', '');

        if ($enforceNisab && $method === 'manual' && ($manual === null || $manual <= 0)) {
            $errors[] = __('Enter a manual nisab greater than zero, or choose gold or silver.', 'ape-zakat-calculator');
            $clean['nisab_method'] = (string) $existing['nisab_method'];
            $clean['manual_nisab'] = (string) $existing['manual_nisab'];
        }

        if ($enforceNisab && $method !== 'manual' && ($price === null || $price <= 0)) {
            $errors[] = __('Enter a price per gram greater than zero for the selected nisab metal.', 'ape-zakat-calculator');
            $clean['nisab_method'] = (string) $existing['nisab_method'];
            $clean[$priceKey] = (string) $existing[$priceKey];
        }

        $percentKeys = [
            'cash',
            'receivables',
            'metals',
            'shares_resale',
            'shares_investment',
            'pension_known',
            'pension_unknown',
            'isa_stocks',
            'isa_cash',
            'crypto',
            'business_cash',
            'business_receivables',
            'business_stock',
            'business_other',
        ];

        foreach ($percentKeys as $key) {
            $percent = Money::percentHundredths((string) ($input[$key] ?? ''));
            if ($percent === null) {
                $errors[] = __('Eligibility percentages must be between 0 and 100.', 'ape-zakat-calculator');
                $clean[$key] = (string) $existing[$key];
                continue;
            }
            $clean[$key] = self::canonicalPercent($percent);
        }

        $priceChanged = (string) $clean['gold_price_per_gram'] !== (string) $existing['gold_price_per_gram']
            || (string) $clean['silver_price_per_gram'] !== (string) $existing['silver_price_per_gram']
            || (string) $clean['manual_nisab'] !== (string) $existing['manual_nisab']
            || (string) $clean['nisab_method'] !== (string) $existing['nisab_method'];

        $clean['prices_updated_at'] = $priceChanged ? gmdate('c') : (string) ($existing['prices_updated_at'] ?? '');

        return $clean;
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $existing
     * @return array<string, mixed>
     */
    private static function categories(array $input, array $existing, bool $debts): array
    {
        $clean = [];

        foreach ($existing as $key => $current) {
            if (!is_array($current)) {
                continue;
            }

            $posted = is_array($input[$key] ?? null) ? $input[$key] : [];
            $row = [
                'enabled' => self::bool($posted['enabled'] ?? false),
                'title' => self::text($posted['title'] ?? '', (string) ($current['title'] ?? $key), 80),
                'description' => self::textarea($posted['description'] ?? '', 600),
                'allow_custom' => self::bool($posted['allow_custom'] ?? false),
                'extra' => self::extraFields($posted['extra'] ?? []),
            ];

            if ($debts) {
                $row['deductible'] = self::bool($posted['deductible'] ?? false);
            }

            if ($key === 'business' && !$debts) {
                $basis = ($posted['stock_basis'] ?? '') === 'cost' ? 'cost' : 'retail';
                $row['stock_basis'] = $basis;
            }

            if ($key === 'metals') {
                $row['stock_basis'] = '';
            }

            $clean[$key] = $row;
        }

        return $clean;
    }

    /**
     * @param mixed $posted
     * @return array<int, array{label: string, zakatable: bool}>
     */
    private static function extraFields($posted): array
    {
        if (!is_array($posted)) {
            return [];
        }

        $fields = [];
        foreach ($posted as $field) {
            if (!is_array($field)) {
                continue;
            }
            $label = sanitize_text_field((string) ($field['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $fields[] = [
                'label' => function_exists('mb_substr') ? mb_substr($label, 0, 80) : substr($label, 0, 80),
                'zakatable' => self::bool($field['zakatable'] ?? false),
            ];
            if (count($fields) >= 5) {
                break;
            }
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $categories
     * @param mixed $posted
     * @return array<string, mixed>
     */
    private static function applyEnabled(array $categories, $posted): array
    {
        if (!is_array($posted)) {
            return $categories;
        }

        foreach ($categories as $key => $row) {
            if (!is_array($row)) {
                continue;
            }
            $categories[$key]['enabled'] = self::bool($posted[$key] ?? false);
        }

        return $categories;
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $existing
     * @param string[] $errors
     * @return array<string, mixed>
     */
    private static function design(array $input, array $existing, array &$errors): array
    {
        $colors = [
            'primary',
            'secondary',
            'button_bg',
            'button_text',
            'heading',
            'text',
            'page_bg',
            'card_bg',
            'border',
            'progress',
        ];

        $clean = $existing;
        foreach ($colors as $key) {
            $clean[$key] = self::color((string) ($input[$key] ?? ''), (string) $existing[$key]);
        }

        if (self::contrastRatio($clean['button_text'], $clean['button_bg']) < 4.5) {
            $errors[] = __('Button text and button background do not meet contrast requirements. The previous button colours were kept.', 'ape-zakat-calculator');
            $clean['button_text'] = (string) $existing['button_text'];
            $clean['button_bg'] = (string) $existing['button_bg'];
        }

        $clean['radius'] = self::intBetween($input['radius'] ?? 12, 0, 32);
        $clean['input_height'] = self::intBetween($input['input_height'] ?? 48, 36, 64);
        $clean['button_height'] = self::intBetween($input['button_height'] ?? 48, 36, 64);
        $clean['container_width'] = self::intBetween($input['container_width'] ?? 720, 320, 1200);
        $clean['font_size'] = self::intBetween($input['font_size'] ?? 16, 14, 22);

        return $clean;
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $existing
     * @return array<string, mixed>
     */
    private static function email(array $input, array $existing): array
    {
        $from = sanitize_email((string) ($input['from_address'] ?? ''));
        $body = wp_kses_post((string) ($input['body'] ?? ''));
        if (trim(wp_strip_all_tags($body)) === '') {
            $body = (string) $existing['body'];
        }

        return [
            'enabled' => self::bool($input['enabled'] ?? false),
            'subject' => self::text($input['subject'] ?? '', (string) $existing['subject'], 140),
            'from_name' => self::text($input['from_name'] ?? '', '', 80),
            'from_address' => $from,
            'body' => $body,
            'notify_admin' => self::bool($input['notify_admin'] ?? false),
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $existing
     * @return array<string, mixed>
     */
    private static function advanced(array $input, array $existing): array
    {
        return [
            'debug' => self::bool($input['debug'] ?? false),
            'retention_days' => self::intBetween($input['retention_days'] ?? 365, 1, 3650),
            'rest_enabled' => self::bool($input['rest_enabled'] ?? false),
            'custom_css' => self::css((string) ($input['custom_css'] ?? '')),
        ];
    }

    /**
     * @param mixed $value
     */
    private static function bool($value): bool
    {
        return $value === true || $value === 1 || $value === '1' || $value === 'true' || $value === 'on';
    }

    private static function text($value, string $fallback, int $max): string
    {
        $text = sanitize_text_field((string) $value);
        if ($text === '') {
            $text = $fallback;
        }

        return function_exists('mb_substr') ? mb_substr($text, 0, $max) : substr($text, 0, $max);
    }

    private static function textarea($value, int $max): string
    {
        $text = sanitize_textarea_field((string) $value);

        return function_exists('mb_substr') ? mb_substr($text, 0, $max) : substr($text, 0, $max);
    }

    private static function separator($value, string $fallback): string
    {
        $text = (string) $value;
        if ($text === '' || strlen($text) > 1) {
            return $fallback;
        }

        return $text;
    }

    /**
     * @param mixed $value
     */
    private static function intBetween($value, int $min, int $max): int
    {
        $number = (int) $value;
        if ($number < $min) {
            return $min;
        }
        if ($number > $max) {
            return $max;
        }

        return $number;
    }

    private static function decimalText($value, string $fallback, int $decimals): string
    {
        $raw = trim(sanitize_text_field((string) $value));
        if ($raw === '') {
            return '';
        }

        $parsed = Money::parse($raw, $decimals, '.', '');
        if ($parsed === null) {
            return $fallback;
        }

        return self::canonicalDecimal($parsed, $decimals);
    }

    private static function canonicalPercent(int $hundredths): string
    {
        $whole = intdiv($hundredths, 100);
        $fraction = $hundredths % 100;
        if ($fraction === 0) {
            return (string) $whole;
        }

        return $whole . '.' . rtrim(str_pad((string) $fraction, 2, '0', STR_PAD_LEFT), '0');
    }

    private static function canonicalDecimal(int $minor, int $decimals): string
    {
        $decimals = Money::clampDecimals($decimals);
        if ($decimals === 0) {
            return (string) $minor;
        }

        $factor = 10 ** $decimals;
        $whole = intdiv($minor, $factor);
        $fraction = str_pad((string) ($minor % $factor), $decimals, '0', STR_PAD_LEFT);
        $fraction = rtrim($fraction, '0');
        if ($fraction === '') {
            return (string) $whole;
        }

        return $whole . '.' . $fraction;
    }

    private static function color(string $value, string $fallback): string
    {
        $color = sanitize_hex_color($value);

        return $color ?: $fallback;
    }

    private static function css(string $css): string
    {
        $css = wp_strip_all_tags($css);
        $css = str_ireplace('</style', '', $css);
        if (preg_match('/javascript\s*:|expression\s*\(|@import|behavior\s*:|-moz-binding|url\s*\(\s*[\'"]?\s*javascript/i', $css)) {
            return '';
        }

        return function_exists('mb_substr') ? mb_substr($css, 0, 5000) : substr($css, 0, 5000);
    }

    private static function contrastRatio(string $hexA, string $hexB): float
    {
        $lighter = max(self::luminance($hexA), self::luminance($hexB));
        $darker = min(self::luminance($hexA), self::luminance($hexB));

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    private static function luminance(string $hex): float
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return 0;
        }

        $channels = [
            hexdec(substr($hex, 0, 2)) / 255,
            hexdec(substr($hex, 2, 2)) / 255,
            hexdec(substr($hex, 4, 2)) / 255,
        ];

        $linear = array_map(static function (float $channel): float {
            return $channel <= 0.03928
                ? $channel / 12.92
                : (($channel + 0.055) / 1.055) ** 2.4;
        }, $channels);

        return (0.2126 * $linear[0]) + (0.7152 * $linear[1]) + (0.0722 * $linear[2]);
    }
}

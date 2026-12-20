<?php

namespace ApeZakat;

if (!defined('ABSPATH')) {
    exit;
}

use ApeZakat\Calculator\Money;
use ApeZakat\Calculator\Nisab;

/**
 * Default and stored calculator settings.
 */
class Settings
{
    public const OPTION = 'ape_zakat_settings';

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'general' => [
                'enabled' => true,
                'title' => 'Zakat calculator',
                'description' => 'Work out an estimate of the zakat due on your wealth. This is a calculation aid, not a religious ruling.',
                'currency' => 'GBP',
                'currency_symbol' => '£',
                'currency_position' => 'before',
                'decimal_separator' => '.',
                'thousand_separator' => ',',
                'decimal_places' => 2,
                'show_progress' => true,
                'show_back' => true,
                'enable_save' => true,
                'enable_email' => true,
            ],
            'calculation' => [
                'rate_percent' => '2.5',
                'nisab_method' => 'silver',
                'gold_grams' => '87.48',
                'silver_grams' => '612.36',
                'gold_price_per_gram' => '',
                'silver_price_per_gram' => '',
                'manual_nisab' => '',
                'hawl_enabled' => true,
                'prices_updated_at' => '',
                'cash' => '100',
                'receivables' => '100',
                'metals' => '100',
                'shares_resale' => '100',
                'shares_investment' => '25',
                'pension_known' => '100',
                'pension_unknown' => '25',
                'isa_stocks' => '25',
                'isa_cash' => '100',
                'crypto' => '100',
                'business_cash' => '100',
                'business_receivables' => '100',
                'business_stock' => '100',
                'business_other' => '100',
            ],
            'assets' => self::assetDefaults(),
            'liabilities' => self::liabilityDefaults(),
            'email' => [
                'enabled' => true,
                'subject' => 'Your zakat calculation',
                'from_name' => '',
                'from_address' => '',
                'body' => "Your zakat calculation\n\nToday's nisab: {nisab}\nWhat you have: {total_assets}\nMinus what you owe: {liabilities}\nNet wealth: {net}\nZakat ({rate}): {zakat}\n\nOpen your private link:\n{link}\n\nThis message was sent because you asked to save a calculation.",
                'notify_admin' => false,
            ],
            'advanced' => [
                'debug' => false,
                'retention_days' => 365,
                'rest_enabled' => true,
                'custom_css' => '',
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function assetDefaults(): array
    {
        return [
            'cash' => self::asset(
                'Cash',
                'Include physical cash and money in your bank accounts.',
                true
            ),
            'receivables' => self::asset(
                'Money owed to me',
                'Include money you expect to receive. Leave out debts you do not expect to be repaid.',
                true
            ),
            'metals' => self::asset(
                'Gold and silver',
                'Enter a weight or a market value. Weight uses the gold and silver prices from the calculation settings, adjusted for purity.',
                true,
                ['stock_basis' => '']
            ),
            'shares' => self::asset(
                'Shares',
                'Shares bought to resell are counted in full. Shares held as a longer-term investment use the investment percentage, because the zakatable portion of the company is often unknown.',
                true
            ),
            'pensions' => self::asset(
                'Pensions',
                'If you know the part of your pension on which zakat is due, enter that amount. If you do not, enter the pot value and the calculator applies the unknown-pension percentage.',
                false
            ),
            'isas' => self::asset(
                'ISAs and trusts',
                'Cash ISAs are counted in full. Stocks and shares ISAs, junior ISAs held in investments, and child trust funds use the stocks percentage.',
                true
            ),
            'crypto' => self::asset(
                'Crypto',
                'Enter each cryptocurrency at its current market value.',
                false
            ),
            'business' => self::asset(
                'Business assets',
                'Include business cash, money owed to the business, stock, and other zakatable business assets.',
                true,
                ['stock_basis' => 'retail']
            ),
        ];
    }

    /**
     * @param array<string, mixed> $extra
     * @return array<string, mixed>
     */
    private static function asset(string $title, string $description, bool $allowCustom, array $extra = []): array
    {
        return array_merge([
            'enabled' => true,
            'title' => $title,
            'description' => $description,
            'allow_custom' => $allowCustom,
            'extra' => [],
        ], $extra);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function liabilityDefaults(): array
    {
        return [
            'mortgage' => self::debt(
                'Mortgage',
                'Enter only the repayments due within the next 12 lunar months, not the full outstanding balance.',
                true
            ),
            'personal_loans' => self::debt(
                'Personal loans',
                'Enter only the repayments due within the next 12 lunar months, not the full outstanding balance.',
                true
            ),
            'credit_card' => self::debt(
                'Credit card',
                'Enter the balance you owe now.',
                true
            ),
            'utility' => self::debt(
                'Utility bills',
                'Enter the bills you owe now.',
                true
            ),
            'overdraft' => self::debt(
                'Overdraft',
                'Enter the amount you are overdrawn now.',
                true
            ),
            'business' => self::debt(
                'Business liabilities',
                'Enter business liabilities that are due now and relate to the business assets you included.',
                true
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function debt(string $title, string $description, bool $deductible): array
    {
        return [
            'enabled' => true,
            'title' => $title,
            'description' => $description,
            'deductible' => $deductible,
            'allow_custom' => true,
            'extra' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function get(): array
    {
        $saved = get_option(self::OPTION, []);
        $defaults = self::defaults();

        if (!is_array($saved) || $saved === []) {
            $defaults['general'] = array_merge($defaults['general'], self::currencySeed());

            return self::withDonationCurrency($defaults);
        }

        $settings = self::withDonationCurrency(self::merge($defaults, $saved));
        $settings['assets'] = self::assetDefaults();
        $settings['liabilities'] = self::liabilityDefaults();

        return $settings;
    }

    /**
     * @param array<string, mixed> $settings
     */
    public static function update(array $settings): void
    {
        update_option(self::OPTION, $settings, false);
    }

    /**
     * Live Colors & Style values from Ape Donate settings.
     *
     * @return array{button: string, button_text: string, font: string, radius: int}
     */
    public static function donationStyle(): array
    {
        $color = get_option('ape_donate_settings_color', []);
        if (!is_array($color)) {
            $color = [];
        }

        $button = sanitize_hex_color((string) ($color['primary_btn'] ?? '')) ?: '#F16043';
        $buttonText = sanitize_hex_color((string) ($color['primary_btn_text'] ?? '')) ?: '#FFFFFF';
        $font = sanitize_text_field((string) ($color['fontFamily'] ?? ''));
        $font = preg_replace('/[^a-zA-Z0-9 \-,"\']/', '', $font) ?? '';
        if ($font === '') {
            $font = 'Open Sans, sans-serif';
        }

        $radius = isset($color['button_border_radius']) ? (int) $color['button_border_radius'] : 8;
        if ($radius < 0) {
            $radius = 0;
        }
        if ($radius > 32) {
            $radius = 32;
        }

        return [
            'button' => $button,
            'button_text' => $buttonText,
            'font' => $font,
            'radius' => $radius,
        ];
    }

    /**
     * Live currency from Ape Donate general settings.
     *
     * @return array{currency: string, currency_symbol: string, currency_position: string, currency_name: string}|null
     */
    public static function donationCurrency(): ?array
    {
        $general = get_option('ape_donate_settings_general', null);
        if (!is_array($general) || !array_key_exists('currency', $general)) {
            return null;
        }

        $code = strtoupper(sanitize_text_field((string) $general['currency']));
        if (!preg_match('/^[A-Z]{3}$/', $code)) {
            $code = 'GBP';
        }

        $position = isset($general['currency_position']) && strcasecmp((string) $general['currency_position'], 'After') === 0
            ? 'after'
            : 'before';

        $symbol = self::symbolForCode($code);
        $choices = self::currencyChoices();
        $name = $choices[$code] ?? $code;

        return [
            'currency' => $code,
            'currency_symbol' => $symbol,
            'currency_position' => $position,
            'currency_name' => $name,
        ];
    }

    /**
     * Currency names keyed by code, matching the Ape Donate list.
     *
     * @return array<string, string>
     */
    public static function currencyChoices(): array
    {
        if (class_exists(\ApeDonate\Helpers\Currency::class)) {
            $all = \ApeDonate\Helpers\Currency::getAll();
            if (is_array($all)) {
                $choices = [];
                foreach ($all as $code => $name) {
                    $code = strtoupper((string) $code);
                    if (preg_match('/^[A-Z]{3}$/', $code) && is_string($name) && $name !== '') {
                        $choices[$code] = $name;
                    }
                }
                if ($choices !== []) {
                    return $choices;
                }
            }
        }

        return [
            'GBP' => 'British Pound',
            'USD' => 'United States Dollar',
            'EUR' => 'Euro',
        ];
    }

    public static function symbolForCode(string $code): string
    {
        $code = strtoupper($code);
        $symbol = $code === 'GBP' ? '£' : '';
        if (class_exists(\ApeDonate\Helpers\Currency::class)) {
            $resolved = \ApeDonate\Helpers\Currency::symbolFor($code);
            if (is_string($resolved) && $resolved !== '') {
                $symbol = $resolved;
            }
        }

        return $symbol !== '' ? $symbol : $code;
    }

    public static function saveDonationCurrency(string $code, ?string $position = null): void
    {
        $general = get_option('ape_donate_settings_general', null);
        if (!is_array($general)) {
            return;
        }

        $changed = false;
        if (($general['currency'] ?? '') !== $code) {
            $general['currency'] = $code;
            $changed = true;
        }

        if ($position === 'before' || $position === 'after') {
            $stored = $position === 'after' ? 'After' : 'Before';
            if (($general['currency_position'] ?? '') !== $stored) {
                $general['currency_position'] = $stored;
                $changed = true;
            }
        }

        if ($changed) {
            update_option('ape_donate_settings_general', $general);
        }
    }

    /**
     * @return array<string, string>
     */
    public static function currencySeed(): array
    {
        $live = self::donationCurrency();
        if ($live === null) {
            return [
                'currency' => 'GBP',
                'currency_symbol' => '£',
                'currency_position' => 'before',
            ];
        }

        return [
            'currency' => $live['currency'],
            'currency_symbol' => $live['currency_symbol'],
            'currency_position' => $live['currency_position'],
        ];
    }

    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    private static function withDonationCurrency(array $settings): array
    {
        $live = self::donationCurrency();
        if ($live === null || !isset($settings['general']) || !is_array($settings['general'])) {
            return $settings;
        }

        $settings['general']['currency'] = $live['currency'];
        $settings['general']['currency_symbol'] = $live['currency_symbol'];
        $settings['general']['currency_position'] = $live['currency_position'];

        return $settings;
    }

    /**
     * @param array<string, mixed> $defaults
     * @param array<string, mixed> $saved
     * @return array<string, mixed>
     */
    public static function merge(array $defaults, array $saved): array
    {
        foreach ($defaults as $key => $value) {
            if (!array_key_exists($key, $saved)) {
                continue;
            }

            if (is_array($value) && is_array($saved[$key]) && self::isAssoc($value)) {
                $defaults[$key] = self::merge($value, $saved[$key]);
                continue;
            }

            $defaults[$key] = $saved[$key];
        }

        return $defaults;
    }

    /**
     * @param array<mixed> $array
     */
    private static function isAssoc(array $array): bool
    {
        if ($array === []) {
            return false;
        }

        return array_keys($array) !== range(0, count($array) - 1);
    }

    /**
     * @param array<string, mixed> $settings
     */
    public static function nisabMinor(array $settings): int
    {
        $decimals = (int) ($settings['general']['decimal_places'] ?? 2);

        return Nisab::minor($settings['calculation'] ?? [], $decimals);
    }

    /**
     * @param array<string, mixed> $calculation
     */
    public static function percent(array $calculation, string $key): int
    {
        $value = Money::percentHundredths((string) ($calculation[$key] ?? '0'));

        return $value ?? 0;
    }
}

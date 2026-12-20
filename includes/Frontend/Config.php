<?php

namespace ApeZakat\Frontend;

if (!defined('ABSPATH')) {
    exit;
}

use ApeZakat\Calculator\Money;
use ApeZakat\Settings;

/**
 * Public configuration for one calculator instance.
 */
class Config
{
    /**
     * @param array<string, mixed> $settings
     * @param array<string, string> $attributes
     * @return array<string, mixed>
     */
    public static function build(array $settings, array $attributes, string $pageUrl): array
    {
        $general = $settings['general'];
        $calculation = $settings['calculation'];
        $decimals = (int) $general['decimal_places'];
        $currency = strtoupper($attributes['currency'] ?? '');
        if (!preg_match('/^[A-Z]{3}$/', $currency) || $currency !== (string) $general['currency']) {
            $currency = (string) $general['currency'];
        }

        $nisab = Settings::nisabMinor($settings);
        $assets = [];
        foreach (Settings::assetDefaults() as $key => $asset) {
            if (empty($asset['enabled'])) {
                continue;
            }
            $assets[] = [
                'key' => $key,
                'title' => (string) $asset['title'],
                'description' => (string) $asset['description'],
                'allowCustom' => !empty($asset['allow_custom']),
                'fields' => self::fields((string) $key, $asset, $calculation, $decimals),
            ];
        }

        $debts = [];
        foreach (Settings::liabilityDefaults() as $key => $debt) {
            if (empty($debt['enabled'])) {
                continue;
            }
            $debts[] = [
                'key' => $key,
                'title' => (string) $debt['title'],
                'description' => (string) $debt['description'],
                'deductible' => !empty($debt['deductible']),
                'allowCustom' => !empty($debt['allow_custom']),
                'extra' => self::extra($debt['extra'] ?? []),
            ];
        }

        $style = Settings::donationStyle();
        $font = $style['font'];
        $donateGeneral = get_option('ape_donate_settings_general', []);
        if (!is_array($donateGeneral)) {
            $donateGeneral = [];
        }
        $orgName = class_exists(\ApeDonate\Helpers\DonationViewHelper::class)
            ? \ApeDonate\Helpers\DonationViewHelper::organizationName($donateGeneral)
            : (string) get_bloginfo('name');
        $orgAddress = class_exists(\ApeDonate\Helpers\DonationViewHelper::class)
            ? \ApeDonate\Helpers\DonationViewHelper::organizationAddress($donateGeneral)
            : '';

        return [
            'restUrl' => esc_url_raw(rest_url('ape-zakat/v1/')),
            'nonce' => wp_create_nonce('apezk_public'),
            'pageUrl' => esc_url_raw($pageUrl),
            'saveEnabled' => !empty($general['enable_save']) && !empty($settings['advanced']['rest_enabled']),
            'emailEnabled' => !empty($general['enable_email']) && !empty($settings['email']['enabled']),
            'showProgress' => !empty($general['show_progress']),
            'showBack' => !empty($general['show_back']),
            'hawlEnabled' => !empty($calculation['hawl_enabled']),
            'title' => (string) Settings::defaults()['general']['title'],
            'description' => (string) Settings::defaults()['general']['description'],
            'fontFamily' => $font,
            'orgName' => $orgName,
            'orgAddress' => $orgAddress,
            'accent' => $style['button'],
            'dateLabel' => (string) wp_date((string) get_option('date_format')),
            'currency' => [
                'code' => $currency,
                'symbol' => (string) $general['currency_symbol'],
                'position' => (string) $general['currency_position'],
                'decimal' => (string) $general['decimal_separator'],
                'thousand' => (string) $general['thousand_separator'],
                'places' => $decimals,
            ],
            'nisabMinor' => $nisab,
            'nisabReady' => $nisab > 0,
            'rateHundredths' => Settings::percent($calculation, 'rate_percent'),
            'rateLabel' => (string) $calculation['rate_percent'],
            'assets' => $assets,
            'debts' => $debts,
            'strings' => [
                'own' => __('What I own', 'ape-zakat-calculator'),
                'owe' => __('What I owe', 'ape-zakat-calculator'),
                'ownHelp' => __('Choose every type of wealth you want to include. You can select more than one.', 'ape-zakat-calculator'),
                'next' => __('Next', 'ape-zakat-calculator'),
                'back' => __('Back', 'ape-zakat-calculator'),
                'step' => __('Step %1$s of %2$s', 'ape-zakat-calculator'),
                'chooseOne' => __('Select at least one type of wealth.', 'ape-zakat-calculator'),
                'add' => __('Add another', 'ape-zakat-calculator'),
                'remove' => __('Remove', 'ape-zakat-calculator'),
                'name' => __('Name', 'ape-zakat-calculator'),
                'amount' => __('Amount', 'ape-zakat-calculator'),
                'weight' => __('Weight', 'ape-zakat-calculator'),
                'value' => __('Value', 'ape-zakat-calculator'),
                'grams' => __('Grams', 'ape-zakat-calculator'),
                'purity' => __('Purity', 'ape-zakat-calculator'),
                'invalid' => __('Enter a valid amount.', 'ape-zakat-calculator'),
                'nisab' => __("Today's nisab", 'ape-zakat-calculator'),
                'youHave' => __('You have', 'ape-zakat-calculator'),
                'total' => __('Total assets', 'ape-zakat-calculator'),
                'deductible' => __('Deductible liabilities', 'ape-zakat-calculator'),
                'net' => __('Net wealth', 'ape-zakat-calculator'),
                'zakat' => __('Zakat', 'ape-zakat-calculator'),
                'doneTitle' => __('All done!', 'ape-zakat-calculator'),
                'doneText' => __("Here's a summary of the information you've provided and how much zakat you need to give.", 'ape-zakat-calculator'),
                'hawlYes' => __('Yes, this wealth has been held for one lunar year', 'ape-zakat-calculator'),
                'hawlNo' => __('No, the lunar year is not complete', 'ape-zakat-calculator'),
                'hawlQuestion' => __('Has this wealth been in your possession for one full lunar year?', 'ape-zakat-calculator'),
                'hawlNote' => __('Zakat is not yet payable. The figure below is what would be due once the lunar year is complete.', 'ape-zakat-calculator'),
                'belowNisab' => __('Net wealth is below nisab, so zakat payable is zero.', 'ape-zakat-calculator'),
                'disclaimer' => __('This calculator applies the percentages chosen by this organisation. It is an aid, not a religious ruling.', 'ape-zakat-calculator'),
                'save' => __('Save your calculation', 'ape-zakat-calculator'),
                'skip' => __('Continue without saving', 'ape-zakat-calculator'),
                'downloadPdf' => __('Download PDF', 'ape-zakat-calculator'),
                'pdfSubtitle' => __('Zakat Calculation Summary', 'ape-zakat-calculator'),
                'pdfTitle' => __('Your zakat calculation', 'ape-zakat-calculator'),
                'date' => __('Date', 'ape-zakat-calculator'),
                'pdfContinued' => __('Zakat calculation continued', 'ape-zakat-calculator'),
                'kept' => __('Nothing was saved.', 'ape-zakat-calculator'),
                'email' => __('Email address', 'ape-zakat-calculator'),
                'emailPlaceholder' => __('Enter your email address', 'ape-zakat-calculator'),
                'saveLead' => __('Enter an email address and we will send you a link to this calculation. You can use this email later to open the most recent calculation.', 'ape-zakat-calculator'),
                'consent' => __('You can email me about future appeals. This is separate from saving the calculation.', 'ape-zakat-calculator'),
                'send' => __('Email my calculation', 'ape-zakat-calculator'),
                'saving' => __('Saving…', 'ape-zakat-calculator'),
                'edit' => __('Edit', 'ape-zakat-calculator'),
                'notDeducted' => __('This amount is recorded but is not deducted under the current settings.', 'ape-zakat-calculator'),
                'priceMissing' => __('No metal price is set, so a weight cannot be valued. Switch to value, or ask the site owner to set the price.', 'ape-zakat-calculator'),
                'knownPension' => __('I know the amount of my pension on which zakat is payable', 'ape-zakat-calculator'),
                'unknownPension' => __('I do not know the amount of my pension on which zakat is payable', 'ape-zakat-calculator'),
                'cryptoName' => __('Cryptocurrency name', 'ape-zakat-calculator'),
                'addCrypto' => __('Add another cryptocurrency', 'ape-zakat-calculator'),
                'code' => __('Private code', 'ape-zakat-calculator'),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $asset
     * @param array<string, mixed> $calculation
     * @return array<int, array<string, mixed>>
     */
    private static function fields(string $key, array $asset, array $calculation, int $decimals): array
    {
        $fields = [];
        $map = [
            'cash' => [
                ['in_hand', __('Cash in hand', 'ape-zakat-calculator'), 'cash'],
                ['in_bank', __('Cash in bank accounts', 'ape-zakat-calculator'), 'cash'],
            ],
            'receivables' => [
                ['loans', __('Loans given to other people', 'ape-zakat-calculator'), 'receivables'],
                ['sales', __('Money expected from sales', 'ape-zakat-calculator'), 'receivables'],
            ],
            'shares' => [
                ['resale', __('Shares bought to resell', 'ape-zakat-calculator'), 'shares_resale'],
                ['investment', __('Shares bought as a longer-term investment', 'ape-zakat-calculator'), 'shares_investment'],
            ],
            'isas' => [
                ['stocks', __('Stocks and shares ISA', 'ape-zakat-calculator'), 'isa_stocks'],
                ['cash', __('Cash ISA', 'ape-zakat-calculator'), 'isa_cash'],
            ],
            'business' => [
                ['cash', __('Business cash', 'ape-zakat-calculator'), 'business_cash'],
                ['receivables', __('Business receivables', 'ape-zakat-calculator'), 'business_receivables'],
                ['stock', self::stockLabel($asset), 'business_stock'],
                ['other', __('Other business assets', 'ape-zakat-calculator'), 'business_other'],
            ],
        ];

        foreach ($map[$key] ?? [] as $row) {
            $fields[] = [
                'key' => $row[0],
                'type' => 'money',
                'label' => $row[1],
                'bucket' => $row[2],
                'percent' => Settings::percent($calculation, $row[2]),
            ];
        }

        if ($key === 'metals') {
            $fields[] = self::metal('gold', __('Gold', 'ape-zakat-calculator'), $calculation, $decimals);
            $fields[] = self::metal('silver', __('Silver', 'ape-zakat-calculator'), $calculation, $decimals);
        }

        if ($key === 'pensions') {
            $fields[] = [
                'key' => 'pension',
                'type' => 'pension',
                'knownBucket' => 'pension_known',
                'unknownBucket' => 'pension_unknown',
                'knownPercent' => Settings::percent($calculation, 'pension_known'),
                'unknownPercent' => Settings::percent($calculation, 'pension_unknown'),
            ];
        }

        if ($key === 'crypto') {
            $fields[] = [
                'key' => 'coins',
                'type' => 'crypto',
                'bucket' => 'crypto',
                'percent' => Settings::percent($calculation, 'crypto'),
            ];
        }

        foreach (self::extra($asset['extra'] ?? []) as $index => $extra) {
            $fields[] = [
                'key' => 'defined_' . $index,
                'type' => 'money',
                'label' => $extra['label'],
                'bucket' => 'defined',
                'index' => $index,
                'percent' => $extra['zakatable'] ? 10000 : 0,
            ];
        }

        if (!empty($asset['allow_custom'])) {
            $fields[] = [
                'key' => 'custom',
                'type' => 'repeater',
                'bucket' => 'custom',
                'percent' => 10000,
            ];
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $calculation
     * @return array<string, mixed>
     */
    private static function metal(string $metal, string $label, array $calculation, int $decimals): array
    {
        $price = Money::parse((string) ($calculation[$metal . '_price_per_gram'] ?? ''), $decimals, '.', '') ?? 0;

        return [
            'key' => $metal,
            'type' => 'metal',
            'label' => $label,
            'metal' => $metal,
            'bucket' => $metal,
            'percent' => Settings::percent($calculation, 'metals'),
            'priceMinor' => (int) $price,
            'purities' => $metal === 'gold' ? [24, 22, 21, 18, 14, 9] : [999, 925],
            'purityBase' => $metal === 'gold' ? 24 : 1000,
            'defaultPurity' => $metal === 'gold' ? 24 : 999,
        ];
    }

    /**
     * @param array<string, mixed> $asset
     */
    private static function stockLabel(array $asset): string
    {
        if (($asset['stock_basis'] ?? '') === 'cost') {
            return __('Business stock at cost', 'ape-zakat-calculator');
        }

        return __('Business stock at retail value', 'ape-zakat-calculator');
    }

    /**
     * @param mixed $extra
     * @return array<int, array{label: string, zakatable: bool}>
     */
    private static function extra($extra): array
    {
        if (!is_array($extra)) {
            return [];
        }

        $fields = [];
        foreach ($extra as $field) {
            if (!is_array($field) || ($field['label'] ?? '') === '') {
                continue;
            }
            $fields[] = [
                'label' => (string) $field['label'],
                'zakatable' => !empty($field['zakatable']),
            ];
        }

        return $fields;
    }
}

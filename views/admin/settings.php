<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * @var array<string, mixed> $settings
 * @var array<string, string> $tabs
 * @var string $tab
 * @var array<string, mixed> $notice
 * @var string $nisabLabel
 * @var array{currency: string, currency_symbol: string, currency_position: string, currency_name: string}|null $donationCurrency
 * @var array<string, string> $currencies
 */

if (!function_exists('apezk_check')) {
    /**
     * @param mixed $on
     */
    function apezk_check(string $name, $on, string $label): void
    {
        echo '<label class="apezk-switch-line">';
        echo '<input type="hidden" name="' . esc_attr($name) . '" value="0">';
        echo '<input type="checkbox" name="' . esc_attr($name) . '" value="1" ' . checked(!empty($on), true, false) . '>';
        echo '<span class="apezk-switch-ui" aria-hidden="true"></span>';
        if ($label !== '') {
            echo '<span class="apezk-switch-text">' . esc_html($label) . '</span>';
        }
        echo '</label>';
    }
}

if (!function_exists('apezk_extras')) {
    /**
     * @param mixed $extra
     */
    function apezk_extras(string $name, $extra, string $flagLabel = ''): void
    {
        $rows = is_array($extra) ? array_values($extra) : [];
        while (count($rows) < 5) {
            $rows[] = ['label' => '', 'zakatable' => false];
        }
        echo '<div class="apezk-extras">';
        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                $row = ['label' => '', 'zakatable' => false];
            }
            echo '<div class="apezk-extra">';
            echo '<input type="text" name="' . esc_attr($name) . '[' . (int) $index . '][label]" value="' . esc_attr((string) ($row['label'] ?? '')) . '" placeholder="' . esc_attr__('Extra field label', 'ape-zakat-calculator') . '">';
            $flag = $flagLabel !== '' ? $flagLabel : __('Zakatable', 'ape-zakat-calculator');
            apezk_check($name . '[' . (int) $index . '][zakatable]', !empty($row['zakatable']), $flag);
            echo '</div>';
        }
        echo '</div>';
    }
}

$percentFields = [
    'cash' => __('Cash', 'ape-zakat-calculator'),
    'receivables' => __('Money owed to me', 'ape-zakat-calculator'),
    'metals' => __('Gold and silver', 'ape-zakat-calculator'),
    'shares_resale' => __('Shares bought to resell', 'ape-zakat-calculator'),
    'shares_investment' => __('Longer-term shares', 'ape-zakat-calculator'),
    'pension_known' => __('Pension, known zakatable amount', 'ape-zakat-calculator'),
    'pension_unknown' => __('Pension, unknown amount', 'ape-zakat-calculator'),
    'isa_stocks' => __('Stocks and shares ISA', 'ape-zakat-calculator'),
    'isa_cash' => __('Cash ISA', 'ape-zakat-calculator'),
    'crypto' => __('Crypto', 'ape-zakat-calculator'),
    'business_cash' => __('Business cash', 'ape-zakat-calculator'),
    'business_receivables' => __('Business receivables', 'ape-zakat-calculator'),
    'business_stock' => __('Business stock', 'ape-zakat-calculator'),
    'business_other' => __('Other business assets', 'ape-zakat-calculator'),
];
$embed = !empty($embed);
$embedUrl = isset($embedUrl) ? (string) $embedUrl : '';
if ($embedUrl !== '') {
    $apezkBase = $embedUrl;
    $pageArgs = [];
} else {
    $apezkBase = admin_url('admin.php');
    $pageArgs = ['page' => 'ape-zakat'];
    if ($embed) {
        $pageArgs['apezk_embed'] = '1';
    }
}
?>
<div class="wrap apezk-admin">
    <div class="apezk-page">
        <header class="apezk-header">
            <h1><?php echo esc_html__('Zakat Calculator', 'ape-zakat-calculator'); ?></h1>
            <div class="apezk-header-actions">
                <button type="button" class="apezk-btn apezk-btn-ghost" id="apezk-cancel"><?php echo esc_html__('Cancel', 'ape-zakat-calculator'); ?></button>
                <button type="submit" class="apezk-btn apezk-btn-primary" form="apezk-settings-form"><?php echo esc_html__('Save Change', 'ape-zakat-calculator'); ?></button>
            </div>
        </header>

        <?php if (!empty($notice['errors']) && is_array($notice['errors'])) : ?>
            <div class="apezk-notice is-error" role="alert"><p><?php echo esc_html(implode(' ', $notice['errors'])); ?></p></div>
        <?php elseif (!empty($notice['updated'])) : ?>
            <div class="apezk-notice is-success" role="status"><p><?php echo esc_html__('Settings saved.', 'ape-zakat-calculator'); ?></p></div>
        <?php endif; ?>

        <div class="apezk-panel">
            <aside class="apezk-sidebar">
                <nav class="apezk-nav" aria-label="<?php echo esc_attr__('Zakat Calculator settings', 'ape-zakat-calculator'); ?>">
                    <?php foreach ($tabs as $key => $label) : ?>
                        <a class="<?php echo $key === $tab ? 'apezk-nav-current' : ''; ?>" href="<?php echo esc_url(add_query_arg(array_merge($pageArgs, ['tab' => $key]), $apezkBase)); ?>"><?php echo esc_html($label); ?></a>
                    <?php endforeach; ?>
                </nav>
            </aside>
            <div class="apezk-detail">
    <form id="apezk-settings-form" method="post" action="<?php echo esc_url(add_query_arg(array_merge($pageArgs, ['tab' => $tab]), $apezkBase)); ?>">
        <?php wp_nonce_field('apezk_settings', 'apezk_nonce'); ?>
        <input type="hidden" name="apezk_tab" value="<?php echo esc_attr($tab); ?>">
        <input type="hidden" name="apezk_action" value="save">

        <?php if ($tab === 'general') : ?>
            <div class="apezk-section">
                <h2 class="apezk-section-title"><?php echo esc_html__('General', 'ape-zakat-calculator'); ?></h2>
                <div class="apezk-row">
                    <span class="apezk-label"><?php echo esc_html__('Calculator', 'ape-zakat-calculator'); ?></span>
                    <div class="apezk-control"><?php apezk_check('general[enabled]', $settings['general']['enabled'], __('Enable the calculator', 'ape-zakat-calculator')); ?></div>
                </div>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-title"><?php echo esc_html__('Title', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><input id="apezk-title" name="general[title]" value="<?php echo esc_attr($settings['general']['title']); ?>"></div>
                </div>
                <div class="apezk-row is-top">
                    <label class="apezk-label" for="apezk-description"><?php echo esc_html__('Description', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><textarea rows="3" id="apezk-description" name="general[description]"><?php echo esc_textarea($settings['general']['description']); ?></textarea></div>
                </div>
                <?php if (is_array($donationCurrency ?? null)) : ?>
                    <div class="apezk-row">
                        <label class="apezk-label" for="apezk-currency"><?php echo esc_html__('Currency', 'ape-zakat-calculator'); ?></label>
                        <div class="apezk-control">
                            <select id="apezk-currency" name="general[currency]">
                                <?php foreach ($currencies as $code => $label) : ?>
                                    <option value="<?php echo esc_attr($code); ?>" <?php selected($donationCurrency['currency'], $code); ?>><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="apezk-hint"><?php echo esc_html__('Same currency list as Ape Donate. Saving updates that currency, and the shortcode shows its symbol.', 'ape-zakat-calculator'); ?></p>
                        </div>
                    </div>
                    <div class="apezk-row">
                        <label class="apezk-label" for="apezk-position"><?php echo esc_html__('Symbol position', 'ape-zakat-calculator'); ?></label>
                        <div class="apezk-control">
                            <select id="apezk-position" name="general[currency_position]">
                                <option value="before" <?php selected($donationCurrency['currency_position'], 'before'); ?>><?php echo esc_html__('Before', 'ape-zakat-calculator'); ?></option>
                                <option value="after" <?php selected($donationCurrency['currency_position'], 'after'); ?>><?php echo esc_html__('After', 'ape-zakat-calculator'); ?></option>
                            </select>
                        </div>
                    </div>
                <?php else : ?>
                    <div class="apezk-row">
                        <label class="apezk-label" for="apezk-currency"><?php echo esc_html__('Currency code', 'ape-zakat-calculator'); ?></label>
                        <div class="apezk-control"><input id="apezk-currency" name="general[currency]" value="<?php echo esc_attr($settings['general']['currency']); ?>" maxlength="3"></div>
                    </div>
                    <div class="apezk-row">
                        <label class="apezk-label" for="apezk-position"><?php echo esc_html__('Symbol position', 'ape-zakat-calculator'); ?></label>
                        <div class="apezk-control">
                            <select id="apezk-position" name="general[currency_position]">
                                <option value="before" <?php selected($settings['general']['currency_position'], 'before'); ?>><?php echo esc_html__('Before', 'ape-zakat-calculator'); ?></option>
                                <option value="after" <?php selected($settings['general']['currency_position'], 'after'); ?>><?php echo esc_html__('After', 'ape-zakat-calculator'); ?></option>
                            </select>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-decimal"><?php echo esc_html__('Decimal separator', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><input id="apezk-decimal" name="general[decimal_separator]" value="<?php echo esc_attr($settings['general']['decimal_separator']); ?>" maxlength="1"></div>
                </div>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-thousand"><?php echo esc_html__('Thousand separator', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><input id="apezk-thousand" name="general[thousand_separator]" value="<?php echo esc_attr($settings['general']['thousand_separator']); ?>" maxlength="1"></div>
                </div>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-places"><?php echo esc_html__('Decimal places', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><input type="number" min="0" max="4" id="apezk-places" name="general[decimal_places]" value="<?php echo esc_attr((string) $settings['general']['decimal_places']); ?>"></div>
                </div>
            </div>
            <div class="apezk-section">
                <h2 class="apezk-section-title"><?php echo esc_html__('Behaviour', 'ape-zakat-calculator'); ?></h2>
                <div class="apezk-switch-grid">
                    <?php apezk_check('general[show_progress]', $settings['general']['show_progress'], __('Show the progress bar', 'ape-zakat-calculator')); ?>
                    <?php apezk_check('general[show_back]', $settings['general']['show_back'], __('Show the Back button', 'ape-zakat-calculator')); ?>
                    <?php apezk_check('general[enable_save]', $settings['general']['enable_save'], __('Allow visitors to save a calculation', 'ape-zakat-calculator')); ?>
                    <?php apezk_check('general[enable_email]', $settings['general']['enable_email'], __('Email the saved calculation', 'ape-zakat-calculator')); ?>
                </div>
            </div>
            <div class="apezk-section">
                <h2 class="apezk-section-title"><?php echo esc_html__('Asset categories', 'ape-zakat-calculator'); ?></h2>
                <div class="apezk-switch-grid">
                    <?php foreach ($settings['assets'] as $key => $asset) : ?>
                        <?php apezk_check('asset_enabled[' . $key . ']', !empty($asset['enabled']), (string) $asset['title']); ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="apezk-section">
                <h2 class="apezk-section-title"><?php echo esc_html__('Debt categories', 'ape-zakat-calculator'); ?></h2>
                <div class="apezk-switch-grid">
                    <?php foreach ($settings['liabilities'] as $key => $debt) : ?>
                        <?php apezk_check('debt_enabled[' . $key . ']', !empty($debt['enabled']), (string) $debt['title']); ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="apezk-section">
                <h2 class="apezk-section-title"><?php echo esc_html__('Shortcode', 'ape-zakat-calculator'); ?></h2>
                <div class="apezk-row">
                    <span class="apezk-label"><?php echo esc_html__('Place on a page', 'ape-zakat-calculator'); ?></span>
                    <div class="apezk-control"><input readonly value="[ape_zakat_calculator]"></div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($tab === 'calculation') : ?>
            <div class="apezk-section">
                <h2 class="apezk-section-title"><?php echo esc_html__('Zakat calculation', 'ape-zakat-calculator'); ?></h2>
                <p class="apezk-help"><?php echo esc_html__('These percentages decide how much of each entered amount is zakatable. 100 means the full amount. 25 means a quarter. The zakat rate is applied once to net wealth, after nisab and the lunar year.', 'ape-zakat-calculator'); ?></p>
                <div class="apezk-callout">
                    <strong><?php echo esc_html__('Computed nisab:', 'ape-zakat-calculator'); ?></strong> <?php echo esc_html($nisabLabel); ?>
                    <?php if (!empty($settings['calculation']['prices_updated_at'])) : ?>
                        <?php echo esc_html(sprintf(__('Prices last saved %s.', 'ape-zakat-calculator'), $settings['calculation']['prices_updated_at'])); ?>
                    <?php endif; ?>
                </div>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-rate"><?php echo esc_html__('Zakat percentage', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control">
                        <div class="apezk-suffix"><input id="apezk-rate" name="calculation[rate_percent]" value="<?php echo esc_attr($settings['calculation']['rate_percent']); ?>"><span>%</span></div>
                        <p class="apezk-hint"><?php echo esc_html__('Use a dot, for example 2.5. Allowed range 0.1 to 10.', 'ape-zakat-calculator'); ?></p>
                    </div>
                </div>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-nisab"><?php echo esc_html__('Nisab method', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control">
                        <select id="apezk-nisab" name="calculation[nisab_method]">
                            <option value="silver" <?php selected($settings['calculation']['nisab_method'], 'silver'); ?>><?php echo esc_html__('Silver weight × price', 'ape-zakat-calculator'); ?></option>
                            <option value="gold" <?php selected($settings['calculation']['nisab_method'], 'gold'); ?>><?php echo esc_html__('Gold weight × price', 'ape-zakat-calculator'); ?></option>
                            <option value="manual" <?php selected($settings['calculation']['nisab_method'], 'manual'); ?>><?php echo esc_html__('Manual amount', 'ape-zakat-calculator'); ?></option>
                        </select>
                    </div>
                </div>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-silver-g"><?php echo esc_html__('Silver grams', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><input id="apezk-silver-g" name="calculation[silver_grams]" value="<?php echo esc_attr($settings['calculation']['silver_grams']); ?>"></div>
                </div>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-silver-p"><?php echo esc_html__('Silver price per gram', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><input id="apezk-silver-p" name="calculation[silver_price_per_gram]" value="<?php echo esc_attr($settings['calculation']['silver_price_per_gram']); ?>"></div>
                </div>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-gold-g"><?php echo esc_html__('Gold grams', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><input id="apezk-gold-g" name="calculation[gold_grams]" value="<?php echo esc_attr($settings['calculation']['gold_grams']); ?>"></div>
                </div>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-gold-p"><?php echo esc_html__('Gold price per gram', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><input id="apezk-gold-p" name="calculation[gold_price_per_gram]" value="<?php echo esc_attr($settings['calculation']['gold_price_per_gram']); ?>"></div>
                </div>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-manual"><?php echo esc_html__('Manual nisab', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><input id="apezk-manual" name="calculation[manual_nisab]" value="<?php echo esc_attr($settings['calculation']['manual_nisab']); ?>"></div>
                </div>
                <div class="apezk-row is-top">
                    <span class="apezk-label"><?php echo esc_html__('Lunar year', 'ape-zakat-calculator'); ?></span>
                    <div class="apezk-control"><?php apezk_check('calculation[hawl_enabled]', $settings['calculation']['hawl_enabled'], __('Ask whether the wealth has been held for one lunar year. If the visitor answers no, zakat payable is zero.', 'ape-zakat-calculator')); ?></div>
                </div>
            </div>
            <div class="apezk-section">
                <h2 class="apezk-section-title"><?php echo esc_html__('Eligibility percentages', 'ape-zakat-calculator'); ?></h2>
                <?php foreach ($percentFields as $key => $label) : ?>
                    <div class="apezk-row">
                        <label class="apezk-label" for="apezk-p-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label>
                        <div class="apezk-control">
                            <div class="apezk-suffix"><input id="apezk-p-<?php echo esc_attr($key); ?>" name="calculation[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr((string) $settings['calculation'][$key]); ?>"><span>%</span></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($tab === 'assets') : ?>
            <div class="apezk-section">
                <h2 class="apezk-section-title"><?php echo esc_html__('Assets', 'ape-zakat-calculator'); ?></h2>
                <?php foreach ($settings['assets'] as $key => $asset) : ?>
                    <div class="apezk-category">
                        <h3><?php echo esc_html((string) $asset['title']); ?></h3>
                        <div class="apezk-row"><?php apezk_check('assets[' . $key . '][enabled]', !empty($asset['enabled']), __('Enabled', 'ape-zakat-calculator')); ?></div>
                        <div class="apezk-row">
                            <label class="apezk-label"><?php echo esc_html__('Title', 'ape-zakat-calculator'); ?></label>
                            <div class="apezk-control"><input name="assets[<?php echo esc_attr($key); ?>][title]" value="<?php echo esc_attr((string) $asset['title']); ?>"></div>
                        </div>
                        <div class="apezk-row is-top">
                            <label class="apezk-label"><?php echo esc_html__('Description', 'ape-zakat-calculator'); ?></label>
                            <div class="apezk-control"><textarea rows="3" name="assets[<?php echo esc_attr($key); ?>][description]"><?php echo esc_textarea((string) $asset['description']); ?></textarea></div>
                        </div>
                        <div class="apezk-row"><?php apezk_check('assets[' . $key . '][allow_custom]', !empty($asset['allow_custom']), __('Visitors can add their own rows. Those rows are counted in full.', 'ape-zakat-calculator')); ?></div>
                        <?php if ($key === 'business') : ?>
                            <div class="apezk-row">
                                <label class="apezk-label" for="apezk-stock-basis"><?php echo esc_html__('Stock label', 'ape-zakat-calculator'); ?></label>
                                <div class="apezk-control">
                                    <select id="apezk-stock-basis" name="assets[business][stock_basis]">
                                        <option value="retail" <?php selected($asset['stock_basis'] ?? '', 'retail'); ?>><?php echo esc_html__('Retail value', 'ape-zakat-calculator'); ?></option>
                                        <option value="cost" <?php selected($asset['stock_basis'] ?? '', 'cost'); ?>><?php echo esc_html__('Cost', 'ape-zakat-calculator'); ?></option>
                                    </select>
                                </div>
                            </div>
                        <?php endif; ?>
                        <p class="apezk-help"><?php echo esc_html__('Extra fields. Leave a label blank to ignore it. Turn zakatable off to record the amount without including it.', 'ape-zakat-calculator'); ?></p>
                        <?php apezk_extras('assets[' . $key . '][extra]', $asset['extra'] ?? []); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($tab === 'liabilities') : ?>
            <div class="apezk-section">
                <h2 class="apezk-section-title"><?php echo esc_html__('Liabilities', 'ape-zakat-calculator'); ?></h2>
                <p class="apezk-help"><?php echo esc_html__('Mortgage and personal-loan descriptions should tell visitors to enter only the next 12 lunar months, not the full balance. The calculator deducts the amount they enter when the category is deductible. It does not split a balance itself.', 'ape-zakat-calculator'); ?></p>
                <?php foreach ($settings['liabilities'] as $key => $debt) : ?>
                    <div class="apezk-category">
                        <h3><?php echo esc_html((string) $debt['title']); ?></h3>
                        <div class="apezk-switch-grid">
                            <?php apezk_check('liabilities[' . $key . '][enabled]', !empty($debt['enabled']), __('Enabled', 'ape-zakat-calculator')); ?>
                            <?php apezk_check('liabilities[' . $key . '][deductible]', !empty($debt['deductible']), __('Deduct the amount entered', 'ape-zakat-calculator')); ?>
                            <?php apezk_check('liabilities[' . $key . '][allow_custom]', !empty($debt['allow_custom']), __('Visitors can add extra debt rows', 'ape-zakat-calculator')); ?>
                        </div>
                        <div class="apezk-row" style="margin-top: 24px;">
                            <label class="apezk-label"><?php echo esc_html__('Title', 'ape-zakat-calculator'); ?></label>
                            <div class="apezk-control"><input name="liabilities[<?php echo esc_attr($key); ?>][title]" value="<?php echo esc_attr((string) $debt['title']); ?>"></div>
                        </div>
                        <div class="apezk-row is-top">
                            <label class="apezk-label"><?php echo esc_html__('Description', 'ape-zakat-calculator'); ?></label>
                            <div class="apezk-control"><textarea rows="3" name="liabilities[<?php echo esc_attr($key); ?>][description]"><?php echo esc_textarea((string) $debt['description']); ?></textarea></div>
                        </div>
                        <?php apezk_extras('liabilities[' . $key . '][extra]', $debt['extra'] ?? [], __('Deductible', 'ape-zakat-calculator')); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($tab === 'design') : ?>
            <div class="apezk-section">
                <h2 class="apezk-section-title"><?php echo esc_html__('Design', 'ape-zakat-calculator'); ?></h2>
                <?php
                $colors = [
                    'primary' => __('Primary colour', 'ape-zakat-calculator'),
                    'secondary' => __('Secondary colour', 'ape-zakat-calculator'),
                    'button_bg' => __('Button colour', 'ape-zakat-calculator'),
                    'button_text' => __('Button text colour', 'ape-zakat-calculator'),
                    'heading' => __('Heading colour', 'ape-zakat-calculator'),
                    'text' => __('Text colour', 'ape-zakat-calculator'),
                    'page_bg' => __('Background colour', 'ape-zakat-calculator'),
                    'card_bg' => __('Card colour', 'ape-zakat-calculator'),
                    'border' => __('Border colour', 'ape-zakat-calculator'),
                    'progress' => __('Progress bar colour', 'ape-zakat-calculator'),
                ];
                foreach ($colors as $key => $label) :
                    ?>
                    <div class="apezk-row apezk-color-field">
                        <label class="apezk-label" for="apezk-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label>
                        <div class="apezk-control"><input class="apezk-color" id="apezk-<?php echo esc_attr($key); ?>" name="design[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr((string) $settings['design'][$key]); ?>"></div>
                    </div>
                <?php endforeach; ?>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-radius"><?php echo esc_html__('Border radius', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><div class="apezk-suffix"><input type="number" min="0" max="32" id="apezk-radius" name="design[radius]" value="<?php echo esc_attr((string) $settings['design']['radius']); ?>"><span>px</span></div></div>
                </div>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-input-h"><?php echo esc_html__('Input height', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><div class="apezk-suffix"><input type="number" min="36" max="64" id="apezk-input-h" name="design[input_height]" value="<?php echo esc_attr((string) $settings['design']['input_height']); ?>"><span>px</span></div></div>
                </div>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-button-h"><?php echo esc_html__('Button height', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><div class="apezk-suffix"><input type="number" min="36" max="64" id="apezk-button-h" name="design[button_height]" value="<?php echo esc_attr((string) $settings['design']['button_height']); ?>"><span>px</span></div></div>
                </div>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-width"><?php echo esc_html__('Container width', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><div class="apezk-suffix"><input type="number" min="320" max="1200" id="apezk-width" name="design[container_width]" value="<?php echo esc_attr((string) $settings['design']['container_width']); ?>"><span>px</span></div></div>
                </div>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-font"><?php echo esc_html__('Font size', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><div class="apezk-suffix"><input type="number" min="14" max="22" id="apezk-font" name="design[font_size]" value="<?php echo esc_attr((string) $settings['design']['font_size']); ?>"><span>px</span></div></div>
                </div>
                <div class="apezk-actions">
                    <button type="submit" class="apezk-btn apezk-btn-ghost" name="apezk_action" value="reset_design"><?php echo esc_html__('Reset appearance', 'ape-zakat-calculator'); ?></button>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($tab === 'email') : ?>
            <div class="apezk-section">
                <h2 class="apezk-section-title"><?php echo esc_html__('Email', 'ape-zakat-calculator'); ?></h2>
                <div class="apezk-row">
                    <span class="apezk-label"><?php echo esc_html__('Email', 'ape-zakat-calculator'); ?></span>
                    <div class="apezk-control"><?php apezk_check('email[enabled]', $settings['email']['enabled'], __('Send the calculation email', 'ape-zakat-calculator')); ?></div>
                </div>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-subject"><?php echo esc_html__('Subject', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><input id="apezk-subject" name="email[subject]" value="<?php echo esc_attr($settings['email']['subject']); ?>"></div>
                </div>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-from-name"><?php echo esc_html__('Sender name', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><input id="apezk-from-name" name="email[from_name]" value="<?php echo esc_attr($settings['email']['from_name']); ?>"></div>
                </div>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-from"><?php echo esc_html__('Sender address', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><input id="apezk-from" type="email" name="email[from_address]" value="<?php echo esc_attr($settings['email']['from_address']); ?>"></div>
                </div>
                <div class="apezk-row is-top">
                    <label class="apezk-label" for="apezk-body"><?php echo esc_html__('Message', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control">
                        <textarea rows="10" id="apezk-body" name="email[body]"><?php echo esc_textarea($settings['email']['body']); ?></textarea>
                        <p class="apezk-hint">{nisab} {total_assets} {liabilities} {net} {rate} {zakat} {currency} {link}</p>
                    </div>
                </div>
                <div class="apezk-row is-top">
                    <span class="apezk-label"><?php echo esc_html__('Admin', 'ape-zakat-calculator'); ?></span>
                    <div class="apezk-control"><?php apezk_check('email[notify_admin]', $settings['email']['notify_admin'], __('Email the site admin when a calculation is saved. The figures are not included.', 'ape-zakat-calculator')); ?></div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($tab === 'advanced') : ?>
            <div class="apezk-section">
                <h2 class="apezk-section-title"><?php echo esc_html__('Advanced', 'ape-zakat-calculator'); ?></h2>
                <div class="apezk-row is-top">
                    <span class="apezk-label"><?php echo esc_html__('Debug', 'ape-zakat-calculator'); ?></span>
                    <div class="apezk-control"><?php apezk_check('advanced[debug]', $settings['advanced']['debug'], __('Write a short note to the error log when a save is rejected. Amounts and email addresses are not logged.', 'ape-zakat-calculator')); ?></div>
                </div>
                <div class="apezk-row">
                    <span class="apezk-label"><?php echo esc_html__('REST API', 'ape-zakat-calculator'); ?></span>
                    <div class="apezk-control"><?php apezk_check('advanced[rest_enabled]', $settings['advanced']['rest_enabled'], __('Allow save and retrieve requests', 'ape-zakat-calculator')); ?></div>
                </div>
                <div class="apezk-row">
                    <label class="apezk-label" for="apezk-retention"><?php echo esc_html__('Keep saved calculations', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><div class="apezk-suffix"><input type="number" min="1" max="3650" id="apezk-retention" name="advanced[retention_days]" value="<?php echo esc_attr((string) $settings['advanced']['retention_days']); ?>"><span><?php echo esc_html__('days', 'ape-zakat-calculator'); ?></span></div></div>
                </div>
                <div class="apezk-row is-top">
                    <label class="apezk-label" for="apezk-css"><?php echo esc_html__('Custom CSS', 'ape-zakat-calculator'); ?></label>
                    <div class="apezk-control"><textarea class="code" rows="6" id="apezk-css" name="advanced[custom_css]"><?php echo esc_textarea($settings['advanced']['custom_css']); ?></textarea></div>
                </div>
            </div>
            <div class="apezk-section">
                <h2 class="apezk-section-title"><?php echo esc_html__('Danger zone', 'ape-zakat-calculator'); ?></h2>
                <div class="apezk-row">
                    <span class="apezk-label"><?php echo esc_html__('Saved calculations', 'ape-zakat-calculator'); ?></span>
                    <div class="apezk-control">
                        <?php apezk_check('delete_confirm', false, __('Delete every saved calculation', 'ape-zakat-calculator')); ?>
                        <div class="apezk-actions">
                            <button type="submit" class="apezk-btn apezk-btn-ghost" name="apezk_action" value="delete_calculations"><?php echo esc_html__('Delete saved calculations', 'ape-zakat-calculator'); ?></button>
                        </div>
                    </div>
                </div>
                <div class="apezk-row">
                    <span class="apezk-label"><?php echo esc_html__('Settings', 'ape-zakat-calculator'); ?></span>
                    <div class="apezk-control">
                        <?php apezk_check('reset_confirm', false, __('Reset every zakat setting to its default', 'ape-zakat-calculator')); ?>
                        <div class="apezk-actions">
                            <button type="submit" class="apezk-btn apezk-btn-ghost" name="apezk_action" value="reset_all"><?php echo esc_html__('Reset all settings', 'ape-zakat-calculator'); ?></button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </form>
            </div>
        </div>
    </div>
</div>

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
 */

if (!function_exists('apezk_check')) {
    /**
     * @param mixed $on
     */
    function apezk_check(string $name, $on, string $label): void
    {
        echo '<label class="apezk-check"><input type="hidden" name="' . esc_attr($name) . '" value="0">';
        echo '<input type="checkbox" name="' . esc_attr($name) . '" value="1" ' . checked(!empty($on), true, false) . '> ';
        echo esc_html($label) . '</label>';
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
?>
<div class="wrap apezk-admin">
    <h1><?php echo esc_html__('Zakat Calculator', 'ape-zakat-calculator'); ?></h1>
    <?php if (!empty($notice['errors']) && is_array($notice['errors'])) : ?>
        <div class="notice notice-error"><p><?php echo esc_html(implode(' ', $notice['errors'])); ?></p></div>
    <?php elseif (!empty($notice['updated'])) : ?>
        <div class="notice notice-success"><p><?php echo esc_html__('Settings saved.', 'ape-zakat-calculator'); ?></p></div>
    <?php endif; ?>

    <nav class="nav-tab-wrapper">
        <?php foreach ($tabs as $key => $label) : ?>
            <a class="nav-tab <?php echo $key === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url(add_query_arg(['page' => 'ape-zakat', 'tab' => $key], admin_url('admin.php'))); ?>"><?php echo esc_html($label); ?></a>
        <?php endforeach; ?>
    </nav>

    <form method="post" action="<?php echo esc_url(add_query_arg(['page' => 'ape-zakat', 'tab' => $tab], admin_url('admin.php'))); ?>">
        <?php wp_nonce_field('apezk_settings', 'apezk_nonce'); ?>
        <input type="hidden" name="apezk_tab" value="<?php echo esc_attr($tab); ?>">
        <input type="hidden" name="apezk_action" value="save">

        <?php if ($tab === 'general') : ?>
            <table class="form-table" role="presentation">
                <tr><th scope="row"><?php echo esc_html__('Calculator', 'ape-zakat-calculator'); ?></th><td><?php apezk_check('general[enabled]', $settings['general']['enabled'], __('Enable the calculator', 'ape-zakat-calculator')); ?></td></tr>
                <tr><th scope="row"><label for="apezk-title"><?php echo esc_html__('Title', 'ape-zakat-calculator'); ?></label></th><td><input class="regular-text" id="apezk-title" name="general[title]" value="<?php echo esc_attr($settings['general']['title']); ?>"></td></tr>
                <tr><th scope="row"><label for="apezk-description"><?php echo esc_html__('Description', 'ape-zakat-calculator'); ?></label></th><td><textarea class="large-text" rows="3" id="apezk-description" name="general[description]"><?php echo esc_textarea($settings['general']['description']); ?></textarea></td></tr>
                <tr><th scope="row"><label for="apezk-currency"><?php echo esc_html__('Currency code', 'ape-zakat-calculator'); ?></label></th><td><input class="small-text" id="apezk-currency" name="general[currency]" value="<?php echo esc_attr($settings['general']['currency']); ?>" maxlength="3"></td></tr>
                <tr><th scope="row"><label for="apezk-symbol"><?php echo esc_html__('Currency symbol', 'ape-zakat-calculator'); ?></label></th><td><input class="small-text" id="apezk-symbol" name="general[currency_symbol]" value="<?php echo esc_attr($settings['general']['currency_symbol']); ?>"></td></tr>
                <tr><th scope="row"><?php echo esc_html__('Symbol position', 'ape-zakat-calculator'); ?></th><td>
                    <select name="general[currency_position]">
                        <option value="before" <?php selected($settings['general']['currency_position'], 'before'); ?>><?php echo esc_html__('Before the amount', 'ape-zakat-calculator'); ?></option>
                        <option value="after" <?php selected($settings['general']['currency_position'], 'after'); ?>><?php echo esc_html__('After the amount', 'ape-zakat-calculator'); ?></option>
                    </select>
                </td></tr>
                <tr><th scope="row"><label for="apezk-decimal"><?php echo esc_html__('Decimal separator', 'ape-zakat-calculator'); ?></label></th><td><input class="small-text" id="apezk-decimal" name="general[decimal_separator]" value="<?php echo esc_attr($settings['general']['decimal_separator']); ?>" maxlength="1"></td></tr>
                <tr><th scope="row"><label for="apezk-thousand"><?php echo esc_html__('Thousand separator', 'ape-zakat-calculator'); ?></label></th><td><input class="small-text" id="apezk-thousand" name="general[thousand_separator]" value="<?php echo esc_attr($settings['general']['thousand_separator']); ?>" maxlength="1"></td></tr>
                <tr><th scope="row"><label for="apezk-places"><?php echo esc_html__('Decimal places', 'ape-zakat-calculator'); ?></label></th><td><input class="small-text" type="number" min="0" max="4" id="apezk-places" name="general[decimal_places]" value="<?php echo esc_attr((string) $settings['general']['decimal_places']); ?>"></td></tr>
                <tr><th scope="row"><?php echo esc_html__('Behaviour', 'ape-zakat-calculator'); ?></th><td>
                    <?php apezk_check('general[show_progress]', $settings['general']['show_progress'], __('Show the progress bar', 'ape-zakat-calculator')); ?>
                    <?php apezk_check('general[show_back]', $settings['general']['show_back'], __('Show the Back button', 'ape-zakat-calculator')); ?>
                    <?php apezk_check('general[enable_save]', $settings['general']['enable_save'], __('Allow visitors to save a calculation', 'ape-zakat-calculator')); ?>
                    <?php apezk_check('general[enable_email]', $settings['general']['enable_email'], __('Email the saved calculation', 'ape-zakat-calculator')); ?>
                </td></tr>
                <tr><th scope="row"><?php echo esc_html__('Asset categories', 'ape-zakat-calculator'); ?></th><td>
                    <?php foreach ($settings['assets'] as $key => $asset) : ?>
                        <?php apezk_check('asset_enabled[' . $key . ']', !empty($asset['enabled']), (string) $asset['title']); ?>
                    <?php endforeach; ?>
                </td></tr>
                <tr><th scope="row"><?php echo esc_html__('Debt categories', 'ape-zakat-calculator'); ?></th><td>
                    <?php foreach ($settings['liabilities'] as $key => $debt) : ?>
                        <?php apezk_check('debt_enabled[' . $key . ']', !empty($debt['enabled']), (string) $debt['title']); ?>
                    <?php endforeach; ?>
                </td></tr>
                <tr><th scope="row"><?php echo esc_html__('Shortcode', 'ape-zakat-calculator'); ?></th><td><input class="regular-text" readonly value="[ape_zakat_calculator]"></td></tr>
            </table>
        <?php endif; ?>

        <?php if ($tab === 'calculation') : ?>
            <p><?php echo esc_html__('These percentages decide how much of each entered amount is zakatable. 100 means the full amount. 25 means a quarter. The zakat rate is applied once to net wealth, after nisab and the lunar year.', 'ape-zakat-calculator'); ?></p>
            <p><strong><?php echo esc_html__('Computed nisab:', 'ape-zakat-calculator'); ?></strong> <?php echo esc_html($nisabLabel); ?>
                <?php if (!empty($settings['calculation']['prices_updated_at'])) : ?>
                    <span class="description"><?php echo esc_html(sprintf(__('Prices last saved %s.', 'ape-zakat-calculator'), $settings['calculation']['prices_updated_at'])); ?></span>
                <?php endif; ?>
            </p>
            <table class="form-table" role="presentation">
                <tr><th scope="row"><label for="apezk-rate"><?php echo esc_html__('Zakat percentage', 'ape-zakat-calculator'); ?></label></th><td><input class="small-text" id="apezk-rate" name="calculation[rate_percent]" value="<?php echo esc_attr($settings['calculation']['rate_percent']); ?>"> <span class="description"><?php echo esc_html__('Use a dot, for example 2.5. Allowed range 0.1 to 10.', 'ape-zakat-calculator'); ?></span></td></tr>
                <tr><th scope="row"><?php echo esc_html__('Nisab method', 'ape-zakat-calculator'); ?></th><td>
                    <select name="calculation[nisab_method]">
                        <option value="silver" <?php selected($settings['calculation']['nisab_method'], 'silver'); ?>><?php echo esc_html__('Silver weight × price', 'ape-zakat-calculator'); ?></option>
                        <option value="gold" <?php selected($settings['calculation']['nisab_method'], 'gold'); ?>><?php echo esc_html__('Gold weight × price', 'ape-zakat-calculator'); ?></option>
                        <option value="manual" <?php selected($settings['calculation']['nisab_method'], 'manual'); ?>><?php echo esc_html__('Manual amount', 'ape-zakat-calculator'); ?></option>
                    </select>
                </td></tr>
                <tr><th scope="row"><label for="apezk-silver-g"><?php echo esc_html__('Silver grams', 'ape-zakat-calculator'); ?></label></th><td><input class="small-text" id="apezk-silver-g" name="calculation[silver_grams]" value="<?php echo esc_attr($settings['calculation']['silver_grams']); ?>"></td></tr>
                <tr><th scope="row"><label for="apezk-silver-p"><?php echo esc_html__('Silver price per gram', 'ape-zakat-calculator'); ?></label></th><td><input class="regular-text" id="apezk-silver-p" name="calculation[silver_price_per_gram]" value="<?php echo esc_attr($settings['calculation']['silver_price_per_gram']); ?>"></td></tr>
                <tr><th scope="row"><label for="apezk-gold-g"><?php echo esc_html__('Gold grams', 'ape-zakat-calculator'); ?></label></th><td><input class="small-text" id="apezk-gold-g" name="calculation[gold_grams]" value="<?php echo esc_attr($settings['calculation']['gold_grams']); ?>"></td></tr>
                <tr><th scope="row"><label for="apezk-gold-p"><?php echo esc_html__('Gold price per gram', 'ape-zakat-calculator'); ?></label></th><td><input class="regular-text" id="apezk-gold-p" name="calculation[gold_price_per_gram]" value="<?php echo esc_attr($settings['calculation']['gold_price_per_gram']); ?>"></td></tr>
                <tr><th scope="row"><label for="apezk-manual"><?php echo esc_html__('Manual nisab', 'ape-zakat-calculator'); ?></label></th><td><input class="regular-text" id="apezk-manual" name="calculation[manual_nisab]" value="<?php echo esc_attr($settings['calculation']['manual_nisab']); ?>"></td></tr>
                <tr><th scope="row"><?php echo esc_html__('Lunar year', 'ape-zakat-calculator'); ?></th><td><?php apezk_check('calculation[hawl_enabled]', $settings['calculation']['hawl_enabled'], __('Ask whether the wealth has been held for one lunar year. If the visitor answers no, zakat payable is zero.', 'ape-zakat-calculator')); ?></td></tr>
            </table>
            <h2><?php echo esc_html__('Eligibility percentages', 'ape-zakat-calculator'); ?></h2>
            <table class="form-table" role="presentation">
                <?php foreach ($percentFields as $key => $label) : ?>
                    <tr>
                        <th scope="row"><label for="apezk-p-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
                        <td><input class="small-text" id="apezk-p-<?php echo esc_attr($key); ?>" name="calculation[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr((string) $settings['calculation'][$key]); ?>"> %</td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <?php if ($tab === 'assets') : ?>
            <?php foreach ($settings['assets'] as $key => $asset) : ?>
                <fieldset class="apezk-card">
                    <legend><?php echo esc_html((string) $asset['title']); ?></legend>
                    <?php apezk_check('assets[' . $key . '][enabled]', !empty($asset['enabled']), __('Enabled', 'ape-zakat-calculator')); ?>
                    <p><label><?php echo esc_html__('Title', 'ape-zakat-calculator'); ?><br><input class="regular-text" name="assets[<?php echo esc_attr($key); ?>][title]" value="<?php echo esc_attr((string) $asset['title']); ?>"></label></p>
                    <p><label><?php echo esc_html__('Description', 'ape-zakat-calculator'); ?><br><textarea class="large-text" rows="3" name="assets[<?php echo esc_attr($key); ?>][description]"><?php echo esc_textarea((string) $asset['description']); ?></textarea></label></p>
                    <?php apezk_check('assets[' . $key . '][allow_custom]', !empty($asset['allow_custom']), __('Visitors can add their own rows. Those rows are counted in full.', 'ape-zakat-calculator')); ?>
                    <?php if ($key === 'business') : ?>
                        <p><label><?php echo esc_html__('Stock label', 'ape-zakat-calculator'); ?>
                            <select name="assets[business][stock_basis]">
                                <option value="retail" <?php selected($asset['stock_basis'] ?? '', 'retail'); ?>><?php echo esc_html__('Retail value', 'ape-zakat-calculator'); ?></option>
                                <option value="cost" <?php selected($asset['stock_basis'] ?? '', 'cost'); ?>><?php echo esc_html__('Cost', 'ape-zakat-calculator'); ?></option>
                            </select>
                        </label></p>
                    <?php endif; ?>
                    <p><?php echo esc_html__('Extra fields. Leave a label blank to ignore it. Untick zakatable to record the amount without including it.', 'ape-zakat-calculator'); ?></p>
                    <?php apezk_extras('assets[' . $key . '][extra]', $asset['extra'] ?? []); ?>
                </fieldset>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($tab === 'liabilities') : ?>
            <p><?php echo esc_html__('Mortgage and personal-loan descriptions should tell visitors to enter only the next 12 lunar months, not the full balance. The calculator deducts the amount they enter when the category is deductible. It does not split a balance itself.', 'ape-zakat-calculator'); ?></p>
            <?php foreach ($settings['liabilities'] as $key => $debt) : ?>
                <fieldset class="apezk-card">
                    <legend><?php echo esc_html((string) $debt['title']); ?></legend>
                    <?php apezk_check('liabilities[' . $key . '][enabled]', !empty($debt['enabled']), __('Enabled', 'ape-zakat-calculator')); ?>
                    <?php apezk_check('liabilities[' . $key . '][deductible]', !empty($debt['deductible']), __('Deduct the amount entered', 'ape-zakat-calculator')); ?>
                    <?php apezk_check('liabilities[' . $key . '][allow_custom]', !empty($debt['allow_custom']), __('Visitors can add extra debt rows', 'ape-zakat-calculator')); ?>
                    <p><label><?php echo esc_html__('Title', 'ape-zakat-calculator'); ?><br><input class="regular-text" name="liabilities[<?php echo esc_attr($key); ?>][title]" value="<?php echo esc_attr((string) $debt['title']); ?>"></label></p>
                    <p><label><?php echo esc_html__('Description', 'ape-zakat-calculator'); ?><br><textarea class="large-text" rows="3" name="liabilities[<?php echo esc_attr($key); ?>][description]"><?php echo esc_textarea((string) $debt['description']); ?></textarea></label></p>
                    <?php apezk_extras('liabilities[' . $key . '][extra]', $debt['extra'] ?? [], __('Deductible', 'ape-zakat-calculator')); ?>
                </fieldset>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($tab === 'design') : ?>
            <table class="form-table" role="presentation">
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
                    <tr>
                        <th scope="row"><label for="apezk-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
                        <td><input class="apezk-color" id="apezk-<?php echo esc_attr($key); ?>" name="design[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr((string) $settings['design'][$key]); ?>"></td>
                    </tr>
                <?php endforeach; ?>
                <tr><th scope="row"><label for="apezk-radius"><?php echo esc_html__('Border radius', 'ape-zakat-calculator'); ?></label></th><td><input class="small-text" type="number" min="0" max="32" id="apezk-radius" name="design[radius]" value="<?php echo esc_attr((string) $settings['design']['radius']); ?>"> px</td></tr>
                <tr><th scope="row"><label for="apezk-input-h"><?php echo esc_html__('Input height', 'ape-zakat-calculator'); ?></label></th><td><input class="small-text" type="number" min="36" max="64" id="apezk-input-h" name="design[input_height]" value="<?php echo esc_attr((string) $settings['design']['input_height']); ?>"> px</td></tr>
                <tr><th scope="row"><label for="apezk-button-h"><?php echo esc_html__('Button height', 'ape-zakat-calculator'); ?></label></th><td><input class="small-text" type="number" min="36" max="64" id="apezk-button-h" name="design[button_height]" value="<?php echo esc_attr((string) $settings['design']['button_height']); ?>"> px</td></tr>
                <tr><th scope="row"><label for="apezk-width"><?php echo esc_html__('Container width', 'ape-zakat-calculator'); ?></label></th><td><input class="small-text" type="number" min="320" max="1200" id="apezk-width" name="design[container_width]" value="<?php echo esc_attr((string) $settings['design']['container_width']); ?>"> px</td></tr>
                <tr><th scope="row"><label for="apezk-font"><?php echo esc_html__('Font size', 'ape-zakat-calculator'); ?></label></th><td><input class="small-text" type="number" min="14" max="22" id="apezk-font" name="design[font_size]" value="<?php echo esc_attr((string) $settings['design']['font_size']); ?>"> px</td></tr>
            </table>
            <p><button type="submit" class="button" name="apezk_action" value="reset_design"><?php echo esc_html__('Reset appearance', 'ape-zakat-calculator'); ?></button></p>
        <?php endif; ?>

        <?php if ($tab === 'email') : ?>
            <table class="form-table" role="presentation">
                <tr><th scope="row"><?php echo esc_html__('Email', 'ape-zakat-calculator'); ?></th><td><?php apezk_check('email[enabled]', $settings['email']['enabled'], __('Send the calculation email', 'ape-zakat-calculator')); ?></td></tr>
                <tr><th scope="row"><label for="apezk-subject"><?php echo esc_html__('Subject', 'ape-zakat-calculator'); ?></label></th><td><input class="regular-text" id="apezk-subject" name="email[subject]" value="<?php echo esc_attr($settings['email']['subject']); ?>"></td></tr>
                <tr><th scope="row"><label for="apezk-from-name"><?php echo esc_html__('Sender name', 'ape-zakat-calculator'); ?></label></th><td><input class="regular-text" id="apezk-from-name" name="email[from_name]" value="<?php echo esc_attr($settings['email']['from_name']); ?>"></td></tr>
                <tr><th scope="row"><label for="apezk-from"><?php echo esc_html__('Sender address', 'ape-zakat-calculator'); ?></label></th><td><input class="regular-text" id="apezk-from" type="email" name="email[from_address]" value="<?php echo esc_attr($settings['email']['from_address']); ?>"></td></tr>
                <tr><th scope="row"><label for="apezk-body"><?php echo esc_html__('Message', 'ape-zakat-calculator'); ?></label></th><td><textarea class="large-text" rows="10" id="apezk-body" name="email[body]"><?php echo esc_textarea($settings['email']['body']); ?></textarea>
                    <p class="description">{nisab} {total_assets} {liabilities} {net} {rate} {zakat} {currency} {link}</p></td></tr>
                <tr><th scope="row"><?php echo esc_html__('Admin', 'ape-zakat-calculator'); ?></th><td><?php apezk_check('email[notify_admin]', $settings['email']['notify_admin'], __('Email the site admin when a calculation is saved. The figures are not included.', 'ape-zakat-calculator')); ?></td></tr>
            </table>
        <?php endif; ?>

        <?php if ($tab === 'advanced') : ?>
            <table class="form-table" role="presentation">
                <tr><th scope="row"><?php echo esc_html__('Debug', 'ape-zakat-calculator'); ?></th><td><?php apezk_check('advanced[debug]', $settings['advanced']['debug'], __('Write a short note to the error log when a save is rejected. Amounts and email addresses are not logged.', 'ape-zakat-calculator')); ?></td></tr>
                <tr><th scope="row"><?php echo esc_html__('REST API', 'ape-zakat-calculator'); ?></th><td><?php apezk_check('advanced[rest_enabled]', $settings['advanced']['rest_enabled'], __('Allow save and retrieve requests', 'ape-zakat-calculator')); ?></td></tr>
                <tr><th scope="row"><label for="apezk-retention"><?php echo esc_html__('Keep saved calculations', 'ape-zakat-calculator'); ?></label></th><td><input class="small-text" type="number" min="1" max="3650" id="apezk-retention" name="advanced[retention_days]" value="<?php echo esc_attr((string) $settings['advanced']['retention_days']); ?>"> <?php echo esc_html__('days', 'ape-zakat-calculator'); ?></td></tr>
                <tr><th scope="row"><label for="apezk-css"><?php echo esc_html__('Custom CSS', 'ape-zakat-calculator'); ?></label></th><td><textarea class="large-text code" rows="6" id="apezk-css" name="advanced[custom_css]"><?php echo esc_textarea($settings['advanced']['custom_css']); ?></textarea></td></tr>
            </table>
            <h2><?php echo esc_html__('Danger zone', 'ape-zakat-calculator'); ?></h2>
            <?php apezk_check('delete_confirm', false, __('Delete every saved calculation', 'ape-zakat-calculator')); ?>
            <p><button type="submit" class="button" name="apezk_action" value="delete_calculations"><?php echo esc_html__('Delete saved calculations', 'ape-zakat-calculator'); ?></button></p>
            <?php apezk_check('reset_confirm', false, __('Reset every zakat setting to its default', 'ape-zakat-calculator')); ?>
            <p><button type="submit" class="button" name="apezk_action" value="reset_all"><?php echo esc_html__('Reset all settings', 'ape-zakat-calculator'); ?></button></p>
        <?php endif; ?>

        <?php submit_button(__('Save changes', 'ape-zakat-calculator')); ?>
    </form>
</div>

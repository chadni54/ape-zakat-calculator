<?php

namespace ApeZakat\Frontend;

if (!defined('ABSPATH')) {
    exit;
}

use ApeZakat\Settings;

/**
 * [ape_zakat_calculator] renderer.
 */
class Shortcode
{
    private static bool $cssPrinted = false;

    private static int $instance = 0;

    public function register(): void
    {
        add_shortcode('ape_zakat_calculator', [$this, 'render']);
    }

    /**
     * @param array<string, string>|string $attributes
     */
    public function render($attributes = []): string
    {
        $settings = Settings::get();
        if (empty($settings['general']['enabled'])) {
            if (current_user_can('manage_options')) {
                return '<p class="ape-zakat-disabled">' . esc_html__('The zakat calculator is turned off in its settings.', 'ape-zakat-calculator') . '</p>';
            }

            return '';
        }

        $attributes = shortcode_atts([
            'currency' => '',
            'theme' => 'default',
        ], is_array($attributes) ? $attributes : [], 'ape_zakat_calculator');

        $theme = $attributes['theme'] === 'default' ? 'default' : 'default';
        $pageUrl = is_singular() ? (string) get_permalink() : home_url('/');
        $config = Config::build($settings, $attributes, $pageUrl);

        if (empty($config['nisabReady'])) {
            $message = __('This calculator is not available yet.', 'ape-zakat-calculator');
            if (current_user_can('manage_options')) {
                $message = __('Set a nisab price in Zakat Calculator settings before visitors can use this shortcode.', 'ape-zakat-calculator');
            }

            return '<p class="ape-zakat-disabled">' . esc_html($message) . '</p>';
        }

        $this->enqueue();

        self::$instance++;
        $id = 'ape-zakat-' . self::$instance;
        $styleSettings = Settings::donationStyle();
        $style = sprintf(
            '--apezk-primary:%1$s;--apezk-button:%1$s;--apezk-progress:%1$s;--apezk-button-text:%2$s;--apezk-radius:%3$dpx;--apezk-font:%4$s;',
            $styleSettings['button'],
            $styleSettings['button_text'],
            $styleSettings['radius'],
            $styleSettings['font']
        );

        $json = wp_json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        if (!is_string($json)) {
            return '';
        }

        $css = '';
        if (!self::$cssPrinted && !empty($settings['advanced']['custom_css'])) {
            self::$cssPrinted = true;
            $css = '<style>' . str_ireplace('</style', '', (string) $settings['advanced']['custom_css']) . '</style>';
        }

        return $css . '<div class="ape-zakat" id="' . esc_attr($id) . '" data-theme="' . esc_attr($theme) . '" style="' . esc_attr($style) . '">'
            . '<script type="application/json" class="ape-zakat-config">' . $json . '</script>'
            . '<div class="ape-zakat-app"></div></div>';
    }

    private function enqueue(): void
    {
        $stylePath = APEZK_PATH . 'assets/css/calculator.css';
        $enginePath = APEZK_PATH . 'assets/js/engine.js';
        $scriptPath = APEZK_PATH . 'assets/js/calculator.js';

        $this->enqueueFont(Settings::donationStyle()['font']);

        wp_enqueue_style(
            'ape-zakat',
            APEZK_URL . 'assets/css/calculator.css',
            [],
            file_exists($stylePath) ? (string) filemtime($stylePath) : APEZK_VERSION
        );

        wp_enqueue_script(
            'ape-zakat-engine',
            APEZK_URL . 'assets/js/engine.js',
            [],
            file_exists($enginePath) ? (string) filemtime($enginePath) : APEZK_VERSION,
            true
        );

        wp_enqueue_script(
            'ape-zakat',
            APEZK_URL . 'assets/js/calculator.js',
            ['ape-zakat-engine'],
            file_exists($scriptPath) ? (string) filemtime($scriptPath) : APEZK_VERSION,
            true
        );
    }

    private function enqueueFont(string $fontFamily): void
    {
        $name = trim(explode(',', $fontFamily)[0], " \t\"'");
        if ($name === '') {
            return;
        }

        $system = [
            'Arial',
            'Helvetica',
            'Times New Roman',
            'Courier New',
            'Verdana',
            'Georgia',
            'Palatino',
            'Garamond',
            'Bookman',
            'Comic Sans MS',
            'Trebuchet MS',
            'Arial Black',
            'Impact',
            'Tahoma',
        ];
        if (in_array($name, $system, true)) {
            return;
        }

        wp_enqueue_style(
            'ape-zakat-font',
            'https://fonts.googleapis.com/css2?family=' . rawurlencode($name) . ':wght@400;500;600;700&display=swap',
            [],
            null
        );
    }
}

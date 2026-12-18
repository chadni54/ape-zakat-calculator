<?php

namespace ApeZakat\Admin;

if (!defined('ABSPATH')) {
    exit;
}

use ApeZakat\Calculator\Money;
use ApeZakat\Database\CalculationRepository;
use ApeZakat\Settings;
use ApeZakat\SettingsSanitizer;

/**
 * Zakat Calculator settings under the Ape Donate menu.
 */
class SettingsPage
{
    /**
     * @return array<string, string>
     */
    public static function tabs(): array
    {
        return [
            'general' => __('General', 'ape-zakat-calculator'),
            'calculation' => __('Zakat calculation', 'ape-zakat-calculator'),
            'assets' => __('Assets', 'ape-zakat-calculator'),
            'liabilities' => __('Liabilities', 'ape-zakat-calculator'),
            'design' => __('Design', 'ape-zakat-calculator'),
            'email' => __('Email', 'ape-zakat-calculator'),
            'advanced' => __('Advanced', 'ape-zakat-calculator'),
        ];
    }

    public function register(): void
    {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_menu', [$this, 'placeAfterDashboard'], 999);
        add_action('admin_init', [$this, 'handle']);
        add_action('admin_enqueue_scripts', [$this, 'assets']);
    }

    public function menu(): void
    {
        add_submenu_page(
            'ape-donate.php',
            __('Zakat Calculator', 'ape-zakat-calculator'),
            __('Zakat Calculator', 'ape-zakat-calculator'),
            'manage_options',
            'ape-zakat',
            [$this, 'render']
        );
    }

    /**
     * Dashboard is stored on a string key, so it sorts below this item.
     * Keep Dashboard directly above Zakat Calculator.
     */
    public function placeAfterDashboard(): void
    {
        global $submenu;

        $parent = 'ape-donate.php';
        if (empty($submenu[$parent]) || !is_array($submenu[$parent])) {
            return;
        }

        $dashboardKey = null;
        $zakatKey = null;

        foreach ($submenu[$parent] as $key => $item) {
            $slug = isset($item[2]) ? (string) $item[2] : '';
            if ($dashboardKey === null && ($key === 'dashboard' || str_contains($slug, '#/dashboard'))) {
                $dashboardKey = $key;
            }
            if ($zakatKey === null && $slug === 'ape-zakat') {
                $zakatKey = $key;
            }
        }

        if ($dashboardKey === null || $zakatKey === null) {
            return;
        }

        $dashboard = $submenu[$parent][$dashboardKey];
        $zakat = $submenu[$parent][$zakatKey];
        $ordered = [];
        $placed = false;

        foreach ($submenu[$parent] as $key => $item) {
            if ($key === $dashboardKey || $key === $zakatKey) {
                if (!$placed) {
                    $ordered[$dashboardKey] = $dashboard;
                    $ordered[$zakatKey] = $zakat;
                    $placed = true;
                }
                continue;
            }
            $ordered[$key] = $item;
        }

        $submenu[$parent] = $ordered;
    }

    public function assets(string $hook): void
    {
        if (!isset($_GET['page']) || $_GET['page'] !== 'ape-zakat') {
            return;
        }

        wp_enqueue_style('wp-color-picker');
        wp_enqueue_style('ape-zakat-open-sans', 'https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700&display=swap', [], null);
        $css = APEZK_PATH . 'assets/css/admin.css';
        $js = APEZK_PATH . 'assets/js/admin.js';
        wp_enqueue_style('ape-zakat-admin', APEZK_URL . 'assets/css/admin.css', [], file_exists($css) ? (string) filemtime($css) : APEZK_VERSION);
        wp_enqueue_script('ape-zakat-admin', APEZK_URL . 'assets/js/admin.js', ['jquery', 'wp-color-picker'], file_exists($js) ? (string) filemtime($js) : APEZK_VERSION, true);
    }

    public function handle(): void
    {
        if (!isset($_GET['page']) || $_GET['page'] !== 'ape-zakat') {
            return;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return;
        }

        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to change these settings.', 'ape-zakat-calculator'));
        }

        check_admin_referer('apezk_settings', 'apezk_nonce');

        $tabs = array_keys(self::tabs());
        $tab = sanitize_key(wp_unslash($_POST['apezk_tab'] ?? 'general'));
        if (!in_array($tab, $tabs, true)) {
            $tab = 'general';
        }

        $action = sanitize_key(wp_unslash($_POST['apezk_action'] ?? 'save'));
        $existing = Settings::get();

        if ($action === 'reset_design') {
            $existing['design'] = Settings::defaults()['design'];
            Settings::update($existing);
            $this->redirect($tab, ['updated' => '1']);
        }

        if ($action === 'reset_all') {
            if (empty($_POST['reset_confirm'])) {
                $this->redirect($tab, [], [__('Tick the confirmation box before resetting every setting.', 'ape-zakat-calculator')]);
            }
            $defaults = Settings::defaults();
            $defaults['general'] = array_merge($defaults['general'], Settings::currencySeed());
            Settings::update($defaults);
            $this->redirect('general', ['updated' => '1']);
        }

        if ($action === 'delete_calculations') {
            if (empty($_POST['delete_confirm'])) {
                $this->redirect($tab, [], [__('Tick the confirmation box before deleting saved calculations.', 'ape-zakat-calculator')]);
            }
            CalculationRepository::deleteAll();
            $this->redirect($tab, ['updated' => '1']);
        }

        $posted = wp_unslash($_POST);
        $input = $existing;
        if ($tab === 'general') {
            $input['general'] = is_array($posted['general'] ?? null) ? $posted['general'] : [];
            $input['asset_enabled'] = is_array($posted['asset_enabled'] ?? null) ? $posted['asset_enabled'] : [];
            $input['debt_enabled'] = is_array($posted['debt_enabled'] ?? null) ? $posted['debt_enabled'] : [];
        } else {
            $input[$tab] = is_array($posted[$tab] ?? null) ? $posted[$tab] : [];
        }

        $result = SettingsSanitizer::sanitize($input, $existing, $tab);
        Settings::update($result['settings']);
        $this->redirect($tab, ['updated' => '1'], $result['errors']);
    }

    /**
     * @param string[] $errors
     * @param array<string, string> $args
     */
    private function redirect(string $tab, array $args, array $errors = []): void
    {
        set_transient($this->noticeKey(), [
            'errors' => $errors,
            'updated' => $errors === [] && isset($args['updated']),
        ], 60);

        wp_safe_redirect(add_query_arg(array_merge([
            'page' => 'ape-zakat',
            'tab' => $tab,
        ], $args), admin_url('admin.php')));
        exit;
    }

    public function render(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to view these settings.', 'ape-zakat-calculator'));
        }

        $tabs = self::tabs();
        $tab = sanitize_key(wp_unslash($_GET['tab'] ?? 'general'));
        if (!isset($tabs[$tab])) {
            $tab = 'general';
        }

        $settings = Settings::get();
        $donationCurrency = Settings::donationCurrency();
        $currencies = Settings::currencyChoices();
        $notice = get_transient($this->noticeKey());
        if (is_array($notice)) {
            delete_transient($this->noticeKey());
        } else {
            $notice = [];
        }

        $nisab = Settings::nisabMinor($settings);
        $nisabLabel = Money::format(
            $nisab,
            (int) $settings['general']['decimal_places'],
            (string) $settings['general']['decimal_separator'],
            (string) $settings['general']['thousand_separator'],
            (string) $settings['general']['currency_symbol'],
            (string) $settings['general']['currency_position']
        );

        include APEZK_PATH . 'views/admin/settings.php';
    }

    private function noticeKey(): string
    {
        return 'apezk_notice_' . get_current_user_id();
    }
}

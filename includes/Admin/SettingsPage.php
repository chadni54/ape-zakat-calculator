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
        add_action('admin_menu', [$this, 'keepDashboardFirst'], 999);
        add_action('admin_head', [$this, 'hideWordPressMenuItem']);
        add_action('admin_init', [$this, 'handle']);
        add_action('wp_ajax_apezk_embed', [$this, 'embed']);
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
     * Dashboard uses a string key, so it can sort below this screen.
     * Keep it first so Ape Donate still opens the dashboard.
     */
    public function keepDashboardFirst(): void
    {
        global $submenu;

        $parent = 'ape-donate.php';
        if (empty($submenu[$parent]) || !is_array($submenu[$parent])) {
            return;
        }

        $dashboardKey = null;
        foreach ($submenu[$parent] as $key => $item) {
            $slug = isset($item[2]) ? (string) $item[2] : '';
            if ($key === 'dashboard' || str_contains($slug, '#/dashboard')) {
                $dashboardKey = $key;
                break;
            }
        }

        if ($dashboardKey === null || array_key_first($submenu[$parent]) === $dashboardKey) {
            return;
        }

        $dashboard = $submenu[$parent][$dashboardKey];
        unset($submenu[$parent][$dashboardKey]);
        $submenu[$parent] = [$dashboardKey => $dashboard] + $submenu[$parent];
    }

    /**
     * The calculator opens from the Ape Donate sidebar, after Settings.
     * The WordPress submenu entry stays registered so the screen still loads.
     */
    public function hideWordPressMenuItem(): void
    {
        echo '<style>#toplevel_page_ape-donate .wp-submenu li:has(> a[href="admin.php?page=ape-zakat"]){display:none!important}</style>';
    }

    public function assets(string $hook): void
    {
        if ($hook === 'toplevel_page_ape-donate') {
            $this->enqueueHost();
        }

        if (!isset($_GET['page']) || $_GET['page'] !== 'ape-zakat') {
            return;
        }

        if ($this->isEmbed()) {
            add_filter('admin_body_class', static function (string $classes): string {
                return $classes . ' apezk-embed';
            });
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

        $this->processPost();
    }

    /**
     * Small document for the in-app section. Skips the WordPress admin chrome.
     */
    public function embed(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to view these settings.', 'ape-zakat-calculator'));
        }

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            $this->processPost();
        }

        nocache_headers();
        header('Content-Type: text/html; charset=' . get_bloginfo('charset'));

        $css = APEZK_PATH . 'assets/css/admin.css';
        $js = APEZK_PATH . 'assets/js/admin.js';
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_style('ape-zakat-admin', APEZK_URL . 'assets/css/admin.css', ['wp-color-picker'], file_exists($css) ? (string) filemtime($css) : APEZK_VERSION);
        wp_enqueue_script('ape-zakat-admin', APEZK_URL . 'assets/js/admin.js', ['jquery', 'wp-color-picker'], file_exists($js) ? (string) filemtime($js) : APEZK_VERSION, true);

        echo '<!DOCTYPE html><html><head><meta charset="' . esc_attr(get_bloginfo('charset')) . '"><meta name="viewport" content="width=device-width, initial-scale=1">';
        wp_print_styles(['wp-color-picker', 'ape-zakat-admin']);
        echo '</head><body class="wp-admin apezk-embed">';
        $this->includeView(true, admin_url('admin-ajax.php?action=apezk_embed'));
        wp_print_scripts(['jquery', 'wp-color-picker', 'ape-zakat-admin']);
        echo '</body></html>';
        exit;
    }

    private function processPost(): void
    {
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

        if ($this->isAjaxEmbed()) {
            wp_safe_redirect(add_query_arg(array_merge([
                'action' => 'apezk_embed',
                'tab' => $tab,
            ], $args), admin_url('admin-ajax.php')));
            exit;
        }

        $query = [
            'page' => 'ape-zakat',
            'tab' => $tab,
        ];
        if ($this->isEmbed()) {
            $query['apezk_embed'] = '1';
        }

        wp_safe_redirect(add_query_arg(array_merge($query, $args), admin_url('admin.php')));
        exit;
    }

    public function render(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to view these settings.', 'ape-zakat-calculator'));
        }

        $this->includeView($this->isEmbed(), '');
    }

    private function includeView(bool $embed, string $embedUrl): void
    {
        $tabs = self::tabs();
        $tab = sanitize_key(wp_unslash($_REQUEST['tab'] ?? 'general'));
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

    private function isEmbed(): bool
    {
        return isset($_REQUEST['apezk_embed']) && (string) wp_unslash($_REQUEST['apezk_embed']) === '1';
    }

    private function isAjaxEmbed(): bool
    {
        return isset($_REQUEST['action']) && (string) wp_unslash($_REQUEST['action']) === 'apezk_embed';
    }

    private function enqueueHost(): void
    {
        $css = APEZK_PATH . 'assets/css/host.css';
        $js = APEZK_PATH . 'assets/js/host.js';
        wp_enqueue_style('ape-zakat-host', APEZK_URL . 'assets/css/host.css', [], file_exists($css) ? (string) filemtime($css) : APEZK_VERSION);
        wp_enqueue_script('ape-zakat-host', APEZK_URL . 'assets/js/host.js', [], file_exists($js) ? (string) filemtime($js) : APEZK_VERSION, true);
    }

    private function noticeKey(): string
    {
        return 'apezk_notice_' . get_current_user_id();
    }
}

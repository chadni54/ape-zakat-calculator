<?php

namespace ApeZakat;

if (!defined('ABSPATH')) {
    exit;
}

use ApeZakat\Admin\SettingsPage;
use ApeZakat\Database\CalculationRepository;
use ApeZakat\Database\Table;
use ApeZakat\Frontend\Shortcode;
use ApeZakat\Http\RestController;

/**
 * Boots the add-on after Ape Donate is available.
 */
class Plugin
{
    private static ?self $instance = null;

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct()
    {
        add_action('init', [$this, 'textdomain']);

        $checker = new DependencyChecker();
        if (!$checker->isActive()) {
            add_action('admin_notices', [$checker, 'notice']);
            return;
        }

        add_action('plugins_loaded', [$this, 'maybeUpgrade'], 30);
        (new SettingsPage())->register();
        (new Shortcode())->register();
        (new RestController())->register();
        (new Privacy())->register();
        add_action('apezk_purge_calculations', [CalculationRepository::class, 'deleteExpired']);
    }

    public function textdomain(): void
    {
        load_plugin_textdomain('ape-zakat-calculator', false, dirname(APEZK_BASENAME) . '/languages');
    }

    public function maybeUpgrade(): void
    {
        if (get_option('apezk_db_version') === APEZK_DB_VERSION) {
            return;
        }

        Table::create();
    }

    public static function activate(): void
    {
        Table::create();
        if (!wp_next_scheduled('apezk_purge_calculations')) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'apezk_purge_calculations');
        }
    }

    public static function deactivate(): void
    {
        wp_clear_scheduled_hook('apezk_purge_calculations');
    }

    public static function uninstall(): void
    {
        Table::drop();
        delete_option(Settings::OPTION);
        wp_clear_scheduled_hook('apezk_purge_calculations');
    }
}

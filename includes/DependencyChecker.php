<?php

namespace ApeZakat;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Ape Zakat runs only while Ape Donate is active.
 */
class DependencyChecker
{
    public function isActive(): bool
    {
        if (defined('ApeDonate_VERSION') || class_exists('\\ApeDonate\\Core\\Plugin')) {
            return true;
        }

        if (!function_exists('is_plugin_active')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        foreach ((array) get_option('active_plugins', []) as $plugin) {
            if (basename((string) $plugin) === 'ape-donate.php') {
                return true;
            }
        }

        return is_plugin_active('ape-donate/ape-donate.php');
    }

    public function notice(): void
    {
        if (!current_user_can('activate_plugins')) {
            return;
        }

        echo '<div class="notice notice-error"><p>';
        echo esc_html__('Ape Zakat Calculator requires Ape Donate to be installed and activated.', 'ape-zakat-calculator');
        echo '</p></div>';
    }
}

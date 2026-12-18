<?php

/**
 * Plugin Name:       Ape Zakat Calculator
 * Plugin URI:        https://codeape.app
 * Description:       Multi-step zakat calculator add-on for Ape Donate.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      8.1
 * Requires Plugins:  ape-donate
 * Author:            Codeape
 * Author URI:        https://codeape.app
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ape-zakat-calculator
 * Domain Path:       /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('APEZK_VERSION', '1.0.0');
define('APEZK_DB_VERSION', '1.0.0');
define('APEZK_FILE', __FILE__);
define('APEZK_PATH', plugin_dir_path(__FILE__));
define('APEZK_URL', plugin_dir_url(__FILE__));
define('APEZK_BASENAME', plugin_basename(__FILE__));

require_once APEZK_PATH . 'autoloader.php';

/**
 * Boot after other plugins so Ape Donate can be detected.
 */
function apezk_init(): void
{
    \ApeZakat\Plugin::instance();
}

add_action('plugins_loaded', 'apezk_init', 20);

register_activation_hook(__FILE__, static function (): void {
    require_once APEZK_PATH . 'autoloader.php';
    \ApeZakat\Plugin::activate();
});

register_deactivation_hook(__FILE__, static function (): void {
    require_once APEZK_PATH . 'autoloader.php';
    \ApeZakat\Plugin::deactivate();
});

<?php

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

require_once plugin_dir_path(__FILE__) . 'autoloader.php';

if (class_exists(\ApeZakat\Plugin::class)) {
    \ApeZakat\Plugin::uninstall();
}

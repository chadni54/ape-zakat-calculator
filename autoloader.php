<?php

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('apezk_autoload')) {
    /**
     * @param string $class Fully-qualified class name.
     */
    function apezk_autoload(string $class): void
    {
        $prefix = 'ApeZakat\\';
        $base = __DIR__ . '/includes/';
        if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
            return;
        }

        $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
        $file = $base . $relative . '.php';
        if (file_exists($file)) {
            require $file;
        }
    }

    spl_autoload_register('apezk_autoload');
}

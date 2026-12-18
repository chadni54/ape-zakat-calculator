<?php

namespace ApeZakat\Database;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Saved-calculation table. Rows exist only after a visitor chooses to save.
 */
class Table
{
    public static function name(): string
    {
        global $wpdb;

        return $wpdb->prefix . 'apezk_calculation';
    }

    public static function create(): void
    {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $table = self::name();
        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            token_hash char(64) NOT NULL,
            user_id bigint(20) unsigned NULL,
            email varchar(190) NULL,
            marketing_consent tinyint(1) NOT NULL DEFAULT 0,
            currency char(3) NOT NULL DEFAULT '',
            inputs_json longtext NULL,
            totals_json longtext NULL,
            methodology_json longtext NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            expires_at datetime NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY token_hash (token_hash),
            KEY email (email),
            KEY expires_at (expires_at)
        ) {$charset};";

        dbDelta($sql);
        update_option('apezk_db_version', APEZK_DB_VERSION, false);
    }

    public static function drop(): void
    {
        global $wpdb;

        $table = self::name();
        $wpdb->query("DROP TABLE IF EXISTS {$table}");
        delete_option('apezk_db_version');
    }
}

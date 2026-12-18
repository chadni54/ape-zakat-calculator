<?php

namespace ApeZakat\Database;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Prepared access to saved calculations.
 */
class CalculationRepository
{
    /**
     * @param array<string, mixed> $row
     */
    public static function insert(array $row): int
    {
        global $wpdb;

        $ok = $wpdb->insert(
            Table::name(),
            [
                'token_hash' => $row['token_hash'],
                'user_id' => $row['user_id'],
                'email' => $row['email'],
                'marketing_consent' => $row['marketing_consent'],
                'currency' => $row['currency'],
                'inputs_json' => $row['inputs_json'],
                'totals_json' => $row['totals_json'],
                'methodology_json' => $row['methodology_json'],
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at'],
                'expires_at' => $row['expires_at'],
            ],
            ['%s', '%d', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s']
        );

        if (!$ok) {
            return 0;
        }

        return (int) $wpdb->insert_id;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByTokenHash(string $hash): ?array
    {
        global $wpdb;

        $table = Table::name();
        $row = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$table} WHERE token_hash = %s LIMIT 1", $hash),
            ARRAY_A
        );

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function findByEmail(string $email): array
    {
        global $wpdb;

        $table = Table::name();
        $rows = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM {$table} WHERE email = %s ORDER BY id DESC LIMIT 100", $email),
            ARRAY_A
        );

        return is_array($rows) ? $rows : [];
    }

    public static function deleteByEmail(string $email): void
    {
        global $wpdb;

        $wpdb->delete(Table::name(), ['email' => $email], ['%s']);
    }

    public static function deleteExpired(): int
    {
        global $wpdb;

        $table = Table::name();
        $now = current_time('mysql', true);
        $count = $wpdb->query(
            $wpdb->prepare("DELETE FROM {$table} WHERE expires_at IS NOT NULL AND expires_at < %s", $now)
        );

        return is_int($count) ? $count : 0;
    }

    public static function deleteAll(): void
    {
        global $wpdb;

        $table = Table::name();
        $wpdb->query("DELETE FROM {$table}");
    }
}

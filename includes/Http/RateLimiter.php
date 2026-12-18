<?php

namespace ApeZakat\Http;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Transient rate limits for public save and retrieve requests.
 */
class RateLimiter
{
    public static function allow(string $bucket, int $limit, int $window): bool
    {
        $key = 'apezk_rl_' . md5($bucket);
        $count = (int) get_transient($key);
        if ($count >= $limit) {
            return false;
        }

        set_transient($key, $count + 1, $window);

        return true;
    }

    public static function clientIp(): string
    {
        $remote = isset($_SERVER['REMOTE_ADDR'])
            ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']))
            : '';

        $trust = (bool) apply_filters('apezk_trust_forwarded_for', false);
        if (!$trust || empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return $remote !== '' ? $remote : '0.0.0.0';
        }

        $parts = explode(',', sanitize_text_field(wp_unslash($_SERVER['HTTP_X_FORWARDED_FOR'])));
        $forwarded = trim((string) ($parts[0] ?? ''));
        if (filter_var($forwarded, FILTER_VALIDATE_IP)) {
            return $forwarded;
        }

        return $remote !== '' ? $remote : '0.0.0.0';
    }
}

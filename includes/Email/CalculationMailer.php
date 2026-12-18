<?php

namespace ApeZakat\Email;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Sends the private calculation link. The message does not include a marketing list.
 */
class CalculationMailer
{
    /**
     * @param array<string, mixed> $settings
     * @param array<string, string> $summary
     */
    public static function send(string $to, array $settings, array $summary, string $link): bool
    {
        $email = $settings['email'] ?? [];
        $subject = (string) ($email['subject'] ?? __('Your zakat calculation', 'ape-zakat-calculator'));
        $body = (string) ($email['body'] ?? '');
        $replacements = [
            '{nisab}' => (string) ($summary['nisab'] ?? ''),
            '{total_assets}' => (string) ($summary['total_assets'] ?? ''),
            '{liabilities}' => (string) ($summary['liabilities'] ?? ''),
            '{net}' => (string) ($summary['net'] ?? ''),
            '{rate}' => (string) ($summary['rate'] ?? ''),
            '{zakat}' => (string) ($summary['zakat'] ?? ''),
            '{currency}' => (string) ($settings['general']['currency'] ?? ''),
            '{link}' => $link,
        ];
        $message = strtr($body, $replacements);

        $fromAddress = sanitize_email((string) ($email['from_address'] ?? ''));
        $fromName = sanitize_text_field((string) ($email['from_name'] ?? ''));
        $filterAddress = static function () use ($fromAddress) {
            return $fromAddress;
        };
        $filterName = static function () use ($fromName) {
            return $fromName;
        };

        if ($fromAddress !== '' && is_email($fromAddress)) {
            add_filter('wp_mail_from', $filterAddress);
        }
        if ($fromName !== '') {
            add_filter('wp_mail_from_name', $filterName);
        }

        $sent = wp_mail($to, $subject, $message);

        remove_filter('wp_mail_from', $filterAddress);
        remove_filter('wp_mail_from_name', $filterName);

        return (bool) $sent;
    }

    public static function notifyAdmin(): void
    {
        $admin = sanitize_email((string) get_option('admin_email'));
        if ($admin === '' || !is_email($admin)) {
            return;
        }

        wp_mail(
            $admin,
            __('A zakat calculation was saved', 'ape-zakat-calculator'),
            __('A visitor saved a zakat calculation. The figures were not included in this notice.', 'ape-zakat-calculator')
        );
    }
}

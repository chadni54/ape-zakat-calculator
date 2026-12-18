<?php

namespace ApeZakat\Http;

if (!defined('ABSPATH')) {
    exit;
}

use ApeZakat\Calculator\Presenter;
use ApeZakat\Calculator\Submission;
use ApeZakat\Calculator\WealthCalculator;
use ApeZakat\Database\CalculationRepository;
use ApeZakat\Email\CalculationMailer;
use ApeZakat\Settings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Public save and retrieve routes. Amounts are recalculated on the server.
 */
class RestController
{
    public function register(): void
    {
        add_action('rest_api_init', [$this, 'routes']);
    }

    public function routes(): void
    {
        register_rest_route('ape-zakat/v1', '/calculations', [
            'methods' => 'POST',
            'callback' => [$this, 'store'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('ape-zakat/v1', '/calculations/retrieve', [
            'methods' => 'POST',
            'callback' => [$this, 'retrieve'],
            'permission_callback' => '__return_true',
        ]);
    }

    public function store(WP_REST_Request $request): WP_REST_Response
    {
        $settings = Settings::get();
        if (empty($settings['advanced']['rest_enabled']) || empty($settings['general']['enable_save']) || empty($settings['general']['enabled'])) {
            return $this->message(__('Saving is not available.', 'ape-zakat-calculator'), 404);
        }

        if (!$this->nonceOk($request)) {
            return $this->message(__('Your session expired. Reload the page and try again.', 'ape-zakat-calculator'), 403);
        }

        if (trim((string) $request->get_param('company')) !== '') {
            return $this->message(__('Could not save that calculation.', 'ape-zakat-calculator'), 400);
        }

        $emailOn = !empty($settings['general']['enable_email']) && !empty($settings['email']['enabled']);
        $email = sanitize_email((string) $request->get_param('email'));
        if ($emailOn && !is_email($email)) {
            return $this->message(__('Enter a valid email address.', 'ape-zakat-calculator'), 422);
        }
        if (!$emailOn) {
            $email = '';
        }

        $ip = RateLimiter::clientIp();
        $emailAllowed = $email === '' || RateLimiter::allow('email:' . strtolower($email), 5, HOUR_IN_SECONDS);
        if (!RateLimiter::allow('save:' . $ip, 20, HOUR_IN_SECONDS) || !$emailAllowed) {
            return $this->message(__('Please wait a few minutes and try again.', 'ape-zakat-calculator'), 429);
        }

        $built = Submission::build($request->get_json_params() ?: [], $settings);
        if ($built['error'] !== '') {
            $this->debug($settings, 'save rejected');
            return $this->message(__('Check the amounts and try again.', 'ape-zakat-calculator'), 422);
        }

        $result = (new WealthCalculator())->calculate($built['input']);
        $summary = Presenter::present($result, $settings);
        $token = bin2hex(random_bytes(32));
        $now = current_time('mysql', true);
        $days = (int) ($settings['advanced']['retention_days'] ?? 365);
        $expires = gmdate('Y-m-d H:i:s', time() + ($days * DAY_IN_SECONDS));
        $consent = rest_sanitize_boolean($request->get_param('marketing_consent'));

        $storedInputs = [
            'lines' => $request->get_param('lines'),
            'debts' => $request->get_param('debts'),
            'hawl_met' => !empty($built['input']['hawl_met']),
        ];
        $encodedInputs = wp_json_encode($storedInputs);
        if (!is_string($encodedInputs) || strlen($encodedInputs) > 100000) {
            return $this->message(__('That calculation is too large to save.', 'ape-zakat-calculator'), 422);
        }

        $id = CalculationRepository::insert([
            'token_hash' => hash('sha256', $token),
            'user_id' => get_current_user_id() > 0 ? get_current_user_id() : null,
            'email' => $email !== '' ? $email : null,
            'marketing_consent' => $consent ? 1 : 0,
            'currency' => (string) ($settings['general']['currency'] ?? ''),
            'inputs_json' => $encodedInputs,
            'totals_json' => wp_json_encode($result),
            'methodology_json' => wp_json_encode([
                'rate_percent' => $settings['calculation']['rate_percent'] ?? '',
                'nisab_method' => $settings['calculation']['nisab_method'] ?? '',
                'nisab_minor' => $built['input']['nisab'] ?? 0,
            ]),
            'created_at' => $now,
            'updated_at' => $now,
            'expires_at' => $expires,
        ]);

        if ($id <= 0) {
            $this->debug($settings, 'save failed');
            return $this->message(__('Could not save that calculation.', 'ape-zakat-calculator'), 500);
        }

        if ($consent && $email !== '') {
            do_action('apezk_marketing_consent', $email, $id);
        }

        $response = [
            'message' => __('Your calculation is saved on this server. Copy the private code below. It is shown once.', 'ape-zakat-calculator'),
            'summary' => $summary,
        ];

        if ($emailOn && $email !== '') {
            $link = $this->pageUrl((string) $request->get_param('page_url')) . '#apezk=' . $token;
            $sent = CalculationMailer::send($email, $settings, [
                'nisab' => (string) $summary['nisab'],
                'total_assets' => (string) $summary['total_assets'],
                'liabilities' => (string) $summary['liabilities'],
                'net' => (string) $summary['net'],
                'rate' => (string) $summary['rate'],
                'zakat' => (string) $summary['zakat'],
            ], $link);

            if ($sent) {
                $response['message'] = __('Saved. We emailed you a private link.', 'ape-zakat-calculator');
            } else {
                $response['token'] = $token;
                $response['message'] = __('Saved, but the email could not be sent. Copy this private code now. It will not be shown again.', 'ape-zakat-calculator');
            }
        } else {
            $response['token'] = $token;
        }

        if (!empty($settings['email']['notify_admin'])) {
            CalculationMailer::notifyAdmin();
        }

        return new WP_REST_Response($response, 201);
    }

    public function retrieve(WP_REST_Request $request): WP_REST_Response
    {
        $settings = Settings::get();
        if (empty($settings['advanced']['rest_enabled']) || empty($settings['general']['enabled'])) {
            return $this->message(__('That calculation could not be opened.', 'ape-zakat-calculator'), 404);
        }

        if (!$this->nonceOk($request)) {
            return $this->message(__('Your session expired. Reload the page and try again.', 'ape-zakat-calculator'), 403);
        }

        if (!RateLimiter::allow('retrieve:' . RateLimiter::clientIp(), 30, HOUR_IN_SECONDS)) {
            return $this->message(__('Please wait a few minutes and try again.', 'ape-zakat-calculator'), 429);
        }

        $token = strtolower((string) $request->get_param('token'));
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return $this->message(__('That calculation could not be opened.', 'ape-zakat-calculator'), 404);
        }

        $row = CalculationRepository::findByTokenHash(hash('sha256', $token));
        if ($row === null || $this->expired($row)) {
            return $this->message(__('That calculation could not be opened.', 'ape-zakat-calculator'), 404);
        }

        $totals = json_decode((string) ($row['totals_json'] ?? ''), true);
        if (!is_array($totals)) {
            return $this->message(__('That calculation could not be opened.', 'ape-zakat-calculator'), 404);
        }

        return new WP_REST_Response([
            'summary' => Presenter::present($totals, $settings),
        ], 200);
    }

    private function nonceOk(WP_REST_Request $request): bool
    {
        $nonce = (string) $request->get_param('nonce');

        return $nonce !== '' && wp_verify_nonce($nonce, 'apezk_public') !== false;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function expired(array $row): bool
    {
        $expires = (string) ($row['expires_at'] ?? '');
        if ($expires === '') {
            return false;
        }

        $stamp = strtotime($expires . ' UTC');

        return $stamp !== false && $stamp < time();
    }

    private function pageUrl(string $url): string
    {
        $url = esc_url_raw($url);
        $host = wp_parse_url($url, PHP_URL_HOST);
        $home = wp_parse_url(home_url(), PHP_URL_HOST);
        if (!is_string($host) || !is_string($home) || strtolower($host) !== strtolower($home)) {
            return home_url('/');
        }

        $stripped = strtok($url, '#');

        return is_string($stripped) && $stripped !== '' ? $stripped : home_url('/');
    }

    /**
     * @param array<string, mixed> $settings
     */
    private function debug(array $settings, string $note): void
    {
        if (empty($settings['advanced']['debug'])) {
            return;
        }

        error_log('Ape Zakat: ' . $note);
    }

    private function message(string $message, int $status): WP_REST_Response
    {
        return new WP_REST_Response(['message' => $message], $status);
    }
}

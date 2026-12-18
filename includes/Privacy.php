<?php

namespace ApeZakat;

if (!defined('ABSPATH')) {
    exit;
}

use ApeZakat\Database\CalculationRepository;

/**
 * Export and erase saved calculations by email address.
 */
class Privacy
{
    public function register(): void
    {
        add_filter('wp_privacy_personal_data_exporters', [$this, 'exporter']);
        add_filter('wp_privacy_personal_data_erasers', [$this, 'eraser']);
    }

    /**
     * @param array<string, mixed> $exporters
     * @return array<string, mixed>
     */
    public function exporter(array $exporters): array
    {
        $exporters['ape-zakat'] = [
            'exporter_friendly_name' => __('Ape Zakat Calculator', 'ape-zakat-calculator'),
            'callback' => [$this, 'export'],
        ];

        return $exporters;
    }

    /**
     * @param array<string, mixed> $erasers
     * @return array<string, mixed>
     */
    public function eraser(array $erasers): array
    {
        $erasers['ape-zakat'] = [
            'eraser_friendly_name' => __('Ape Zakat Calculator', 'ape-zakat-calculator'),
            'callback' => [$this, 'erase'],
        ];

        return $erasers;
    }

    /**
     * @return array<string, mixed>
     */
    public function export(string $email, int $page = 1): array
    {
        $items = [];
        foreach (CalculationRepository::findByEmail($email) as $row) {
            $totals = json_decode((string) ($row['totals_json'] ?? ''), true);
            $zakat = is_array($totals) ? (string) ($totals['zakat'] ?? '') : '';
            $items[] = [
                'group_id' => 'ape-zakat',
                'group_label' => __('Zakat calculations', 'ape-zakat-calculator'),
                'item_id' => 'apezk-' . (string) ($row['id'] ?? ''),
                'data' => [
                    [
                        'name' => __('Date', 'ape-zakat-calculator'),
                        'value' => (string) ($row['created_at'] ?? ''),
                    ],
                    [
                        'name' => __('Currency', 'ape-zakat-calculator'),
                        'value' => (string) ($row['currency'] ?? ''),
                    ],
                    [
                        'name' => __('Zakat minor units', 'ape-zakat-calculator'),
                        'value' => $zakat,
                    ],
                    [
                        'name' => __('Marketing consent', 'ape-zakat-calculator'),
                        'value' => !empty($row['marketing_consent']) ? __('Yes', 'ape-zakat-calculator') : __('No', 'ape-zakat-calculator'),
                    ],
                ],
            ];
        }

        return [
            'data' => $items,
            'done' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function erase(string $email, int $page = 1): array
    {
        CalculationRepository::deleteByEmail($email);

        return [
            'items_removed' => true,
            'items_retained' => false,
            'messages' => [],
            'done' => true,
        ];
    }
}

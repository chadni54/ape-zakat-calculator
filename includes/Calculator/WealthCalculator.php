<?php

namespace ApeZakat\Calculator;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Wealth zakat on net eligible assets.
 *
 * Each line is a raw amount in minor units and an eligibility percent
 * (100% = 10000). The rate is applied once to net wealth, not to each asset.
 */
final class WealthCalculator
{
    /**
     * @param array{
     *   lines?: array<int, array{group?: string, bucket?: string, amount?: int, percent?: int}>,
     *   debts?: array<int, array{group?: string, bucket?: string, amount?: int, deductible?: bool}>,
     *   nisab?: int,
     *   rate_hundredths?: int,
     *   hawl_required?: bool,
     *   hawl_met?: bool
     * } $input
     * @return array<string, mixed>
     */
    public function calculate(array $input): array
    {
        $groups = [];
        $totalAssets = 0;

        foreach ($input['lines'] ?? [] as $line) {
            $amount = max(0, (int) ($line['amount'] ?? 0));
            $percent = max(0, (int) ($line['percent'] ?? 0));
            $included = Money::mulDivRound($amount, $percent, 10000);
            $group = (string) ($line['group'] ?? 'other');

            if (!isset($groups[$group])) {
                $groups[$group] = 0;
            }

            $groups[$group] += $included;
            $totalAssets += $included;
        }

        $deductible = 0;
        foreach ($input['debts'] ?? [] as $debt) {
            if (empty($debt['deductible'])) {
                continue;
            }
            $deductible += max(0, (int) ($debt['amount'] ?? 0));
        }

        $net = max(0, $totalAssets - $deductible);
        $nisab = max(0, (int) ($input['nisab'] ?? 0));
        $rate = max(0, (int) ($input['rate_hundredths'] ?? 0));
        $hawlRequired = !empty($input['hawl_required']);
        $hawlMet = array_key_exists('hawl_met', $input) ? (bool) $input['hawl_met'] : true;
        $nisabMet = $nisab > 0 && $net >= $nisab;
        $ifDue = $nisabMet ? Money::mulDivRound($net, $rate, 10000) : 0;
        $payable = ($hawlRequired && !$hawlMet) ? 0 : $ifDue;

        return [
            'groups' => $groups,
            'total_assets' => $totalAssets,
            'deductible_liabilities' => $deductible,
            'net' => $net,
            'nisab' => $nisab,
            'nisab_met' => $nisabMet,
            'hawl_required' => $hawlRequired,
            'hawl_met' => $hawlMet,
            'rate_hundredths' => $rate,
            'zakat_if_due' => $ifDue,
            'zakat' => $payable,
        ];
    }
}

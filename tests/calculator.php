<?php

/**
 * Standalone checks for the zakat money engine. No WordPress load.
 *
 * Usage: php tests/calculator.php
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__) . '/');
}

require dirname(__DIR__) . '/includes/Calculator/Money.php';
require dirname(__DIR__) . '/includes/Calculator/MetalValue.php';
require dirname(__DIR__) . '/includes/Calculator/WealthCalculator.php';

use ApeZakat\Calculator\MetalValue;
use ApeZakat\Calculator\Money;
use ApeZakat\Calculator\WealthCalculator;

$failed = 0;

function check(string $name, bool $ok, string $detail = ''): void
{
    global $failed;
    if ($ok) {
        echo "PASS  {$name}\n";
        return;
    }

    $failed++;
    echo "FAIL  {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
}

$calc = new WealthCalculator();

$sample = $calc->calculate([
    'lines' => [
        ['group' => 'cash', 'amount' => 60587506, 'percent' => 10000],
    ],
    'debts' => [
        ['amount' => 15737800, 'deductible' => true],
    ],
    'nisab' => 60072,
    'rate_hundredths' => 250,
    'hawl_required' => true,
    'hawl_met' => true,
]);

check('illustrative net', $sample['net'] === 44849706, (string) $sample['net']);
check('illustrative zakat', $sample['zakat'] === 1121243, (string) $sample['zakat']);

$below = $calc->calculate([
    'lines' => [
        ['group' => 'cash', 'amount' => 10000, 'percent' => 10000],
    ],
    'nisab' => 60072,
    'rate_hundredths' => 250,
    'hawl_required' => false,
    'hawl_met' => true,
]);
check('below nisab is zero', $below['zakat'] === 0 && $below['nisab_met'] === false);

$wiped = $calc->calculate([
    'lines' => [
        ['group' => 'cash', 'amount' => 5000, 'percent' => 10000],
    ],
    'debts' => [
        ['amount' => 9000, 'deductible' => true],
    ],
    'nisab' => 100,
    'rate_hundredths' => 250,
    'hawl_required' => false,
]);
check('debts above assets', $wiped['net'] === 0 && $wiped['zakat'] === 0);

$shares = $calc->calculate([
    'lines' => [
        ['group' => 'shares', 'bucket' => 'shares_investment', 'amount' => 1000000, 'percent' => 2500],
    ],
    'nisab' => 100,
    'rate_hundredths' => 250,
    'hawl_required' => false,
    'hawl_met' => true,
]);
check('long-term shares 25 percent', $shares['total_assets'] === 250000, (string) $shares['total_assets']);
check('zakat on eligible shares only', $shares['zakat'] === 6250, (string) $shares['zakat']);

$notDeductible = $calc->calculate([
    'lines' => [
        ['group' => 'cash', 'amount' => 100000, 'percent' => 10000],
    ],
    'debts' => [
        ['amount' => 40000, 'deductible' => false],
    ],
    'nisab' => 1,
    'rate_hundredths' => 250,
    'hawl_required' => false,
]);
check('non-deductible debt ignored', $notDeductible['deductible_liabilities'] === 0 && $notDeductible['net'] === 100000);

$hawl = $calc->calculate([
    'lines' => [
        ['group' => 'cash', 'amount' => 100000, 'percent' => 10000],
    ],
    'nisab' => 100,
    'rate_hundredths' => 250,
    'hawl_required' => true,
    'hawl_met' => false,
]);
check('hawl not met zeros payable', $hawl['zakat'] === 0 && $hawl['zakat_if_due'] === 2500);

$empty = $calc->calculate([
    'nisab' => 100,
    'rate_hundredths' => 250,
]);
check('empty input', $empty['zakat'] === 0 && $empty['total_assets'] === 0);

$zeroNisab = $calc->calculate([
    'lines' => [
        ['group' => 'cash', 'amount' => 500000, 'percent' => 10000],
    ],
    'nisab' => 0,
    'rate_hundredths' => 250,
    'hawl_required' => false,
]);
check('zero nisab does not qualify', $zeroNisab['zakat'] === 0 && $zeroNisab['nisab_met'] === false);

check('parse pounds', Money::parse('250,000.50', 2) === 25000050);
check('empty is zero', Money::parse('', 2) === 0);
check('negative rejected', Money::parse('-5', 2) === null);
check('words rejected', Money::parse('ten', 2) === null);
check('half-up extra digits', Money::parse('10.005', 2) === 1001);
check('percent 2.5', Money::percentHundredths('2.5') === 250);
check('percent 25', Money::percentHundredths('25') === 2500);
check('percent over 100 rejected', Money::percentHundredths('101') === null);

check(
    'gold 10g 22k at 50',
    MetalValue::fromWeight(10000, 22, 24, 5000) === 45833,
    (string) MetalValue::fromWeight(10000, 22, 24, 5000)
);
check(
    'silver 100g 925 at 0.80',
    MetalValue::fromWeight(100000, 925, 1000, 80) === 7400
);
check(
    'silver nisab 612.36g at 1.00',
    MetalValue::nisabFromGrams(612360, 100) === 61236
);

$formatted = Money::format(1121243, 2, '.', ',', '£', 'before');
check('format sample zakat', $formatted === '£11,212.43', $formatted);

require dirname(__DIR__) . '/includes/Settings.php';
require dirname(__DIR__) . '/includes/Calculator/Nisab.php';
require dirname(__DIR__) . '/includes/Calculator/Submission.php';

use ApeZakat\Calculator\Submission;

$settings = [
    'general' => [
        'decimal_places' => 2,
        'decimal_separator' => '.',
        'thousand_separator' => ',',
    ],
    'calculation' => [
        'rate_percent' => '2.5',
        'nisab_method' => 'manual',
        'manual_nisab' => '100',
        'gold_grams' => '87.48',
        'silver_grams' => '612.36',
        'gold_price_per_gram' => '50',
        'silver_price_per_gram' => '1',
        'hawl_enabled' => true,
        'cash' => '100',
        'shares_investment' => '25',
        'metals' => '100',
    ],
    'assets' => [
        'cash' => ['enabled' => true, 'allow_custom' => true, 'extra' => []],
        'shares' => ['enabled' => true, 'allow_custom' => false, 'extra' => []],
        'metals' => ['enabled' => true, 'allow_custom' => false, 'extra' => []],
    ],
    'liabilities' => [
        'mortgage' => ['enabled' => true, 'deductible' => true, 'allow_custom' => false, 'extra' => []],
        'credit_card' => ['enabled' => true, 'deductible' => false, 'allow_custom' => false, 'extra' => []],
    ],
];

$built = Submission::build([
    'hawl_met' => true,
    'lines' => [
        ['group' => 'cash', 'bucket' => 'cash', 'amount' => '10000'],
        ['group' => 'shares', 'bucket' => 'shares_investment', 'amount' => '10000'],
        ['group' => 'metals', 'bucket' => 'gold', 'mode' => 'weight', 'grams' => '10', 'purity' => 22],
    ],
    'debts' => [
        ['group' => 'mortgage', 'bucket' => 'mortgage', 'amount' => '1000'],
        ['group' => 'credit_card', 'bucket' => 'credit_card', 'amount' => '500'],
    ],
], $settings);

check('submission accepted', $built['error'] === '');
$server = (new WealthCalculator())->calculate($built['input']);
check('server counts 25 percent of shares', $server['groups']['shares'] === 250000, (string) ($server['groups']['shares'] ?? ''));
check('server gold 10g 22k at 50', $server['groups']['metals'] === 45833, (string) ($server['groups']['metals'] ?? ''));
check('server ignores non-deductible card', $server['deductible_liabilities'] === 100000, (string) $server['deductible_liabilities']);

exit($failed > 0 ? 1 : 0);

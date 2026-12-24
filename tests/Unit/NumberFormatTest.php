<?php

declare(strict_types=1);

use UAMSWeb\Aether\Infographic\NumberFormat;

/**
 * Chart values are written in AP style, by unit.
 *
 * The cases are those of `UAMS-Web/uamswp-infographic`'s `tests/Unit/NumberFormatTest.php`
 * at `f29c8bb`, so both add-ons write a number the same way.
 *
 * @command  vendor/bin/pest tests/Unit/NumberFormatTest.php
 */
it('formats a value in AP style for its unit', function (float $value, string $unit, string $expected): void {
    // Expect the value written for its unit
    expect(NumberFormat::format($value, $unit))->toBe($expected);
})->with([
    'thousands comma' => [1652.0, 'number', '1,652'],
    'no comma below 1,000' => [999.0, 'number', '999'],
    'comma at 1,000' => [1000.0, 'number', '1,000'],
    'millions' => [1234567.0, 'number', '1,234,567'],
    'no trailing zero' => [12.50, 'number', '12.5'],
    'two decimal places at most' => [3.14159, 'number', '3.14'],
    'zero' => [0.0, 'number', '0'],
    'small percent' => [0.6, 'percent', '0.6%'],
    'percent' => [56.2, 'percent', '56.2%'],
    'whole percent' => [40.0, 'percent', '40%'],
    'dollars' => [2700000.0, 'dollars', '$2,700,000'],
    'cents keep two places' => [12.5, 'dollars', '$12.50'],
    'cents under a dollar' => [0.5, 'dollars', '$0.50'],
    'cents with a thousands comma' => [1234.5, 'dollars', '$1,234.50'],
    'cents with no trailing zero' => [12.34, 'dollars', '$12.34'],
    'whole dollars take no cents' => [12.0, 'dollars', '$12'],
    'cents that round to a whole dollar' => [2.999, 'dollars', '$3'],
    'zero dollars' => [0.0, 'dollars', '$0'],
    'tiny percent keeps its first digits' => [0.004, 'percent', '0.004%'],
    'tiny number is not rounded up to 0.01' => [0.005, 'number', '0.005'],
    'tiny number keeps two digits' => [0.0015, 'number', '0.0015'],
    'tiny number rounds to two digits' => [0.00456, 'number', '0.0046'],
    'tiny dollars' => [0.004, 'dollars', '$0.004'],
    'two decimal places from 0.01 up' => [0.014, 'number', '0.01'],
    'smaller than ten decimal places' => [0.000000000001, 'number', '0'],
    'unknown unit is a number' => [1652.0, 'furlongs', '1,652'],
]);

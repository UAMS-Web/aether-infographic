<?php

declare(strict_types=1);

use UAMSWeb\Aether\Infographic\BarScale;

/**
 * Bars start at zero and are scaled to the largest value, or to 100 for a
 * percent chart.
 *
 * The cases are those of `UAMS-Web/uamswp-infographic`'s `tests/Unit/BarScaleTest.php`
 * at `f29c8bb`, plus an unknown unit.
 *
 * @command  vendor/bin/pest tests/Unit/BarScaleTest.php
 */
it('scales a number chart to its largest value', function (): void {
    // Expect the largest bar full width and the rest in proportion, to two places
    expect(BarScale::widths([19.0, 17.0, 15.0], 'number'))->toBe([100.0, 89.47, 78.95])
        ->and(BarScale::widths([3.0, 1.0], 'number'))->toBe([100.0, 33.33])
        ->and(BarScale::widths([1.0, 4.0], 'number'))->toBe([25.0, 100.0])
        ->and(BarScale::widths([0.5, 0.25], 'number'))->toBe([100.0, 50.0]);
});

it('scales a dollars chart the same way', function (): void {
    // Expect dollars scaled to the largest amount
    expect(BarScale::widths([450000.0, 2700000.0], 'dollars'))->toBe([16.67, 100.0]);
});

it('scales a chart with an unknown unit as a number chart', function (): void {
    // Expect the largest value full width, as for a number chart
    expect(BarScale::widths([50.0, 25.0], 'furlongs'))->toBe([100.0, 50.0]);
});

it('scales a percent chart to 100, not to its largest value', function (): void {
    // Expect each percentage as its own width
    expect(BarScale::widths([56.2, 40.0], 'percent'))->toBe([56.2, 40.0]);
});

it('draws a percent over 100 full width', function (): void {
    // Expect the bar capped at the full width
    expect(BarScale::widths([150.0, 50.0], 'percent'))->toBe([100.0, 50.0]);
});

it('returns zero widths for all-zero values without dividing by zero', function (): void {
    // Expect zeros, a zero bar beside a full one, and nothing for no values
    expect(BarScale::widths([0.0, 0.0], 'number'))->toBe([0.0, 0.0])
        ->and(BarScale::widths([5.0, 0.0], 'number'))->toBe([100.0, 0.0])
        ->and(BarScale::widths([], 'number'))->toBe([]);
});

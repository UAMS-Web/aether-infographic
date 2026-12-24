<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic;

/**
 * Bar widths as percentages of the space a bar may fill. Pure: no Statamic or Laravel calls.
 *
 * Bars always start at zero. A percent chart scales to 100, so a 56.2% row is
 * 56.2% wide and a value over 100 is drawn full width. Any other chart scales
 * to its largest value, which is drawn full width. Widths are rounded to two
 * decimal places, and a chart whose values are all zero gets zero widths.
 *
 * Ported from `UAMS-Web/uamswp-infographic` at `f29c8bb` (`includes/BarScale.php`).
 */
final class BarScale
{
    /**
     * The width of each value's bar, in the order given.
     *
     * @param  list<float>  $values  Values of 0 or more.
     * @param  string  $unit  A `Unit` value; any other string scales as a number.
     * @return list<float> Each bar's width, from 0 to 100.
     */
    public static function widths(array $values, string $unit): array
    {
        if ($values === []) {
            return [];
        }

        // A percent chart fills to 100; any other fills to its largest value
        $scale = $unit === Unit::Percent->value ? 100.0 : max($values);

        return array_map(
            static fn (float $value): float => $scale > 0 ? round(min($value, $scale) / $scale * 100, 2) : 0.0,
            $values
        );
    }
}

<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic;

/**
 * A chart value as AP style writes it. Pure: no Statamic or Laravel calls.
 *
 * Numbers take a thousands comma from 1,000 up, at most two decimal places
 * and no trailing zeros ("12.5", not "12.50"). A value under 0.01 shows its
 * first two digits instead, up to ten decimal places, so it does not read as
 * zero ("0.004"). Percentages carry `%` with no space ("56.2%"). Dollar amounts
 * carry a leading `$`, with cents always as two places ("$12.50") and none on a
 * whole amount ("$2,700,000"). Wording such as "$2.7 million" is the editor's
 * to type in a row's display text.
 *
 * Ported from `UAMS-Web/uamswp-infographic` at `f29c8bb` (`includes/NumberFormat.php`).
 */
final class NumberFormat
{
    /**
     * Format a value for its chart's unit.
     *
     * @param  float  $value  The value, 0 or more.
     * @param  string  $unit  A `Unit` value; any other string is written as a number.
     * @return string The value in AP style.
     */
    public static function format(float $value, string $unit): string
    {
        return match (Unit::tryFrom($unit)) {
            Unit::Percent => self::number($value).'%',
            Unit::Dollars => '$'.self::amount($value),
            default => self::number($value),
        };
    }

    /**
     * The value with a thousands comma and the decimal places it needs, trailing zeros removed.
     *
     * @param  float  $value  The value, 0 or more.
     * @return string The written number.
     */
    private static function number(float $value): string
    {
        // Write every place the value may show, then drop the zeros it does not need
        $text = number_format($value, self::places($value), '.', ',');

        return rtrim(rtrim($text, '0'), '.');
    }

    /**
     * The value as number() writes it, with a single decimal place made two: "12.50", not "12.5".
     *
     * @param  float  $value  The amount, 0 or more.
     * @return string The written amount, without the `$`.
     */
    private static function amount(float $value): string
    {
        // Pad a single place of cents to two
        $text = self::number($value);

        return substr($text, -2, 1) === '.' ? $text.'0' : $text;
    }

    /**
     * The decimal places a value may show: two, or enough for the first two digits of a value under 0.01, up to ten.
     *
     * @param  float  $value  The value, 0 or more.
     * @return int The number of decimal places.
     */
    private static function places(float $value): int
    {
        // The lower bound keeps zero out of log10() and stops at ten places
        $exponent = (int) floor(log10(max($value, 0.000000001)));

        return $exponent < -2 ? 1 - $exponent : 2;
    }
}

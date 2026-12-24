<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic;

/**
 * An "as of" date as AP style writes it. Pure: no Statamic or Laravel calls.
 *
 * With a day, Jan., Feb., Aug., Sept., Oct., Nov. and Dec. are abbreviated
 * and March through July are spelled out ("Sept. 3, 2026", "May 1, 2026").
 * A month alone is always spelled out ("December 2026").
 *
 * Ported from `UAMS-Web/uamswp-infographic` at `f29c8bb` (`includes/ApDate.php`).
 */
final class ApDate
{
    /**
     * Each month's form with a day, January first.
     *
     * A method rather than a constant: a constant's value is fixed at compile
     * time, so no test can run it, and mutation testing reports it uncovered.
     *
     * @return list<string> The twelve month forms.
     */
    private static function withDay(): array
    {
        return ['Jan.', 'Feb.', 'March', 'April', 'May', 'June', 'July', 'Aug.', 'Sept.', 'Oct.', 'Nov.', 'Dec.'];
    }

    /**
     * Each month's form alone or with a year only, January first.
     *
     * @return list<string> The twelve month names.
     */
    private static function alone(): array
    {
        return ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    }

    /**
     * The date as YYYY-MM-DD or YYYY-MM when it is a real calendar date or month, else null.
     *
     * @param  string  $value  The stored value, surrounding spaces allowed.
     * @return string|null The normalized date, or null when it is not a real date or month.
     */
    public static function normalize(string $value): ?string
    {
        // Accept only the two shapes, four-digit year and two-digit month and day
        if (preg_match('/^(?<year>\d{4})-(?<month>\d{2})(?:-(?<day>\d{2}))?$/', trim($value), $match) !== 1) {
            return null;
        }

        $year = (int) $match['year'];
        $month = (int) $match['month'];

        // Refuse a month outside the calendar, and year zero
        if ($month < 1 || $month > 12 || $year < 1) {
            return null;
        }

        // A month alone is complete
        if (! isset($match['day'])) {
            return sprintf('%04d-%02d', $year, $month);
        }

        // A day must exist in that month and year
        $day = (int) $match['day'];

        return checkdate($month, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : null;
    }

    /**
     * The date in AP style, or null when it does not parse.
     *
     * @param  string  $value  The stored value, as normalize() takes it.
     * @return string|null The date in AP style, or null.
     */
    public static function format(string $value): ?string
    {
        $date = self::normalize($value);

        if ($date === null) {
            return null;
        }

        // Split the normalized date into year, month and, when present, day
        $parts = array_map(intval(...), explode('-', $date));

        if (count($parts) === 2) {
            return self::alone()[$parts[1] - 1].' '.$parts[0];
        }

        return self::withDay()[$parts[1] - 1].' '.$parts[2].', '.$parts[0];
    }
}

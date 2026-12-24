<?php

declare(strict_types=1);

use UAMSWeb\Aether\Infographic\ApDate;

/**
 * As-of dates are written in AP style, and a value that is not a real date or
 * month is refused.
 *
 * The cases are those of `UAMS-Web/uamswp-infographic`'s `tests/Unit/ApDateTest.php`
 * at `f29c8bb`.
 *
 * @command  vendor/bin/pest tests/Unit/ApDateTest.php
 */
it('writes a date with a day in AP style', function (string $value, string $expected): void {
    // Expect the month abbreviated or spelled out as AP style does
    expect(ApDate::format($value))->toBe($expected);
})->with([
    ['2026-09-03', 'Sept. 3, 2026'],
    ['2026-05-01', 'May 1, 2026'],
    ['2026-03-15', 'March 15, 2026'],
    ['2026-02-09', 'Feb. 9, 2026'],
    ['2026-01-31', 'Jan. 31, 2026'],
    ['2026-04-30', 'April 30, 2026'],
    ['2026-06-30', 'June 30, 2026'],
    ['2026-07-04', 'July 4, 2026'],
    ['2026-08-01', 'Aug. 1, 2026'],
    ['2026-10-10', 'Oct. 10, 2026'],
    ['2026-11-26', 'Nov. 26, 2026'],
    ['2026-12-11', 'Dec. 11, 2026'],
    ['2028-02-29', 'Feb. 29, 2028'],
]);

it('spells out a month with no day', function (string $value, string $expected): void {
    // Expect the full month name and the year
    expect(ApDate::format($value))->toBe($expected);
})->with([
    ['2026-01', 'January 2026'],
    ['2026-02', 'February 2026'],
    ['2026-03', 'March 2026'],
    ['2026-04', 'April 2026'],
    ['2026-05', 'May 2026'],
    ['2026-06', 'June 2026'],
    ['2026-07', 'July 2026'],
    ['2026-08', 'August 2026'],
    ['2026-09', 'September 2026'],
    ['2026-10', 'October 2026'],
    ['2026-11', 'November 2026'],
    ['2026-12', 'December 2026'],
    ['0001-01', 'January 1'],
]);

it('rejects a value that is not a real date or month', function (string $value): void {
    // Expect neither a formatted nor a normalized date
    expect(ApDate::format($value))->toBeNull()
        ->and(ApDate::normalize($value))->toBeNull();
})->with(['2026-13-01', 'soon', '2026-02-30', '2026-02-29', '2026-00', '2026-13', '26-09-03', '2026-9-3', '', '2026-09-03T00:00', '0000-05', '0000-05-01']);

it('normalizes a valid value and trims spaces around it', function (): void {
    // Expect the trimmed date and a month alone back unchanged in shape
    expect(ApDate::normalize(' 2026-09-03 '))->toBe('2026-09-03')
        ->and(ApDate::normalize('2026-12'))->toBe('2026-12');
});

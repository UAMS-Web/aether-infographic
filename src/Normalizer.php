<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic;

use UAMSWeb\Aether\Infographic\Model\Chart;
use UAMSWeb\Aether\Infographic\Model\Infographic;
use UAMSWeb\Aether\Infographic\Model\Row;
use UAMSWeb\Aether\Infographic\Model\Source;
use UAMSWeb\Aether\Infographic\Model\Tile;
use UAMSWeb\Aether\Infographic\Model\Warning;

/**
 * A block's saved data to an Infographic, plus a warning for everything dropped or missing.
 *
 * The data is free text typed by editors, so any field can be missing, of the
 * wrong type or hostile. Items are checked first and the limits applied to
 * what is left, so an invalid tile does not use up one of the places. Each
 * dropped item adds one warning, and an item beyond a limit is not checked
 * further, so no warning asks for a fix to something never shown. Nothing
 * dropped reaches the model. No
 * framework call is made here: the limits arrive as a Limits, read from
 * config only when the caller passes none.
 *
 * Ported from `UAMS-Web/uamswp-infographic` at `f29c8bb`, where it is the Sanitizer.
 */
final class Normalizer
{
    /** The fewest tiles a block should have, when it has any. */
    public const int MIN_TILES = 2;

    /** The fewest rows a chart needs to be shown. */
    public const int MIN_ROWS = 2;

    /**
     * Check a block's saved data.
     *
     * @param  array<array-key, mixed>  $data  The block's fields, by handle.
     * @param  Limits|null  $limits  The limits to apply, or null to read them from config.
     * @return array{infographic: Infographic, warnings: list<Warning>} The checked model and what was dropped or missing.
     */
    public static function fromBlock(array $data, ?Limits $limits = null): array
    {
        $limits ??= Limits::fromConfig();
        $warnings = [];

        $heading = self::text($data['block_heading'] ?? null);
        $tiles = self::tiles($data['tiles'] ?? null, $limits, $warnings);
        $charts = self::charts($data['charts'] ?? null, $limits, $warnings);
        $source = self::source($data, [...$tiles, ...$charts], $warnings);

        if ($heading === '') {
            $warnings[] = new Warning(Warning::HEADING_MISSING);
        }

        if ($tiles === [] && $charts === []) {
            $warnings[] = new Warning(Warning::EMPTY);
        }

        $infographic = new Infographic(
            heading: $heading,
            headingLevel: self::level($data['heading_level'] ?? null, $limits),
            hideHeading: ($data['hide_block_heading'] ?? false) === true,
            intro: InlineHtml::clean(self::raw($data['intro'] ?? null)),
            tiles: $tiles,
            charts: $charts,
            source: $source,
        );

        return ['infographic' => $infographic, 'warnings' => $warnings];
    }

    /**
     * The tiles worth showing, at most the configured number of them.
     *
     * A single tile is kept, with a warning: a page saved with one still shows its number.
     *
     * @param  mixed  $value  The `tiles` field.
     * @param  Limits  $limits  The limits to apply.
     * @param  list<Warning>  $warnings  The warnings so far, added to.
     * @return list<Tile> The tiles kept.
     */
    private static function tiles(mixed $value, Limits $limits, array &$warnings): array
    {
        $tiles = [];

        foreach (self::items($value) as $position => $item) {
            $label = self::text($item['label'] ?? null);
            $number = self::text($item['value'] ?? null);

            if ($label === '') {
                $warnings[] = new Warning(Warning::TILE_NO_LABEL, [$position]);

                continue;
            }

            if ($number === '') {
                $warnings[] = new Warning(Warning::TILE_NO_VALUE, [$position]);

                continue;
            }

            if (count($tiles) >= $limits->tiles) {
                $warnings[] = new Warning(Warning::TOO_MANY_TILES, [$label, $limits->tiles]);

                continue;
            }

            $tiles[] = new Tile($number, $label, InlineHtml::clean(self::raw($item['detail'] ?? null)), self::itemSource($item, $label, $warnings));
        }

        if ($tiles !== [] && count($tiles) < self::MIN_TILES) {
            $warnings[] = new Warning(Warning::ONE_TILE, [self::MIN_TILES]);
        }

        return $tiles;
    }

    /**
     * The charts worth showing, at most the configured number of them.
     *
     * @param  mixed  $value  The `charts` field.
     * @param  Limits  $limits  The limits to apply.
     * @param  list<Warning>  $warnings  The warnings so far, added to.
     * @return list<Chart> The charts kept.
     */
    private static function charts(mixed $value, Limits $limits, array &$warnings): array
    {
        $charts = [];

        foreach (self::items($value) as $position => $item) {
            $title = self::text($item['title'] ?? null);

            if ($title === '') {
                $warnings[] = new Warning(Warning::CHART_NO_TITLE, [$position]);

                continue;
            }

            // A chart beyond the limit is checked only for whether it would have been shown, and its rows' warnings are not kept.
            $full = count($charts) >= $limits->charts;
            $rowWarnings = [];
            $rows = self::rows($item['rows'] ?? null, $title, $limits, $rowWarnings);

            if (! $full) {
                array_push($warnings, ...$rowWarnings);
            }

            if (count($rows) < self::MIN_ROWS) {
                $warnings[] = new Warning(Warning::CHART_TOO_FEW_ROWS, [$title, self::MIN_ROWS]);

                continue;
            }

            if ($full) {
                $warnings[] = new Warning(Warning::TOO_MANY_CHARTS, [$title, $limits->charts]);

                continue;
            }

            $charts[] = new Chart(
                title: $title,
                unit: Unit::tryFrom(self::text($item['unit'] ?? null)) ?? Unit::Number,
                sort: Sort::tryFrom(self::text($item['sort'] ?? null)) ?? Sort::Entered,
                labelHeading: self::text($item['label_heading'] ?? null),
                valueHeading: self::text($item['value_heading'] ?? null),
                rows: $rows,
                source: self::itemSource($item, $title, $warnings),
            );
        }

        return $charts;
    }

    /**
     * A chart's rows worth showing, at most the configured number of them.
     *
     * @param  mixed  $value  The chart's `rows` field.
     * @param  string  $title  The chart's title, for the warnings.
     * @param  Limits  $limits  The limits to apply.
     * @param  list<Warning>  $warnings  The warnings so far, added to.
     * @return list<Row> The rows kept, in the order entered.
     */
    private static function rows(mixed $value, string $title, Limits $limits, array &$warnings): array
    {
        $rows = [];

        foreach (self::items($value) as $position => $item) {
            $label = self::text($item['label'] ?? null);
            $number = self::number($item['value'] ?? null);

            if ($label === '') {
                $warnings[] = new Warning(Warning::ROW_NO_LABEL, [$title, $position]);

                continue;
            }

            if ($number === null) {
                $warnings[] = new Warning(Warning::ROW_BAD_VALUE, [$title, $label]);

                continue;
            }

            if (count($rows) >= $limits->rows) {
                $warnings[] = new Warning(Warning::TOO_MANY_ROWS, [$title, $label, $limits->rows]);

                continue;
            }

            $rows[] = new Row($label, $number, self::text($item['display'] ?? null));
        }

        return $rows;
    }

    /**
     * A tile's or chart's own source and date, or null when it uses the block's.
     *
     * A date that does not parse still counts as the item's own, so the item
     * shows no date and never the block's, which the editor meant to replace.
     *
     * @param  array<array-key, mixed>  $item  The tile's or chart's fields.
     * @param  string  $name  The tile's label or the chart's title, for the warnings.
     * @param  list<Warning>  $warnings  The warnings so far, added to.
     * @return Source|null The item's own source, or null.
     */
    private static function itemSource(array $item, string $name, array &$warnings): ?Source
    {
        $text = self::text($item['source_text'] ?? null);
        $url = self::url($item['source_url'] ?? null);
        $rawDate = self::text($item['as_of'] ?? null);
        $date = ApDate::normalize($rawDate) ?? '';

        if ($text === '' && $url !== '') {
            $warnings[] = new Warning(Warning::ITEM_LINK_ALONE, [$name]);
            $url = '';
        } elseif ($url !== '' && ! self::isWebUrl($url)) {
            $warnings[] = new Warning(Warning::ITEM_URL_INVALID, [$name]);
            $url = '';
        }

        if ($rawDate !== '' && $date === '') {
            $warnings[] = new Warning(Warning::ITEM_DATE_INVALID, [$name]);
        } elseif ($rawDate === '' && $text !== '') {
            $warnings[] = new Warning(Warning::ITEM_DATE_MISSING, [$name]);
        }

        return $text === '' && $rawDate === '' ? null : new Source($text, $url, $date);
    }

    /**
     * The block's source line. A link with no name, a link that is not http or https, and a date that does not parse, are dropped.
     *
     * Each part is asked for only while something uses it: an item with its own
     * source uses neither, an item with only its own date uses the name, and a
     * block with nothing to show yet uses both.
     *
     * @param  array<array-key, mixed>  $data  The block's fields.
     * @param  list<Tile|Chart>  $items  Everything the block shows.
     * @param  list<Warning>  $warnings  The warnings so far, added to.
     * @return Source The block's source.
     */
    private static function source(array $data, array $items, array &$warnings): Source
    {
        $text = self::text($data['source_text'] ?? null);
        $url = self::url($data['source_url'] ?? null);
        $rawDate = self::text($data['as_of'] ?? null);
        $date = ApDate::normalize($rawDate) ?? '';
        $dateUsed = $items === [];
        $nameUsed = $items === [];

        foreach ($items as $item) {
            $dateUsed = $dateUsed || ! $item->source instanceof Source;
            $nameUsed = $nameUsed || ! $item->source instanceof Source || $item->source->text === '';
        }

        if ($text === '' && $url !== '') {
            $warnings[] = new Warning(Warning::LINK_ALONE);
            $url = '';
        } elseif ($url !== '' && ! self::isWebUrl($url)) {
            $warnings[] = new Warning(Warning::URL_INVALID);
            $url = '';
        }

        if ($text === '' && $nameUsed) {
            $warnings[] = new Warning(Warning::SOURCE_MISSING);
        }

        if ($rawDate !== '' && $date === '') {
            $warnings[] = new Warning(Warning::DATE_INVALID);
        } elseif ($rawDate === '' && $dateUsed) {
            $warnings[] = new Warning(Warning::DATE_MISSING);
        }

        return new Source($text, $url, $date);
    }

    /**
     * A heading level within the configured range, else the lowest level in it.
     *
     * Reads a number, digits, or the `h2` to `h6` keys the shared heading level field saves.
     *
     * @param  mixed  $value  The `heading_level` field.
     * @param  Limits  $limits  The range allowed.
     * @return int The heading level.
     */
    private static function level(mixed $value, Limits $limits): int
    {
        $level = match (true) {
            is_int($value) => $value,
            is_string($value) && preg_match('/^[hH]?(\d)$/D', $value, $match) === 1 => (int) $match[1],
            default => null,
        };

        // A level above the range falls back to the lowest; one below it is raised to the lowest, which is the same fallback.
        return $level === null || $level > $limits->maxHeadingLevel ? $limits->minHeadingLevel : max($level, $limits->minHeadingLevel);
    }

    /**
     * The array items of a list field, keyed by their 1-based position among all its entries.
     *
     * @param  mixed  $value  The field.
     * @return array<int, array<array-key, mixed>> The items that are arrays.
     */
    private static function items(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $items = [];
        $position = 0;

        foreach ($value as $item) {
            $position++;

            if (is_array($item)) {
                $items[$position] = $item;
            }
        }

        return $items;
    }

    /**
     * A plain-text field: a string or number, with tags removed and whitespace collapsed, else ''.
     *
     * @param  mixed  $value  The field.
     * @return string The text.
     */
    private static function text(mixed $value): string
    {
        // preg_replace() returns null for text that is not valid UTF-8, which is then dropped.
        return trim(preg_replace('/\s+/u', ' ', strip_tags(self::raw($value))) ?? '');
    }

    /**
     * A link field: a string with surrounding whitespace trimmed, else ''.
     *
     * Tags are not stripped, so a link with markup in it fails the web-address check rather than being changed silently.
     *
     * @param  mixed  $value  The field.
     * @return string The link as typed.
     */
    private static function url(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    /**
     * A string or number as a string, else ''.
     *
     * @param  mixed  $value  The field.
     * @return string The value as a string.
     */
    private static function raw(mixed $value): string
    {
        return is_string($value) || is_int($value) || is_float($value) ? (string) $value : '';
    }

    /**
     * A finite number of 0 or more, from a number or numeric text ("1,652" counts), else null.
     *
     * @param  mixed  $value  The field.
     * @return float|null The number, or null.
     */
    private static function number(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            // An int is widened to float where it is returned.
            $number = $value;
        } elseif (is_string($value) && is_numeric($clean = str_replace(',', '', $value))) {
            $number = (float) $clean;
        } else {
            return null;
        }

        return is_finite($number) && $number >= 0 ? $number : null;
    }

    /**
     * Whether a link is an absolute http or https URL with a host.
     *
     * @param  string  $url  The link.
     * @return bool Whether it may be shown.
     */
    private static function isWebUrl(string $url): bool
    {
        return preg_match('#^https?://#i', $url) === 1
            && is_string(parse_url($url, PHP_URL_HOST))
            && preg_match('/[\x00-\x20"<>]/', $url) !== 1;
    }
}

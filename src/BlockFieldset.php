<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic;

/**
 * The Infographic block's fieldset, `resources/fieldsets/uamsweb_block_infographic.yaml`, and the limits written into it.
 *
 * The file holds the default limits. At boot the provider passes its contents
 * through withLimits() with the configured limits, so the Control Panel caps
 * tiles, charts and rows, and offers heading levels, as the host configures
 * them. Applied to the default limits, withLimits() returns the file
 * unchanged, which a test asserts, so the file and this class cannot drift.
 */
final class BlockFieldset
{
    /** The block's handle in the page builder. */
    public const string HANDLE = 'uamsweb_block_infographic';

    /** The namespaced fieldset that defines the block's fields. */
    public const string FIELDSET = 'aether-infographic::uamsweb_block_infographic';

    /**
     * How the block is listed in the page builder picker.
     *
     * @return array{display: string, instructions: string, icon: string, group: string} The picker options `BlockRegistry::registerBlock()` takes.
     */
    public static function options(): array
    {
        return [
            'display' => 'Infographic',
            'instructions' => 'Stat tiles and bar charts, each number with its source and date',
            'icon' => 'chart-monitoring-indicator',
            'group' => 'interactive',
        ];
    }

    /**
     * The fieldset's contents with the limits written into the tiles, charts, rows and heading level fields.
     *
     * The fields are found at the top level or in sections, since a fieldset
     * the Control Panel saves with sections, such as a host's override of this
     * one, holds them there. A field the contents do not hold is left out of
     * the change, so an override that removes one still loads.
     *
     * @param  array<array-key, mixed>  $contents  The parsed fieldset.
     * @param  Limits  $limits  The limits to write.
     * @return array<array-key, mixed> The contents with the limits written in.
     */
    public static function withLimits(array $contents, Limits $limits): array
    {
        // Write the limits into the top-level fields
        if (is_array($contents['fields'] ?? null)) {
            $contents['fields'] = self::fieldsWithLimits($contents['fields'], $limits);
        }

        // Write them into each section's fields
        if (is_array($contents['sections'] ?? null)) {
            foreach ($contents['sections'] as $index => $section) {
                if (is_array($section) && is_array($section['fields'] ?? null)) {
                    $section['fields'] = self::fieldsWithLimits($section['fields'], $limits);
                    $contents['sections'][$index] = $section;
                }
            }
        }

        return $contents;
    }

    /**
     * A list of fields with the limits written into the tiles, charts, rows and heading level fields.
     *
     * @param  array<array-key, mixed>  $fields  The fields.
     * @param  Limits  $limits  The limits to write.
     * @return array<array-key, mixed> The fields with the limits written in.
     */
    private static function fieldsWithLimits(array $fields, Limits $limits): array
    {
        foreach ($fields as $index => $field) {
            if (! is_array($field)) {
                continue;
            }

            $fields[$index] = match ($field['handle'] ?? null) {
                'heading_level' => self::headingLevel($field, $limits),
                'tiles' => self::grid($field, $limits->tiles, sprintf('Each tile is one big number. Add up to %s, and at least %d when there are any; more are not shown.', self::count($limits->tiles, 'tile'), Normalizer::MIN_TILES)),
                'charts' => self::charts($field, $limits),
                default => $field,
            };
        }

        return $fields;
    }

    /**
     * The heading level field, offering the configured levels with the lowest as the default.
     *
     * @param  array<array-key, mixed>  $field  The field as the fieldset holds it.
     * @param  Limits  $limits  The levels to offer.
     * @return array<array-key, mixed> The field with its options and default.
     */
    private static function headingLevel(array $field, Limits $limits): array
    {
        $config = is_array($field['config'] ?? null) ? $field['config'] : [];
        $config['options'] = array_map(
            static fn (int $level): array => ['key' => 'h'.$level, 'value' => 'Heading '.$level],
            range($limits->minHeadingLevel, $limits->maxHeadingLevel),
        );
        $config['default'] = 'h'.$limits->minHeadingLevel;
        $field['config'] = $config;

        return $field;
    }

    /**
     * The charts field, with its own cap and its rows' cap.
     *
     * @param  array<array-key, mixed>  $field  The field as the fieldset holds it.
     * @param  Limits  $limits  The limits to write.
     * @return array<array-key, mixed> The field with both caps.
     */
    private static function charts(array $field, Limits $limits): array
    {
        $field = self::grid($field, $limits->charts, sprintf('Up to %s. Each chart is a table of %d to %d rows, with a bar drawn beside each value.', self::count($limits->charts, 'chart'), Normalizer::MIN_ROWS, $limits->rows));
        $definition = is_array($field['field'] ?? null) ? $field['field'] : [];
        $rows = is_array($definition['fields'] ?? null) ? $definition['fields'] : [];

        foreach ($rows as $index => $row) {
            if (is_array($row) && ($row['handle'] ?? null) === 'rows') {
                $rows[$index] = self::grid($row, $limits->rows, sprintf('Rows with no label, or with a value that is not a number of 0 or more, are not shown. A chart needs at least %d rows, and shows at most %d.', Normalizer::MIN_ROWS, $limits->rows));
            }
        }

        $definition['fields'] = $rows;
        $field['field'] = $definition;

        return $field;
    }

    /**
     * A count with its noun, singular for one: "1 chart", "3 charts".
     *
     * @param  int  $count  The count.
     * @param  string  $noun  The singular noun.
     * @return string The count and noun.
     */
    private static function count(int $count, string $noun): string
    {
        return $count.' '.$noun.($count === 1 ? '' : 's');
    }

    /**
     * A grid field with its most rows and its instructions.
     *
     * @param  array<array-key, mixed>  $field  The field as the fieldset holds it.
     * @param  int  $max  The most rows the Control Panel accepts.
     * @param  string  $instructions  The instructions naming the limit.
     * @return array<array-key, mixed> The field with the cap.
     */
    private static function grid(array $field, int $max, string $instructions): array
    {
        $definition = is_array($field['field'] ?? null) ? $field['field'] : [];
        $definition['max_rows'] = $max;
        $definition['instructions'] = $instructions;
        $field['field'] = $definition;

        return $field;
    }
}

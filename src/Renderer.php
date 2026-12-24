<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic;

use UAMSWeb\Aether\Infographic\Model\Chart;
use UAMSWeb\Aether\Infographic\Model\Infographic;
use UAMSWeb\Aether\Infographic\Model\Row;
use UAMSWeb\Aether\Infographic\Model\Source;
use UAMSWeb\Aether\Infographic\Model\Tile;

/**
 * An Infographic to the plain array the view prints.
 *
 * Every value the view prints is worked out here: the formatted numbers, the
 * bar widths, the row order and the AP-style dates. The view only escapes and
 * prints. Words the view supplies itself, such as a table's default column
 * headings, stay out of this array, so no translation is needed here.
 *
 * Ported from `UAMS-Web/uamswp-infographic` at `f29c8bb`.
 *
 * @phpstan-type SourceLine array{text: string, url: string, date: string, has_exceptions: bool}
 * @phpstan-type ChartView array{title: string, unit: string, label_heading: string, value_heading: string, rows: list<array{label: string, text: string, width: string}>, source: SourceLine|null}
 * @phpstan-type TileView array{value: string, label: string, detail: string, source: SourceLine|null}
 */
final class Renderer
{
    /**
     * Everything the view prints.
     *
     * @param  Infographic  $infographic  The checked block.
     * @return array{heading: string, heading_level: int, hide_heading: bool, intro: string, tiles: list<TileView>, tile_columns: int, charts: list<ChartView>, source: SourceLine|null} The view's values.
     */
    public static function view(Infographic $infographic): array
    {
        $source = $infographic->source;
        $items = $infographic->itemSources();
        $own = array_filter($items, static fn (?Source $item): bool => $item instanceof Source);

        return [
            'heading' => $infographic->heading,
            'heading_level' => $infographic->headingLevel,
            'hide_heading' => $infographic->hideHeading,
            'intro' => $infographic->intro,
            'tiles' => array_map(
                static fn (Tile $tile): array => [
                    'value' => $tile->value,
                    'label' => $tile->label,
                    'detail' => $tile->detail,
                    'source' => self::sourceLine($tile->source?->over($source)),
                ],
                $infographic->tiles,
            ),
            'tile_columns' => self::tileColumns(count($infographic->tiles)),
            'charts' => array_map(static fn (Chart $chart): array => self::chart($chart, $source), $infographic->charts),
            // The block's line covers the items with no source of their own, and a block with no items yet.
            'source' => $own === [] || count($own) < count($items) ? self::sourceLine($source, $own !== []) : null,
        ];
    }

    /**
     * How many tiles the first row holds in a wide block: up to four stay on one row, more split over two, the longer row first.
     *
     * @param  int  $count  The number of tiles.
     * @return int The tiles in the first row.
     */
    private static function tileColumns(int $count): int
    {
        return $count > 4 ? intdiv($count + 1, 2) : $count;
    }

    /**
     * A source line's parts, or null when there is nothing to print.
     *
     * @param  Source|null  $source  The source to print, or null for none.
     * @param  bool  $hasExceptions  Whether some items name their own source or date, so the line says "Unless noted".
     * @return SourceLine|null The line's parts, or null.
     */
    private static function sourceLine(?Source $source, bool $hasExceptions = false): ?array
    {
        if (! $source instanceof Source) {
            return null;
        }

        $date = ApDate::format($source->asOf) ?? '';

        return $source->text === '' && $date === '' ? null : ['text' => $source->text, 'url' => $source->url, 'date' => $date, 'has_exceptions' => $hasExceptions];
    }

    /**
     * One chart's view: its caption, column headings, rows in display order with their text and bar width, and its own source.
     *
     * @param  Chart  $chart  The chart.
     * @param  Source  $shared  The block's source, which an item source with no name reads over.
     * @return ChartView The chart's values.
     */
    private static function chart(Chart $chart, Source $shared): array
    {
        $rows = $chart->rows;

        if ($chart->sort === Sort::Descending) {
            // usort is stable, so rows with equal values keep the editor's order.
            usort($rows, static fn (Row $a, Row $b): int => $b->value <=> $a->value);
        }

        $widths = BarScale::widths(array_map(static fn (Row $row): float => $row->value, $rows), $chart->unit->value);
        $out = [];

        foreach ($rows as $index => $row) {
            $out[] = [
                'label' => $row->label,
                'text' => $row->display !== '' ? $row->display : NumberFormat::format($row->value, $chart->unit->value),
                // A float becomes a string the same way in every locale since PHP 8.0, and BarScale has rounded it to two places.
                'width' => $widths[$index].'%',
            ];
        }

        return [
            'title' => $chart->title,
            'unit' => $chart->unit->value,
            'label_heading' => $chart->labelHeading,
            'value_heading' => $chart->valueHeading,
            'rows' => $out,
            'source' => self::sourceLine($chart->source?->over($shared)),
        ];
    }
}

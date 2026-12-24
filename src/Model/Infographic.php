<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic\Model;

/**
 * A block's content after the Normalizer has checked it: everything the Renderer needs, nothing it must re-check.
 */
final readonly class Infographic
{
    /**
     * @param  string  $heading  The block heading, or "".
     * @param  int  $headingLevel  Within the configured range, 2 to 5 by default.
     * @param  bool  $hideHeading  Whether the heading is visually hidden (it still labels the section).
     * @param  string  $intro  Inline HTML already cleaned by InlineHtml, or "".
     * @param  list<Tile>  $tiles  Up to the configured number of tiles.
     * @param  list<Chart>  $charts  Up to the configured number of charts.
     * @param  Source  $source  The source and date of every tile and chart with none of its own.
     */
    public function __construct(
        public string $heading,
        public int $headingLevel,
        public bool $hideHeading,
        public string $intro,
        public array $tiles,
        public array $charts,
        public Source $source,
    ) {}

    /**
     * Each tile's and chart's own source, null where it uses the block's.
     *
     * @return list<Source|null> Tiles first, then charts, in order.
     */
    public function itemSources(): array
    {
        return array_map(static fn (Tile|Chart $item): ?Source => $item->source, [...$this->tiles, ...$this->charts]);
    }

    /**
     * Whether the block's date is shown: by a tile or chart without its own source or date, or by a block that shows nothing yet.
     *
     * @return bool True when the block's date is shown.
     */
    public function usesBlockDate(): bool
    {
        $sources = $this->itemSources();

        return $sources === [] || array_any($sources, static fn (?Source $source): bool => ! $source instanceof Source);
    }
}

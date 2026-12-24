<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic\Model;

/**
 * One statistic tile: a value shown as typed, its label, an optional detail line and an optional source of its own.
 */
final readonly class Tile
{
    /**
     * @param  string  $value  The value as the editor typed it ("1,652", "#1", "1 in 5").
     * @param  string  $label  What the value counts; never empty.
     * @param  string  $detail  Inline HTML (links, strong, em) already cleaned by InlineHtml, or "".
     * @param  Source|null  $source  The tile's own source or date as typed, or null when it uses the block's.
     */
    public function __construct(
        public string $value,
        public string $label,
        public string $detail,
        public ?Source $source,
    ) {}
}

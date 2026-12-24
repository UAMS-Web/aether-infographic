<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic\Model;

use UAMSWeb\Aether\Infographic\Sort;
use UAMSWeb\Aether\Infographic\Unit;

/**
 * One horizontal bar chart, rendered as a table.
 */
final readonly class Chart
{
    /**
     * @param  string  $title  The chart's caption; never empty.
     * @param  Unit  $unit  How the values are written and the bars scaled.
     * @param  Sort  $sort  The order the rows are shown in.
     * @param  string  $labelHeading  The visually hidden header of the label column, or "" for the Renderer's default.
     * @param  string  $valueHeading  The visually hidden header of the value column, or "" for the Renderer's default.
     * @param  list<Row>  $rows  At least 2 rows, at most the configured limit, in the order the editor entered them.
     * @param  Source|null  $source  The chart's own source or date as typed, or null when it uses the block's.
     */
    public function __construct(
        public string $title,
        public Unit $unit,
        public Sort $sort,
        public string $labelHeading,
        public string $valueHeading,
        public array $rows,
        public ?Source $source,
    ) {}
}

<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic\Model;

/**
 * One bar in a chart.
 */
final readonly class Row
{
    /**
     * @param  string  $label  The row's label; never empty.
     * @param  float  $value  The number the bar is drawn from; 0 or more.
     * @param  string  $display  Text shown in place of the formatted value, or "" to format the value.
     */
    public function __construct(
        public string $label,
        public float $value,
        public string $display,
    ) {}
}

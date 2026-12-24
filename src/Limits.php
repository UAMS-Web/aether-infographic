<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic;

/**
 * How much one Infographic block shows: the counts beyond which items are dropped, and the heading levels it may use.
 *
 * The only class in the model that reads the framework: fromConfig() reads
 * `aether-infographic.limits`, and everything else takes a Limits.
 */
final readonly class Limits
{
    /**
     * @param  int  $tiles  The most tiles a block shows.
     * @param  int  $charts  The most charts a block shows.
     * @param  int  $rows  The most rows a chart shows.
     * @param  int  $minHeadingLevel  The lowest heading level allowed, and the fallback.
     * @param  int  $maxHeadingLevel  The highest heading level allowed.
     */
    public function __construct(
        public int $tiles = 8,
        public int $charts = 3,
        public int $rows = 12,
        public int $minHeadingLevel = 2,
        public int $maxHeadingLevel = 5,
    ) {}

    /**
     * The limits the host configures, each falling back to its default when missing or outside the range the config file states.
     *
     * @return self The configured limits.
     */
    public static function fromConfig(): self
    {
        $config = config('aether-infographic.limits');
        $config = is_array($config) ? $config : [];

        $levels = is_array($config['heading_levels'] ?? null) ? $config['heading_levels'] : [];
        $defaults = new self;

        $min = self::whole($levels['min'] ?? null, 2, 6, $defaults->minHeadingLevel);
        $max = self::whole($levels['max'] ?? null, 2, 6, $defaults->maxHeadingLevel);

        // An empty range is not usable, so the default range stands.
        if ($min > $max) {
            [$min, $max] = [$defaults->minHeadingLevel, $defaults->maxHeadingLevel];
        }

        return new self(
            tiles: self::whole($config['tiles'] ?? null, 1, PHP_INT_MAX, $defaults->tiles),
            charts: self::whole($config['charts'] ?? null, 1, PHP_INT_MAX, $defaults->charts),
            rows: self::whole($config['rows'] ?? null, 2, PHP_INT_MAX, $defaults->rows),
            minHeadingLevel: $min,
            maxHeadingLevel: $max,
        );
    }

    /**
     * A configured whole number, or the default when it is not one or falls outside a range.
     *
     * @param  mixed  $value  The configured value.
     * @param  int  $min  The lowest value allowed.
     * @param  int  $max  The highest value allowed.
     * @param  int  $default  The value to use instead.
     * @return int The number.
     */
    private static function whole(mixed $value, int $min, int $max, int $default): int
    {
        return is_int($value) && $value >= $min && $value <= $max ? $value : $default;
    }
}

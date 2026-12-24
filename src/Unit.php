<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic;

/**
 * The unit a chart's values are in, which decides how a value is written and
 * how its bar is scaled.
 */
enum Unit: string
{
    /** A plain count or measure, written with a thousands comma. */
    case Number = 'number';

    /** A percentage, written with `%` and scaled to 100. */
    case Percent = 'percent';

    /** An amount of money, written with a leading `$`. */
    case Dollars = 'dollars';
}

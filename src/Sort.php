<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic;

/**
 * The order a chart shows its rows in.
 */
enum Sort: string
{
    /** Rows keep the order the editor entered them in. */
    case Entered = 'entered';

    /** Rows are shown largest first; rows with equal values keep the editor's order. */
    case Descending = 'descending';
}

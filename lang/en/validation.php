<?php

declare(strict_types=1);

/**
 * The messages that refuse to save an Infographic block until every number has a source and an as-of date.
 *
 * `:block` is the block's heading in quotes, or `untitled` for a block with none. `:item`,
 * in the `item_` messages only, is the tile's label or the chart's title.
 */
return [
    'untitled' => 'an Infographic block with no heading',
    'source_missing' => 'Add a source for the numbers in :block, or give each tile and chart its own.',
    'date_missing' => 'Add an As Of date for the numbers in :block, or give each tile and chart its own.',
    'date_invalid' => 'The As Of date of :block is not a date. Use YYYY-MM-DD, or YYYY-MM for a whole month.',
    'item_date_missing' => '":item" in :block has its own source, so it needs its own As Of date too: the block\'s date is never shown with another source.',
    'item_date_invalid' => 'The As Of date of ":item" in :block is not a date. Use YYYY-MM-DD, or YYYY-MM for a whole month.',
    'one_tile' => ':Block has one tile. Add a second tile or remove it.',
];

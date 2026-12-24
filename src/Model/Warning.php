<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic\Model;

/**
 * Something the Normalizer dropped or found missing, for tests and the Control Panel and never for visitors.
 *
 * The Normalizer makes no framework calls, so it records a code and its
 * values; whatever shows the warning turns them into a sentence.
 */
final readonly class Warning
{
    public const string TOO_MANY_TILES = 'too_many_tiles';

    public const string ONE_TILE = 'one_tile';

    public const string TOO_MANY_CHARTS = 'too_many_charts';

    public const string TOO_MANY_ROWS = 'too_many_rows';

    public const string TILE_NO_LABEL = 'tile_no_label';

    public const string TILE_NO_VALUE = 'tile_no_value';

    public const string CHART_NO_TITLE = 'chart_no_title';

    public const string ROW_NO_LABEL = 'row_no_label';

    public const string ROW_BAD_VALUE = 'row_bad_value';

    public const string CHART_TOO_FEW_ROWS = 'chart_too_few_rows';

    public const string LINK_ALONE = 'link_alone';

    public const string URL_INVALID = 'url_invalid';

    public const string DATE_INVALID = 'date_invalid';

    public const string SOURCE_MISSING = 'source_missing';

    public const string DATE_MISSING = 'date_missing';

    public const string ITEM_LINK_ALONE = 'item_link_alone';

    public const string ITEM_URL_INVALID = 'item_url_invalid';

    public const string ITEM_DATE_MISSING = 'item_date_missing';

    public const string ITEM_DATE_INVALID = 'item_date_invalid';

    public const string HEADING_MISSING = 'heading_missing';

    public const string EMPTY = 'empty';

    /**
     * @param  string  $code  One of this class's constants.
     * @param  list<int|string>  $args  The values the message names: positions, labels, titles and limits.
     */
    public function __construct(
        public string $code,
        public array $args = [],
    ) {}
}

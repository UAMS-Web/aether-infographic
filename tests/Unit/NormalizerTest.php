<?php

/**
 * UAMSWeb\Aether\Infographic\Normalizer: the checks a block's saved data passes before it reaches the model.
 *
 * Ported from the Sanitizer tests of `UAMS-Web/uamswp-infographic` at `f29c8bb`.
 *
 * @see src/Normalizer.php
 */

declare(strict_types=1);

use UAMSWeb\Aether\Infographic\Limits;
use UAMSWeb\Aether\Infographic\Model\Chart;
use UAMSWeb\Aether\Infographic\Model\Infographic;
use UAMSWeb\Aether\Infographic\Model\Row;
use UAMSWeb\Aether\Infographic\Model\Source;
use UAMSWeb\Aether\Infographic\Model\Tile;
use UAMSWeb\Aether\Infographic\Model\Warning;
use UAMSWeb\Aether\Infographic\Normalizer;
use UAMSWeb\Aether\Infographic\Sort;
use UAMSWeb\Aether\Infographic\Unit;

/**
 * A block's saved data checked against the default limits.
 *
 * @param  array<array-key, mixed>  $data  The block's fields.
 * @return array{infographic: Infographic, warnings: list<Warning>} The result.
 */
function normalize(array $data): array
{
    return Normalizer::fromBlock($data, new Limits);
}

/**
 * The warning codes in a result, in order.
 *
 * @param  array{infographic: Infographic, warnings: list<Warning>}  $result
 * @return list<string>
 */
function warningCodes(array $result): array
{
    return array_map(static fn (Warning $warning): string => $warning->code, $result['warnings']);
}

it('keeps 8 tiles, 3 charts and 12 rows, with one warning per item dropped', function (): void {
    $result = normalize(loadFixture('limits'));
    $infographic = $result['infographic'];

    expect($infographic->tiles)->toHaveCount(8)
        ->and($infographic->tiles[7]->label)->toBe('Tile 8')
        ->and($infographic->charts)->toHaveCount(3)
        ->and(array_map(static fn (Chart $chart): string => $chart->title, $infographic->charts))->toBe(['Long chart', 'Chart two', 'Chart three'])
        ->and($infographic->charts[0]->rows)->toHaveCount(12)
        ->and($infographic->charts[0]->rows[11]->label)->toBe('Long chart row 12')
        ->and(warningCodes($result))->toBe([
            Warning::TOO_MANY_TILES, Warning::TOO_MANY_TILES,
            Warning::TOO_MANY_ROWS, Warning::TOO_MANY_ROWS,
            Warning::TOO_MANY_CHARTS,
        ])
        ->and($result['warnings'][0]->args)->toBe(['Tile 9', 8])
        ->and($result['warnings'][3]->args)->toBe(['Long chart', 'Long chart row 14', 12])
        ->and($result['warnings'][4]->args)->toBe(['Chart four', 3]);
});

it('drops each invalid item with a warning, and none of the dropped values survive', function (): void {
    $result = normalize(loadFixture('invalid'));
    $infographic = $result['infographic'];

    expect($infographic->tiles)->toHaveCount(1)
        ->and($infographic->tiles[0]->label)->toBe('valid tile')
        ->and($infographic->charts)->toHaveCount(1)
        ->and(array_map(static fn (Row $row): string => $row->label, $infographic->charts[0]->rows))->toBe(['Good one', 'Good two'])
        ->and($infographic->charts[0]->rows[1]->value)->toBe(1200.0)
        ->and($infographic->charts[0]->unit)->toBe(Unit::Number)
        ->and($infographic->charts[0]->sort)->toBe(Sort::Entered)
        ->and($infographic->headingLevel)->toBe(2)
        ->and($infographic->source->url)->toBe('')
        ->and($infographic->source->asOf)->toBe('')
        ->and(warningCodes($result))->toBe([
            Warning::TILE_NO_LABEL, Warning::ONE_TILE,
            Warning::ROW_BAD_VALUE, Warning::ROW_BAD_VALUE, Warning::ROW_NO_LABEL,
            Warning::CHART_NO_TITLE,
            Warning::URL_INVALID, Warning::DATE_INVALID,
        ]);

    expect(array_map(static fn (Warning $warning): array => $warning->args, $result['warnings']))->toBe([
        [1], [2],
        ['Mixed rows', 'Negative'], ['Mixed rows', 'Text'], ['Mixed rows', 3],
        [2],
        [], [],
    ]);

    expect(serialize($infographic))->not->toContain('PLANTED')
        ->and(serialize($infographic))->not->toContain('-5');
});

it('drops a chart left with fewer than two rows', function (): void {
    $result = normalize([
        'block_heading' => 'H',
        'charts' => [['title' => 'One row', 'rows' => [['label' => 'a', 'value' => 1], ['label' => '', 'value' => 2]]]],
        'source_text' => 'S',
        'as_of' => '2026-12',
    ]);

    expect($result['infographic']->charts)->toBe([])
        ->and(warningCodes($result))->toBe([Warning::ROW_NO_LABEL, Warning::CHART_TOO_FEW_ROWS, Warning::EMPTY])
        ->and($result['warnings'][0]->args)->toBe(['One row', 2])
        ->and($result['warnings'][1]->args)->toBe(['One row', 2]);
});

it('keeps checking the charts after one it drops', function (array $dropped): void {
    $valid = ['title' => 'Kept', 'rows' => [['label' => 'a', 'value' => 1], ['label' => 'b', 'value' => 2]]];
    $charts = normalize(['charts' => [$dropped, $valid]])['infographic']->charts;

    expect(array_map(static fn (Chart $chart): string => $chart->title, $charts))->toBe(['Kept']);
})->with([
    'no title' => [['title' => '', 'rows' => [['label' => 'a', 'value' => 1], ['label' => 'b', 'value' => 2]]]],
    'too few rows' => [['title' => 'Short', 'rows' => [['label' => 'a', 'value' => 1]]]],
]);

it('checks items before applying the limit, so an invalid tile does not take a place', function (): void {
    $tiles = array_map(static fn (int $i): array => ['value' => (string) $i, 'label' => 'T'.$i], range(1, 8));
    array_unshift($tiles, ['value' => '0', 'label' => '']);

    $result = normalize(['tiles' => $tiles]);

    expect($result['infographic']->tiles)->toHaveCount(8)
        ->and(warningCodes($result))->not->toContain(Warning::TOO_MANY_TILES);
});

it('drops a tile with no value and keeps checking the tiles after it', function (): void {
    $result = normalize(['tiles' => [['value' => ' ', 'label' => 'programs'], ['value' => 1652, 'label' => 'students']]]);

    expect(array_map(static fn (Tile $tile): string => $tile->value.' '.$tile->label, $result['infographic']->tiles))->toBe(['1652 students'])
        ->and(warningCodes($result))->toContain(Warning::TILE_NO_VALUE)
        ->and($result['warnings'][0]->args)->toBe([1]);
});

it('warns about a single tile and still keeps it', function (int $count, bool $warned): void {
    $tiles = $count === 0 ? [] : array_map(static fn (int $i): array => ['value' => (string) $i, 'label' => 'T'.$i], range(1, $count));
    $result = normalize(['tiles' => $tiles]);
    $found = array_values(array_filter($result['warnings'], static fn (Warning $warning): bool => $warning->code === Warning::ONE_TILE));

    expect($result['infographic']->tiles)->toHaveCount($count)
        ->and(array_map(static fn (Warning $warning): array => $warning->args, $found))->toBe($warned ? [[2]] : []);
})->with([[0, false], [1, true], [2, false], [8, false]]);

it('counts only the tiles it can show toward the two a block needs', function (): void {
    $result = normalize(['tiles' => [['value' => '1', 'label' => 'a'], ['value' => '2', 'label' => '']]]);

    expect(warningCodes($result))->toContain(Warning::ONE_TILE);
});

it('warns that a block is empty only when it has neither tiles nor charts', function (): void {
    expect(warningCodes(normalize(['tiles' => [['value' => '1', 'label' => 'x']]])))->not->toContain(Warning::EMPTY)
        ->and(warningCodes(normalize(['charts' => [['title' => 'T', 'rows' => [['label' => 'a', 'value' => 1], ['label' => 'b', 'value' => 2]]]]])))->not->toContain(Warning::EMPTY);
});

it('drops plain text that is not valid UTF-8', function (): void {
    expect(normalize(['block_heading' => "Bad \xff text"])['infographic']->heading)->toBe('');
});

it('warns about a missing heading, source, date and content', function (): void {
    expect(warningCodes(normalize([])))->toBe([
        Warning::SOURCE_MISSING, Warning::DATE_MISSING, Warning::HEADING_MISSING, Warning::EMPTY,
    ]);
});

it('accepts a heading level from 2 to 5 and falls back to 2', function (mixed $level, int $expected): void {
    expect(normalize(['heading_level' => $level])['infographic']->headingLevel)->toBe($expected);
})->with([[2, 2], [3, 3], [4, 4], [5, 5], ['3', 3], ['4', 4], ['h3', 3], ['H5', 5], [1, 2], [6, 2], ['h6', 2], ['h1', 2], ['3a', 2], ['h33', 2], [' 3', 2], ['', 2], [null, 2], [3.0, 2]]);

it('strips tags from plain-text fields and keeps inline tags in the intro and details', function (): void {
    $infographic = normalize([
        'block_heading' => '<b>Bold</b>   heading',
        'intro' => 'An <em>intro</em><script>x</script>',
        'tiles' => [['value' => '<i>62</i>', 'label' => 'programs', 'detail' => '<strong>six</strong> colleges']],
    ])['infographic'];

    expect($infographic->heading)->toBe('Bold heading')
        ->and($infographic->intro)->toBe('An <em>intro</em>')
        ->and($infographic->tiles[0]->value)->toBe('62')
        ->and($infographic->tiles[0]->detail)->toBe('<strong>six</strong> colleges');
});

it('keeps an http or https source link and drops any other', function (string $url, string $expected): void {
    expect(normalize(['source_text' => 'S', 'source_url' => $url])['infographic']->source->url)->toBe($expected);
})->with([
    ['https://www.uams.edu/registrar/', 'https://www.uams.edu/registrar/'],
    ['http://www.uams.edu/', 'http://www.uams.edu/'],
    ['javascript:alert(1)', ''],
    ['ftp://files.example/', ''],
    ['/registrar/', ''],
    ['https://', ''],
    ['https://x.example/"><script>', ''],
    ['HTTPS://www.uams.edu/', 'HTTPS://www.uams.edu/'],
    ['http:example', ''],
    ['http://', ''],
    ['see https://www.uams.edu/', ''],
]);

it("keeps a tile's or chart's own source, and null when it has none", function (): void {
    $infographic = normalize(loadFixture('item-sources'))['infographic'];
    $research = new Source('UAMS Office of Research', 'https://research.uams.edu/', '2026-06');

    expect($infographic->tiles[0]->source)->toBeNull()
        ->and($infographic->tiles[2]->source)->toEqual(new Source('', '', '2026-09-03'))
        ->and($infographic->charts[0]->source)->toBeNull()
        ->and($infographic->charts[1]->source)->toEqual($research)
        ->and($infographic->itemSources())->toHaveCount(6)
        ->and($infographic->itemSources()[5])->toEqual($research);
});

it("checks an item's own source and names the item in each warning", function (array $fields, ?array $expected, array $codes): void {
    $tiles = [['value' => '1', 'label' => 'Named'] + $fields, ['value' => '2', 'label' => 'b']];
    $result = normalize(['block_heading' => 'H', 'source_text' => 'S', 'as_of' => '2026-12', 'tiles' => $tiles]);

    $source = $result['infographic']->tiles[0]->source;

    expect($source instanceof Source ? [$source->text, $source->url, $source->asOf] : null)->toBe($expected)
        ->and(warningCodes($result))->toBe($codes);

    foreach ($result['warnings'] as $warning) {
        expect($warning->args)->toBe(['Named']);
    }
})->with([
    // Plain values, not Source objects or Warning constants: a data set is built when the file loads, before a class can be mutated.
    'nothing' => [['source_text' => ' ', 'source_url' => '', 'as_of' => ''], null, []],
    'wrong types' => [['source_text' => ['x'], 'source_url' => null, 'as_of' => true], null, []],
    'all three' => [['source_text' => ' <b>X</b> ', 'source_url' => 'https://x.example/', 'as_of' => '2026-06-01'], ['X', 'https://x.example/', '2026-06-01'], []],
    'a date only' => [['as_of' => '2026-06'], ['', '', '2026-06'], []],
    'a source with no date' => [['source_text' => 'X'], ['X', '', ''], ['item_date_missing']],
    'a source with a bad date' => [['source_text' => 'X', 'as_of' => 'soon'], ['X', '', ''], ['item_date_invalid']],
    'a bad date only' => [['as_of' => 'soon'], ['', '', ''], ['item_date_invalid']],
    'a link with no source' => [['source_url' => 'https://x.example/'], null, ['item_link_alone']],
    'a link with no source and a date' => [['source_url' => 'https://x.example/', 'as_of' => '2026-06'], ['', '', '2026-06'], ['item_link_alone']],
    'a bad link' => [['source_text' => 'X', 'source_url' => 'javascript:alert(1)', 'as_of' => '2026-06'], ['X', '', '2026-06'], ['item_url_invalid']],
]);

it("asks for the block's own source and date only while an item uses them", function (array $first, array $second, array $expected): void {
    $tiles = [['value' => '1', 'label' => 'T1'] + $first, ['value' => '2', 'label' => 'T2'] + $second];

    expect(warningCodes(normalize(['block_heading' => 'H', 'tiles' => $tiles])))->toBe($expected);
})->with([
    'every item has both' => [['source_text' => 'X', 'as_of' => '2026-06'], ['source_text' => 'Y', 'as_of' => '2026-07'], []],
    'every item has a date, one has no source' => [['as_of' => '2026-07'], ['source_text' => 'X', 'as_of' => '2026-06'], ['source_missing']],
    'one item has neither, first' => [[], ['source_text' => 'X', 'as_of' => '2026-06'], ['source_missing', 'date_missing']],
    'one item has neither, last' => [['source_text' => 'X', 'as_of' => '2026-06'], [], ['source_missing', 'date_missing']],
]);

it("counts a chart among the items that use the block's source", function (): void {
    $chart = ['title' => 'T', 'rows' => [['label' => 'a', 'value' => 1], ['label' => 'b', 'value' => 2]]];

    expect(warningCodes(normalize(['block_heading' => 'H', 'charts' => [$chart]])))->toBe(['source_missing', 'date_missing'])
        ->and(warningCodes(normalize(['block_heading' => 'H', 'charts' => [['source_text' => 'X', 'as_of' => '2026-06'] + $chart]])))->toBe([]);
});

it('reports a block date that is not real even when no item uses it', function (): void {
    expect(warningCodes(normalize(['as_of' => 'soon'] + loadFixture('own-sources'))))->toBe(['date_invalid']);
});

it('says whether the block date is shown', function (string $fixture, bool $shown): void {
    expect(normalize(loadFixture($fixture))['infographic']->usesBlockDate())->toBe($shown);
})->with([
    'every item with its own source' => ['own-sources', false],
    'some items with their own source' => ['item-sources', true],
    'no item with its own source' => ['basic', true],
    'nothing to show yet' => ['empty', true],
]);

it('ignores attributes of the wrong type', function (): void {
    $result = normalize([
        'block_heading' => ['array'],
        'tiles' => 'not a list',
        'charts' => [null, 'x', 5],
        'hide_block_heading' => 'yes',
    ]);

    expect($result['infographic']->heading)->toBe('')
        ->and($result['infographic']->tiles)->toBe([])
        ->and($result['infographic']->charts)->toBe([])
        ->and($result['infographic']->hideHeading)->toBeFalse();
});

it('reads numeric text and rejects negative, infinite and non-numeric values', function (mixed $value, ?float $expected): void {
    $rows = [['label' => 'a', 'value' => $value], ['label' => 'b', 'value' => 1]];
    $charts = normalize(['charts' => [['title' => 'T', 'rows' => $rows]]])['infographic']->charts;

    if ($expected === null) {
        expect($charts)->toBe([]);
    } else {
        expect($charts[0]->rows[0]->value)->toBe($expected);
    }
})->with([
    [7, 7.0], [7.5, 7.5], ['1,652', 1652.0], [' 12 ', 12.0], ['0', 0.0],
    [-1, null], ['-1', null], ['twelve', null], [INF, null], [true, null], [null, null], ['', null],
]);

it('hides the heading only when asked to with a true value', function (mixed $value, bool $expected): void {
    expect(normalize(['hide_block_heading' => $value])['infographic']->hideHeading)->toBe($expected);
})->with([[true, true], [false, false], [1, false], ['true', false], [null, false]]);

it("reads a chart's unit, order, column headings and each row's display text", function (): void {
    $chart = normalize(['charts' => [[
        'title' => 'T', 'unit' => 'percent', 'sort' => 'descending', 'label_heading' => ' <b>College</b> ', 'value_heading' => 'Share',
        'rows' => [['label' => 'a', 'value' => 1, 'display' => ' <i>one</i> '], ['label' => 'b', 'value' => 2]],
    ]]])['infographic']->charts[0];

    expect($chart->unit)->toBe(Unit::Percent)
        ->and($chart->sort)->toBe(Sort::Descending)
        ->and($chart->labelHeading)->toBe('College')
        ->and($chart->valueHeading)->toBe('Share')
        ->and(array_map(static fn (Row $row): string => $row->display, $chart->rows))->toBe(['one', '']);
});

it('applies the limits it is given rather than the defaults', function (): void {
    $tiles = array_map(static fn (int $i): array => ['value' => (string) $i, 'label' => 'T'.$i], range(1, 3));
    $rows = array_map(static fn (int $i): array => ['label' => 'R'.$i, 'value' => $i], range(1, 3));
    $charts = array_map(static fn (int $i): array => ['title' => 'C'.$i, 'rows' => $rows], range(1, 2));
    $result = Normalizer::fromBlock(['tiles' => $tiles, 'charts' => $charts, 'heading_level' => 6], new Limits(tiles: 2, charts: 1, rows: 2, minHeadingLevel: 3, maxHeadingLevel: 6));

    expect($result['infographic']->tiles)->toHaveCount(2)
        ->and($result['infographic']->charts)->toHaveCount(1)
        ->and($result['infographic']->charts[0]->rows)->toHaveCount(2)
        ->and($result['infographic']->headingLevel)->toBe(6)
        ->and(Normalizer::fromBlock(['heading_level' => 2], new Limits(minHeadingLevel: 3, maxHeadingLevel: 6))['infographic']->headingLevel)->toBe(3)
        ->and(array_map(static fn (Warning $warning): array => [$warning->code, ...$warning->args], $result['warnings']))->toBe([
            ['too_many_tiles', 'T3', 2], ['too_many_rows', 'C1', 'R3', 2], ['too_many_charts', 'C2', 1],
            ['source_missing'], ['date_missing'], ['heading_missing'],
        ]);
});

it('checks no further an item beyond a limit, so its only warning is the limit', function (): void {
    $tiles = array_map(static fn (int $i): array => ['value' => (string) $i, 'label' => 'T'.$i], range(1, 8));
    $tiles[] = ['value' => '9', 'label' => 'T9', 'source_text' => 'X', 'source_url' => 'javascript:x', 'as_of' => 'soon'];
    $rows = [['label' => 'a', 'value' => 1], ['label' => 'b', 'value' => 2], ['label' => '', 'value' => 3]];
    $charts = array_map(static fn (int $i): array => ['title' => 'C'.$i, 'rows' => $rows, 'as_of' => 'soon'], range(1, 4));
    $charts[] = ['title' => '', 'rows' => $rows];
    $result = normalize(['block_heading' => 'H', 'source_text' => 'S', 'as_of' => '2026-12', 'tiles' => $tiles, 'charts' => $charts]);

    expect(array_map(static fn (Warning $warning): array => [$warning->code, ...$warning->args], $result['warnings']))->toBe([
        ['too_many_tiles', 'T9', 8],
        ['row_no_label', 'C1', 3], ['item_date_invalid', 'C1'],
        ['row_no_label', 'C2', 3], ['item_date_invalid', 'C2'],
        ['row_no_label', 'C3', 3], ['item_date_invalid', 'C3'],
        ['too_many_charts', 'C4', 3],
        ['chart_no_title', 5],
    ]);
});

it('drops a chart beyond the limit that has too few rows as too short, not as one too many', function (): void {
    $two = [['label' => 'a', 'value' => 1], ['label' => 'b', 'value' => 2]];
    $charts = [['title' => 'C1', 'rows' => $two], ['title' => 'C2', 'rows' => [['label' => 'a', 'value' => 1]]]];
    $result = Normalizer::fromBlock(['charts' => $charts], new Limits(charts: 1));

    expect(warningCodes($result))->toContain('chart_too_few_rows')
        ->and(warningCodes($result))->not->toContain('too_many_charts');
});

it("drops the block's link when the block names no source, as it does an item's", function (): void {
    $result = normalize(['block_heading' => 'H', 'source_url' => 'https://www.uams.edu/', 'as_of' => '2026-12', 'tiles' => [['value' => '1', 'label' => 'a', 'as_of' => '2026-06']]]);

    expect($result['infographic']->source)->toEqual(new Source('', '', '2026-12'))
        ->and(warningCodes($result))->toContain('link_alone');
});

it('refuses a link with markup in it rather than stripping the markup out', function (string $field): void {
    $data = ['source_text' => 'S', 'source_url' => 'https://x.example/a<b>c</b>', 'tiles' => [['value' => '1', 'label' => 'a', 'source_text' => 'T', 'source_url' => 'https://x.example/a<b>c</b>']]];
    $result = normalize($data);

    expect([$result['infographic']->source->url, $result['infographic']->tiles[0]->source?->url])->toBe(['', ''])
        ->and(warningCodes($result))->toContain($field);
})->with(['url_invalid', 'item_url_invalid']);

it('reads a heading level with a line break after it as no level', function (): void {
    expect(normalize(['heading_level' => "3\n"])['infographic']->headingLevel)->toBe(2);
});

it('reads a source link with spaces around it', function (): void {
    $result = normalize(['source_text' => 'S', 'source_url' => ' https://www.uams.edu/ ', 'tiles' => [['value' => '1', 'label' => 'a', 'source_text' => 'T', 'source_url' => " https://x.example/\n"]]]);

    expect([$result['infographic']->source->url, $result['infographic']->tiles[0]->source?->url])->toBe(['https://www.uams.edu/', 'https://x.example/']);
});

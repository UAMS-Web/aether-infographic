<?php

/**
 * UAMSWeb\Aether\Infographic\Renderer: the plain array the view prints.
 *
 * Ported from the Renderer tests of `UAMS-Web/uamswp-infographic` at
 * `f29c8bb`, which read the rendered HTML; these read the array the view is
 * given instead.
 *
 * @see src/Renderer.php
 */

declare(strict_types=1);

use UAMSWeb\Aether\Infographic\Limits;
use UAMSWeb\Aether\Infographic\Normalizer;
use UAMSWeb\Aether\Infographic\Renderer;

/**
 * The view array for a block's saved data, checked against the default limits.
 *
 * @param  array<array-key, mixed>  $data  The block's fields.
 * @return array{heading: string, heading_level: int, hide_heading: bool, intro: string, tiles: list<array{value: string, label: string, detail: string, source: array{text: string, url: string, date: string, has_exceptions: bool}|null}>, tile_columns: int, charts: list<array{title: string, unit: string, label_heading: string, value_heading: string, rows: list<array{label: string, text: string, width: string}>, source: array{text: string, url: string, date: string, has_exceptions: bool}|null}>, source: array{text: string, url: string, date: string, has_exceptions: bool}|null} The view's values.
 */
function blockView(array $data): array
{
    return Renderer::view(Normalizer::fromBlock($data, new Limits)['infographic']);
}

/**
 * One field of each row of a block's first chart.
 *
 * @param  array<array-key, mixed>  $data  The block's fields.
 * @param  string  $field  `label`, `text` or `width`.
 * @return list<string> The field's values, in display order.
 */
function rowField(array $data, string $field): array
{
    return array_column(Renderer::view(Normalizer::fromBlock($data, new Limits)['infographic'])['charts'][0]['rows'], $field);
}

it('gives the view the heading, intro, tiles, chart and source line of basic.json', function (): void {
    $view = blockView(loadFixture('basic'));

    expect($view['heading'])->toBe('Graduate education at a glance')
        ->and($view['heading_level'])->toBe(2)
        ->and($view['hide_heading'])->toBeFalse()
        ->and($view['intro'])->toBe('Our programs by the numbers, for the <strong>2026-27</strong> academic year.')
        ->and($view['tiles'][1])->toBe(['value' => '1,652', 'label' => 'students enrolled', 'detail' => '', 'source' => null])
        ->and($view['tile_columns'])->toBe(4)
        ->and($view['charts'][0]['title'])->toBe('Programs by college')
        ->and($view['charts'][0]['unit'])->toBe('number')
        ->and($view['charts'][0]['label_heading'])->toBe('College')
        ->and($view['charts'][0]['value_heading'])->toBe('Programs')
        ->and($view['charts'][0]['source'])->toBeNull()
        ->and($view['charts'][0]['rows'])->toBe([
            ['label' => 'College of Public Health', 'text' => '19', 'width' => '100%'],
            ['label' => 'College of Health Professions', 'text' => '17', 'width' => '89.47%'],
            ['label' => 'Graduate School', 'text' => '15', 'width' => '78.95%'],
        ])
        ->and($view['source'])->toBe(['text' => 'UAMS Office of the Registrar', 'url' => 'https://www.uams.edu/registrar/', 'date' => 'Dec. 11, 2026', 'has_exceptions' => false]);
});

it('leaves the column headings empty when the chart names none, for the view to supply', function (): void {
    $view = blockView(['charts' => [['title' => 'T', 'rows' => [['label' => 'a', 'value' => 1], ['label' => 'b', 'value' => 2]]]]]);

    expect([$view['charts'][0]['label_heading'], $view['charts'][0]['value_heading']])->toBe(['', '']);
});

it('splits more than four tiles over two rows, the longer row first', function (int $count, int $columns): void {
    $tiles = $count === 0 ? [] : array_map(static fn (int $i): array => ['value' => (string) $i, 'label' => 'T'.$i], range(1, $count));

    expect(blockView(['tiles' => $tiles])['tile_columns'])->toBe($columns);
})->with([[0, 0], [1, 1], [2, 2], [3, 3], [4, 4], [5, 3], [6, 3], [7, 4], [8, 4]]);

it('shows rows largest first in a descending chart and in the entered order otherwise', function (): void {
    $dollars = loadFixture('dollars');
    $charts = $dollars['charts'];
    $chart = is_array($charts) && is_array($charts[0] ?? null) ? $charts[0] : [];

    expect(rowField($dollars, 'label'))->toBe(['Federal', 'Private foundations', 'State'])
        ->and(rowField(['charts' => [['sort' => 'entered'] + $chart]], 'label'))->toBe(['State', 'Federal', 'Private foundations']);
});

it('keeps equal values in the entered order when sorting', function (): void {
    $data = ['charts' => [['title' => 'T', 'sort' => 'descending', 'rows' => [
        ['label' => 'a', 'value' => 1], ['label' => 'b', 'value' => 2], ['label' => 'c', 'value' => 2],
    ]]]];

    expect(rowField($data, 'label'))->toBe(['b', 'c', 'a']);
});

it("shows a row's display text in place of its formatted value, and scales by the value", function (): void {
    expect(rowField(loadFixture('dollars'), 'text'))->toBe(['$2.7 million', '$1,250,000', '$450,000'])
        ->and(rowField(loadFixture('dollars'), 'width'))->toBe(['100%', '46.3%', '16.67%']);
});

it('draws percent bars against 100', function (): void {
    expect(rowField(loadFixture('percent'), 'width'))->toBe(['56.2%', '40%', '3.8%'])
        ->and(rowField(loadFixture('percent'), 'text'))->toBe(['56.2%', '40%', '3.8%']);
});

it('gives empty.json its heading and source line only', function (): void {
    $view = blockView(loadFixture('empty'));

    expect($view['tiles'])->toBe([])
        ->and($view['charts'])->toBe([])
        ->and($view['source'])->toBe(['text' => 'UAMS Office of Institutional Research', 'url' => '', 'date' => 'Sept. 3, 2026', 'has_exceptions' => false]);
});

it('spells out a month-precision date', function (): void {
    expect(blockView(loadFixture('month-date'))['source']['date'] ?? null)->toBe('December 2026');
});

it('writes the source line from whichever parts are present', function (array $data, ?array $expected): void {
    expect(blockView($data + ['tiles' => [['value' => '1', 'label' => 'x']]])['source'])->toBe($expected);
})->with([
    'name only' => [['source_text' => 'UAMS'], ['text' => 'UAMS', 'url' => '', 'date' => '', 'has_exceptions' => false]],
    'date only' => [['as_of' => '2026-12-11'], ['text' => '', 'url' => '', 'date' => 'Dec. 11, 2026', 'has_exceptions' => false]],
    'a bad date only' => [['as_of' => 'soon'], null],
    'neither' => [[], null],
]);

it("gives an item's own source line under it, and the block's line for the rest", function (): void {
    $view = blockView(loadFixture('item-sources'));

    expect(array_column($view['tiles'], 'source'))->toBe([
        null,
        ['text' => 'UAMS Office of Research and Innovation, Division of Sponsored Programs Administration', 'url' => 'https://research.uams.edu/', 'date' => 'June 2026', 'has_exceptions' => false],
        ['text' => 'UAMS Office of the Registrar', 'url' => 'https://www.uams.edu/registrar/', 'date' => 'Sept. 3, 2026', 'has_exceptions' => false],
        ['text' => 'Arkansas State Board of Nursing', 'url' => '', 'date' => 'Dec. 31, 2025', 'has_exceptions' => false],
    ])
        ->and(array_column($view['charts'], 'source'))->toBe([
            null,
            ['text' => 'UAMS Office of Research', 'url' => 'https://research.uams.edu/', 'date' => 'June 2026', 'has_exceptions' => false],
        ])
        ->and($view['source'])->toBe(['text' => 'UAMS Office of the Registrar', 'url' => 'https://www.uams.edu/registrar/', 'date' => 'Dec. 11, 2026', 'has_exceptions' => true]);
});

it('gives no line for the block when every item has its own', function (array $block): void {
    $view = blockView($block + loadFixture('own-sources'));

    expect(array_filter([...array_column($view['tiles'], 'source'), ...array_column($view['charts'], 'source')]))->toHaveCount(3)
        ->and($view['source'])->toBeNull();
})->with([
    'block fields empty' => [[]],
    'block fields filled in' => [['source_text' => 'UAMS', 'as_of' => '2026-12-11']],
]);

it("writes one item's line and the block's from whichever parts are present", function (array $item, array $block, ?array $own, ?array $shared): void {
    $view = blockView($block + ['tiles' => [['value' => '1', 'label' => 'a'] + $item, ['value' => '2', 'label' => 'b']]]);

    expect($view['tiles'][0]['source'])->toBe($own)
        ->and($view['source'])->toBe($shared);
})->with([
    "its own source never takes the block's date" => [['source_text' => 'X'], ['source_text' => 'UAMS', 'as_of' => '2026-12'], ['text' => 'X', 'url' => '', 'date' => '', 'has_exceptions' => false], ['text' => 'UAMS', 'url' => '', 'date' => 'December 2026', 'has_exceptions' => true]],
    "a bad date never becomes the block's date" => [['as_of' => 'soon'], ['source_text' => 'UAMS', 'as_of' => '2026-12'], ['text' => 'UAMS', 'url' => '', 'date' => '', 'has_exceptions' => false], ['text' => 'UAMS', 'url' => '', 'date' => 'December 2026', 'has_exceptions' => true]],
    'the block has a name only' => [['as_of' => '2026-06'], ['source_text' => 'UAMS'], ['text' => 'UAMS', 'url' => '', 'date' => 'June 2026', 'has_exceptions' => false], ['text' => 'UAMS', 'url' => '', 'date' => '', 'has_exceptions' => true]],
    'the block has a date only' => [['as_of' => '2026-06'], ['as_of' => '2026-12'], ['text' => '', 'url' => '', 'date' => 'June 2026', 'has_exceptions' => false], ['text' => '', 'url' => '', 'date' => 'December 2026', 'has_exceptions' => true]],
    'the block has neither' => [['as_of' => '2026-06'], [], ['text' => '', 'url' => '', 'date' => 'June 2026', 'has_exceptions' => false], null],
    'nothing to give for the item' => [['as_of' => 'soon'], ['as_of' => '2026-12'], null, ['text' => '', 'url' => '', 'date' => 'December 2026', 'has_exceptions' => true]],
]);

it('passes a hidden heading and its level through', function (): void {
    $view = blockView(['block_heading' => 'Hidden', 'hide_block_heading' => true, 'heading_level' => 'h3']);

    expect([$view['heading'], $view['hide_heading'], $view['heading_level']])->toBe(['Hidden', true, 3]);
});

it('gives the view no markup from hostile.json other than the allowed inline tags', function (): void {
    $view = blockView(loadFixture('hostile'));
    $markup = [];

    array_walk_recursive($view, static function (mixed $value) use (&$markup): void {
        if (is_string($value) && preg_match_all('/<\/?([a-zA-Z][a-zA-Z0-9-]*)[^>]*>/', $value, $tags) > 0) {
            $markup = [...$markup, ...$tags[0]];
        }
    });

    expect(array_values(array_unique($markup)))->toBe(['<em>', '</em>'])
        ->and(json_encode($view))->not->toContain('javascript:')
        ->and(json_encode($view))->not->toContain('onerror')
        ->and(json_encode($view))->not->toContain('onmouseover');
});

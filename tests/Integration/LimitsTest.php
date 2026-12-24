<?php

declare(strict_types=1);

use UAMSWeb\Aether\Infographic\Limits;
use UAMSWeb\Aether\Infographic\Normalizer;

/**
 * The limits read from `aether-infographic.limits`, and the Normalizer's use of them when given none.
 *
 * @command  vendor/bin/pest tests/Integration/LimitsTest.php
 */
it('reads the shipped config as the default limits', function (): void {
    // Expect the config the add-on merges to give the class defaults
    expect(Limits::fromConfig())->toEqual(new Limits(tiles: 8, charts: 3, rows: 12, minHeadingLevel: 2, maxHeadingLevel: 5));
});

it('reads each limit the host sets', function (): void {
    // Set every limit to a value other than its default
    config()->set('aether-infographic.limits', ['tiles' => 4, 'charts' => 1, 'rows' => 6, 'heading_levels' => ['min' => 3, 'max' => 6]]);

    expect(Limits::fromConfig())->toEqual(new Limits(tiles: 4, charts: 1, rows: 6, minHeadingLevel: 3, maxHeadingLevel: 6));
});

it('falls back to the default for a limit that is missing or outside its range', function (mixed $limits, Limits $expected): void {
    // Set the limits to a shape the config file does not allow
    config()->set('aether-infographic.limits', $limits);

    expect(Limits::fromConfig())->toEqual($expected);
})->with([
    'not an array' => ['eight', new Limits],
    'empty' => [[], new Limits],
    'counts of 0' => [['tiles' => 0, 'charts' => 0, 'rows' => 1], new Limits],
    'counts as text' => [['tiles' => '4', 'charts' => 1.0, 'rows' => '6'], new Limits],
    'lowest counts allowed' => [['tiles' => 1, 'charts' => 1, 'rows' => 2], new Limits(tiles: 1, charts: 1, rows: 2)],
    'heading levels not an array' => [['heading_levels' => 3], new Limits],
    'heading level 1' => [['heading_levels' => ['min' => 1, 'max' => 5]], new Limits],
    'heading level 7' => [['heading_levels' => ['min' => 2, 'max' => 7]], new Limits],
    'an empty range' => [['heading_levels' => ['min' => 5, 'max' => 3]], new Limits],
    'one level' => [['heading_levels' => ['min' => 4, 'max' => 4]], new Limits(minHeadingLevel: 4, maxHeadingLevel: 4)],
    'the widest range' => [['heading_levels' => ['min' => 2, 'max' => 6]], new Limits(maxHeadingLevel: 6)],
    'the lowest levels allowed' => [['heading_levels' => ['min' => 2, 'max' => 2]], new Limits(minHeadingLevel: 2, maxHeadingLevel: 2)],
    'a narrower range' => [['heading_levels' => ['min' => 3, 'max' => 4]], new Limits(minHeadingLevel: 3, maxHeadingLevel: 4)],
    'a level as text' => [['heading_levels' => ['min' => '3', 'max' => 5]], new Limits],
    'one level only' => [['heading_levels' => ['min' => 3]], new Limits],
]);

it('applies the configured limits when the Normalizer is given none', function (): void {
    // Allow two tiles, then save three
    config()->set('aether-infographic.limits.tiles', 2);
    $tiles = [['value' => '1', 'label' => 'a'], ['value' => '2', 'label' => 'b'], ['value' => '3', 'label' => 'c']];

    expect(Normalizer::fromBlock(['tiles' => $tiles])['infographic']->tiles)->toHaveCount(2);
});

<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use Statamic\Facades\Fieldset;
use Statamic\Fields\Fields;
use UAMSWeb\Aether\Infographic\BlockFieldset;

/**
 * The rule that refuses an Infographic block until every number has a source and an as-of date.
 *
 * @command  vendor/bin/pest tests/Integration/SourcesAndDatesTest.php
 */

/**
 * A block as the Control Panel submits it, from a fixture, with its link toggle off.
 *
 * The Control Panel submits a Bard field as ProseMirror JSON, not the saved
 * HTML the fixtures hold, so the intro and the tile details go in empty.
 *
 * @param  string  $fixture  The fixture's name.
 * @param  array<string, mixed>  $changes  Values to set over the fixture's.
 * @return array<string, mixed> The block's values.
 */
function submittedBlock(string $fixture, array $changes = []): array
{
    $block = $changes + loadFixture($fixture) + ['hide_block_heading' => false, 'heading_level' => 'h2', 'more_query' => false, 'background_color' => 'bg-auto', 'content_width' => 'wide'];
    $block['intro'] = null;
    $block['tiles'] = is_array($block['tiles'] ?? null) ? $block['tiles'] : [];
    foreach ($block['tiles'] as $index => $tile) {
        if (is_array($tile)) {
            $tile['detail'] = null;
            $block['tiles'][$index] = $tile;
        }
    }

    return $block;
}

/**
 * The messages a page's page builder field gets for its blocks, by field path.
 *
 * @param  list<array<string, mixed>>  $blocks  The blocks' values, in order.
 * @return array<string, list<string>> The messages, keyed like `page_builder.0.source_text`.
 */
function pageBuilderErrors(array $blocks): array
{
    // Give each block the set id, type and state the page builder saves with it
    $sets = [];
    foreach ($blocks as $index => $block) {
        $sets[] = ['id' => 'set'.$index, 'type' => BlockFieldset::HANDLE, 'enabled' => true] + $block;
    }

    $fields = new Fields([['handle' => 'page_builder', 'field' => ['type' => 'aether_page_builder']]]);
    $fields = $fields->addValues(['page_builder' => $sets]);
    if (! $fields instanceof Fields) {
        throw new RuntimeException('The page builder field did not take the blocks.');
    }

    try {
        $fields->validate();
    } catch (ValidationException $validationException) {
        $errors = [];
        foreach ($validationException->errors() as $path => $messages) {
            $errors[(string) $path] = is_array($messages) ? array_values(array_map(static fn (mixed $message): string => is_string($message) ? $message : '', $messages)) : [];
        }

        return $errors;
    }

    return [];
}

/**
 * The messages on one block's Source field.
 *
 * @param  array<string, mixed>  $block  The block's values.
 * @return list<string> The messages, in the order they were added.
 */
function sourceErrors(array $block): array
{
    return pageBuilderErrors([$block])['page_builder.0.source_text'] ?? [];
}

/**
 * A tile with its own source fields, as the Control Panel submits it with the toggle on.
 *
 * @param  string  $label  The tile's label.
 * @param  string  $source  Its own source name, or "".
 * @param  string  $date  Its own as-of date, or "".
 * @return array<string, mixed> The tile.
 */
function ownSourceTile(string $label, string $source, string $date): array
{
    return ['value' => '12', 'label' => $label, 'detail' => null, 'different_source' => true, 'source_text' => $source, 'source_url' => '', 'as_of' => $date];
}

it('refuses a block with tiles and no source or date, naming the block', function (): void {
    expect(sourceErrors(submittedBlock('basic', ['source_text' => '', 'source_url' => '', 'as_of' => ''])))->toBe([
        'Add a source for the numbers in "Graduate education at a glance", or give each tile and chart its own.',
        'Add an As Of date for the numbers in "Graduate education at a glance", or give each tile and chart its own.',
    ]);
});

it("saves a block whose tiles and charts each have their own source and date, with the block's fields empty", function (): void {
    $block = submittedBlock('own-sources');

    expect($block['source_text'] ?? null)->toBe('')
        ->and($block['as_of'] ?? null)->toBe('')
        ->and(pageBuilderErrors([$block]))->toBe([]);
});

it('refuses a tile with its own source and no date of its own, naming the tile', function (): void {
    $block = submittedBlock('basic', ['tiles' => [ownSourceTile('programs', 'UAMS Graduate School', ''), ownSourceTile('students', '', '2026-06')]]);

    expect(sourceErrors($block))->toBe([
        '"programs" in "Graduate education at a glance" has its own source, so it needs its own As Of date too: the block\'s date is never shown with another source.',
    ]);
});

it('saves tiles with only their own date when the block has a source', function (): void {
    $block = submittedBlock('basic', ['as_of' => '', 'charts' => [], 'tiles' => [ownSourceTile('programs', '', '2026-06'), ownSourceTile('students', '', '2026-09-03')]]);

    expect(pageBuilderErrors([$block]))->toBe([]);
});

it('asks for the block source for tiles with only their own date', function (): void {
    $block = submittedBlock('basic', ['source_text' => '', 'source_url' => '', 'as_of' => '', 'charts' => [], 'tiles' => [ownSourceTile('programs', '', '2026-06'), ownSourceTile('students', '', '2026-09-03')]]);

    expect(sourceErrors($block))->toBe(['Add a source for the numbers in "Graduate education at a glance", or give each tile and chart its own.']);
});

it('refuses a block with exactly one tile', function (): void {
    $tiles = loadFixture('basic')['tiles'] ?? null;
    if (! is_array($tiles)) {
        throw new RuntimeException('The basic fixture has no tiles.');
    }

    expect(sourceErrors(submittedBlock('basic', ['tiles' => array_slice($tiles, 0, 1)])))->toBe(['"Graduate education at a glance" has one tile. Add a second tile or remove it.']);
});

it('accepts zero tiles and two tiles', function (int $count): void {
    $tiles = loadFixture('basic')['tiles'] ?? null;
    if (! is_array($tiles)) {
        throw new RuntimeException('The basic fixture has no tiles.');
    }

    expect(pageBuilderErrors([submittedBlock('basic', ['tiles' => array_slice($tiles, 0, $count)])]))->toBe([]);
})->with(['zero tiles' => [0], 'two tiles' => [2]]);

it('asks a block that shows nothing yet for its source and date', function (): void {
    expect(pageBuilderErrors([submittedBlock('empty')]))->toBe([])
        ->and(sourceErrors(submittedBlock('empty', ['source_text' => '', 'as_of' => ''])))->toHaveCount(2);
});

it('does not check a tile beyond the configured limit, which is never shown', function (): void {
    config()->set('aether-infographic.limits.tiles', 2);
    $block = submittedBlock('basic', ['charts' => [], 'tiles' => [ownSourceTile('programs', '', ''), ownSourceTile('students', '', ''), ownSourceTile('faculty', 'UAMS Human Resources', '')]]);

    expect(pageBuilderErrors([$block]))->toBe([]);

    config()->set('aether-infographic.limits.tiles', 3);

    expect(sourceErrors($block))->toHaveCount(1);
});

it("refuses an As Of date that is not a date, the block's or a tile's", function (): void {
    $block = submittedBlock('basic', ['as_of' => 'last fall', 'tiles' => [ownSourceTile('programs', 'UAMS Graduate School', 'spring'), ownSourceTile('students', '', '2026-06')]]);

    expect(sourceErrors($block))->toBe([
        'The As Of date of "programs" in "Graduate education at a glance" is not a date. Use YYYY-MM-DD, or YYYY-MM for a whole month.',
        'The As Of date of "Graduate education at a glance" is not a date. Use YYYY-MM-DD, or YYYY-MM for a whole month.',
    ]);
});

it('describes a block with no heading in place of naming it', function (mixed $heading): void {
    $tiles = loadFixture('basic')['tiles'] ?? null;
    if (! is_array($tiles)) {
        throw new RuntimeException('The basic fixture has no tiles.');
    }

    expect(sourceErrors(submittedBlock('basic', ['block_heading' => $heading, 'source_text' => '', 'tiles' => array_slice($tiles, 0, 1)])))->toBe([
        'An Infographic block with no heading has one tile. Add a second tile or remove it.',
        'Add a source for the numbers in an Infographic block with no heading, or give each tile and chart its own.',
    ]);
})->with(['empty' => [''], 'spaces' => ['   '], 'tags only' => ['<b></b>'], 'none' => [null]]);

it('names the block by its heading as it renders, without tags or extra spaces', function (): void {
    expect(sourceErrors(submittedBlock('basic', ['block_heading' => '  By the <b>numbers</b>   today ', 'source_text' => ''])))->toBe(['Add a source for the numbers in "By the numbers today", or give each tile and chart its own.']);
});

it('saves a block date that is not a date when nothing uses it', function (): void {
    expect(pageBuilderErrors([submittedBlock('own-sources', ['as_of' => 'last fall'])]))->toBe([]);
});

it('saves a block whose only warnings do not refuse a save', function (): void {
    // A tile with a source link and no source name: the link is dropped with a warning, and the tile uses the block's source
    $block = submittedBlock('basic', ['charts' => [], 'tiles' => [
        ['different_source' => true, 'source_text' => '', 'source_url' => 'https://www.uams.edu/', 'as_of' => ''] + ownSourceTile('programs', '', ''),
        ownSourceTile('students', '', ''),
    ]]);

    expect(pageBuilderErrors([$block]))->toBe([]);
});

it('judges each block on its own fields', function (): void {
    $errors = pageBuilderErrors([submittedBlock('basic'), submittedBlock('basic', ['source_text' => '']), submittedBlock('own-sources')]);

    expect(array_keys($errors))->toBe(['page_builder.1.source_text']);
});

it('refuses the block when its fieldset is validated alone', function (): void {
    $fields = Fieldset::findOrFail(BlockFieldset::FIELDSET)->fields()->addValues(submittedBlock('basic', ['source_text' => '']));
    if (! $fields instanceof Fields) {
        throw new RuntimeException('The block fields did not take the values.');
    }

    $errors = [];
    try {
        $fields->validate();
    } catch (ValidationException $validationException) {
        $errors = $validationException->errors();
    }

    expect($errors)->toBe(['source_text' => ['Add a source for the numbers in "Graduate education at a glance", or give each tile and chart its own.']]);
});

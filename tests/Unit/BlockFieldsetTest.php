<?php

declare(strict_types=1);

use Symfony\Component\Yaml\Yaml;
use UAMSWeb\Aether\Infographic\BlockFieldset;
use UAMSWeb\Aether\Infographic\Limits;

/**
 * UAMSWeb\Aether\Infographic\BlockFieldset: the configured limits written into the block's fieldset.
 *
 * @command  vendor/bin/pest tests/Unit/BlockFieldsetTest.php
 */

/**
 * The block's fieldset as the file holds it.
 *
 * @return array<array-key, mixed> The parsed YAML.
 */
function blockFieldset(): array
{
    $parsed = Yaml::parseFile(__DIR__.'/../../resources/fieldsets/uamsweb_block_infographic.yaml');
    if (! is_array($parsed)) {
        throw new RuntimeException('The block fieldset is not a YAML map.');
    }

    return $parsed;
}

/**
 * The block fieldset's top-level fields.
 *
 * @return array<array-key, mixed> The `fields` list.
 */
function topFields(): array
{
    $fields = blockFieldset()['fields'] ?? null;
    if (! is_array($fields)) {
        throw new RuntimeException('The block fieldset has no fields list.');
    }

    return $fields;
}

/**
 * Every field handle in a field list, nested grids included, as `parent.child` paths.
 *
 * @param  array<array-key, mixed>  $fields  A `fields` list.
 * @param  string  $prefix  The path of the grid holding them, or "".
 * @return list<string> The paths, in order.
 */
function fieldPaths(array $fields, string $prefix = ''): array
{
    $paths = [];

    foreach ($fields as $field) {
        if (! is_array($field) || ! is_string($field['handle'] ?? null)) {
            throw new RuntimeException("A field under '{$prefix}' has no handle.");
        }
        $path = $prefix.$field['handle'];
        $paths[] = $path;
        $nested = is_array($field['field'] ?? null) && is_array($field['field']['fields'] ?? null) ? $field['field']['fields'] : [];
        $paths = [...$paths, ...fieldPaths($nested, $path.'.')];
    }

    return $paths;
}

/**
 * A field of a fieldset, by its handles from the top level down.
 *
 * @param  array<array-key, mixed>  $contents  The fieldset.
 * @param  string  $path  The handles, joined by dots.
 * @return array<array-key, mixed> The field.
 */
function fieldAt(array $contents, string $path): array
{
    $field = ['field' => $contents];

    foreach (explode('.', $path) as $handle) {
        $list = is_array($field['field'] ?? null) && is_array($field['field']['fields'] ?? null) ? $field['field']['fields'] : [];
        $field = collect($list)->firstWhere('handle', $handle);
        if (! is_array($field)) {
            throw new RuntimeException("The fieldset has no field {$path}.");
        }
    }

    return $field;
}

/**
 * A setting of a field: from its inline definition, or from the config an imported field overrides.
 *
 * @param  array<array-key, mixed>  $contents  The fieldset.
 * @param  string  $path  The field's handles, joined by dots.
 * @param  string  $key  The setting.
 * @return mixed The setting's value, or null.
 */
function setting(array $contents, string $path, string $key): mixed
{
    $field = fieldAt($contents, $path);
    $settings = is_array($field['field'] ?? null) ? $field['field'] : (is_array($field['config'] ?? null) ? $field['config'] : []);

    return $settings[$key] ?? null;
}

it('lists the block as Infographic in the Interactive group', function (): void {
    expect(BlockFieldset::options())->toBe([
        'display' => 'Infographic',
        'instructions' => 'Stat tiles and bar charts, each number with its source and date',
        'icon' => 'chart-monitoring-indicator',
        'group' => 'interactive',
    ])
        ->and(BlockFieldset::HANDLE)->toBe('uamsweb_block_infographic')
        ->and(BlockFieldset::FIELDSET)->toBe('aether-infographic::uamsweb_block_infographic');
});

it('leaves the file unchanged at the default limits, so the file and the class agree', function (): void {
    expect(BlockFieldset::withLimits(blockFieldset(), new Limits))->toBe(blockFieldset());
});

it('writes configured limits into the tiles, charts, rows and heading level', function (): void {
    $contents = BlockFieldset::withLimits(blockFieldset(), new Limits(tiles: 4, charts: 1, rows: 6, minHeadingLevel: 3, maxHeadingLevel: 6));

    expect(setting($contents, 'tiles', 'max_rows'))->toBe(4)
        ->and(setting($contents, 'tiles', 'instructions'))->toBe('Each tile is one big number. Add up to 4 tiles, and at least 2 when there are any; more are not shown.')
        ->and(setting($contents, 'charts', 'max_rows'))->toBe(1)
        ->and(setting($contents, 'charts', 'instructions'))->toBe('Up to 1 chart. Each chart is a table of 2 to 6 rows, with a bar drawn beside each value.')
        ->and(setting($contents, 'charts.rows', 'max_rows'))->toBe(6)
        ->and(setting($contents, 'charts.rows', 'instructions'))->toBe('Rows with no label, or with a value that is not a number of 0 or more, are not shown. A chart needs at least 2 rows, and shows at most 6.')
        ->and(setting($contents, 'heading_level', 'options'))->toBe([
            ['key' => 'h3', 'value' => 'Heading 3'], ['key' => 'h4', 'value' => 'Heading 4'],
            ['key' => 'h5', 'value' => 'Heading 5'], ['key' => 'h6', 'value' => 'Heading 6'],
        ])
        ->and(setting($contents, 'heading_level', 'default'))->toBe('h3');
});

it('names one tile in the singular', function (): void {
    expect(setting(BlockFieldset::withLimits(blockFieldset(), new Limits(tiles: 1)), 'tiles', 'instructions'))
        ->toBe('Each tile is one big number. Add up to 1 tile, and at least 2 when there are any; more are not shown.');
});

it('changes nothing but the limited fields', function (): void {
    $before = blockFieldset();
    $after = BlockFieldset::withLimits($before, new Limits(tiles: 2, charts: 2, rows: 2, minHeadingLevel: 4, maxHeadingLevel: 4));

    expect(fieldPaths(is_array($after['fields']) ? $after['fields'] : []))->toBe(fieldPaths(is_array($before['fields']) ? $before['fields'] : []))
        ->and(fieldAt($after, 'charts.title'))->toBe(fieldAt($before, 'charts.title'))
        ->and(fieldAt($after, 'background_color'))->toBe(fieldAt($before, 'background_color'))
        ->and($after['title'])->toBe($before['title']);
});

it('loads a fieldset that leaves out a limited field or holds no fields', function (): void {
    $partial = ['title' => 'T', 'fields' => ['not a field', ['handle' => 'charts', 'field' => ['type' => 'grid', 'fields' => [['handle' => 'title', 'field' => ['type' => 'text']]]]]]];

    expect(BlockFieldset::withLimits($partial, new Limits))->toBe(['title' => 'T', 'fields' => [
        'not a field',
        ['handle' => 'charts', 'field' => ['type' => 'grid', 'fields' => [['handle' => 'title', 'field' => ['type' => 'text']]], 'max_rows' => 3, 'instructions' => 'Up to 3 charts. Each chart is a table of 2 to 12 rows, with a bar drawn beside each value.']],
    ]])
        ->and(BlockFieldset::withLimits(['title' => 'T'], new Limits))->toBe(['title' => 'T']);
});

it('writes the limits into a fieldset saved with sections, as a host override can be', function (): void {
    // Split the file's fields across two sections, as the Control Panel's fieldset editor saves them
    $fields = topFields();
    $sectioned = ['title' => 'T', 'sections' => [
        ['display' => 'Content', 'fields' => array_slice($fields, 0, 6)],
        'not a section',
        ['display' => 'Empty'],
        ['display' => 'Settings', 'fields' => array_slice($fields, 6)],
    ]];

    $after = BlockFieldset::withLimits($sectioned, new Limits(tiles: 4, charts: 2, rows: 6, minHeadingLevel: 3, maxHeadingLevel: 3));
    $sections = $after['sections'] ?? null;
    if (! is_array($sections) || ! is_array($sections[0] ?? null) || ! is_array($sections[0]['fields'] ?? null)) {
        throw new RuntimeException('The sections were not kept.');
    }

    $content = ['fields' => $sections[0]['fields']];

    expect(setting($content, 'tiles', 'max_rows'))->toBe(4)
        ->and(setting($content, 'charts', 'max_rows'))->toBe(2)
        ->and(setting($content, 'charts.rows', 'max_rows'))->toBe(6)
        ->and(setting($content, 'heading_level', 'default'))->toBe('h3')
        ->and($sections[1])->toBe('not a section')
        ->and($sections[2])->toBe(['display' => 'Empty'])
        ->and($sections[3])->toBe($sectioned['sections'][3])
        ->and($after)->not->toHaveKey('fields');
});

it('names every field with lowercase letters, digits and underscores', function (): void {
    $fields = topFields();

    foreach (fieldPaths($fields) as $path) {
        expect($path)->toMatch('/\A[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)*\z/');
    }
});

it('lists every field handle in the wiki reference as stable', function (): void {
    $fields = topFields();
    $reference = (string) file_get_contents(__DIR__.'/../../docs/wiki/Block-settings.md');

    expect($reference)->toContain('## Block fields');

    foreach (fieldPaths($fields) as $path) {
        expect($reference)->toContain('| `'.$path.'` |');
    }
});

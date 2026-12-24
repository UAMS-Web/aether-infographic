<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use Statamic\Facades\Fieldset;
use Statamic\Fields\Field;
use Statamic\Fields\Fields;
use Statamic\Fieldtypes\Grid;
use UAMSWeb\Aether\Infographic\BlockFieldset;
use UAMSWeb\Aether\Infographic\ServiceProvider;
use UAMSWeb\Aether\PageBuilder\BlockRegistry;
use UAMSWeb\Aether\PageBuilder\DefaultRegistrations;

/**
 * The Infographic block is registered with the page builder, and its fieldset loads with the page builder's and the shared fields.
 *
 * @command  vendor/bin/pest tests/Integration/BlockRegistrationTest.php
 */

/**
 * The block's sets in the page builder picker's Interactive group.
 *
 * @return array<array-key, mixed> The sets, by handle.
 */
function interactiveSets(): array
{
    $group = app(BlockRegistry::class)->grouped(BlockRegistry::BLOCK)['interactive'] ?? [];

    return is_array($group['sets'] ?? null) ? $group['sets'] : [];
}

/**
 * The fields a field list resolves to, imports included, by handle.
 *
 * @param  ?Field  $grid  A grid field, or null for the block's own fields.
 * @return array<string, Field> The fields.
 */
function blockFields(?Field $grid = null): array
{
    if (! $grid instanceof Field) {
        $fields = Fieldset::findOrFail(BlockFieldset::FIELDSET)->fields();
    } else {
        $fieldtype = $grid->fieldtype();
        $fields = $fieldtype instanceof Grid ? $fieldtype->fields() : null;
        if (! $fields instanceof Fields) {
            throw new RuntimeException('The field is not a grid.');
        }
    }

    $byHandle = [];
    foreach ($fields->all() as $handle => $field) {
        if (! is_string($handle) || ! $field instanceof Field) {
            throw new RuntimeException('The fields are not keyed by handle.');
        }

        $byHandle[$handle] = $field;
    }

    return $byHandle;
}

/**
 * A field of the block, by its handles from the top level down.
 *
 * @param  string  $path  The handles, joined by dots.
 * @return Field The field.
 */
function blockField(string $path): Field
{
    $field = null;

    foreach (explode('.', $path) as $handle) {
        $field = blockFields($field)[$handle] ?? null;
        if (! $field instanceof Field) {
            throw new RuntimeException("The block has no field {$path}.");
        }
    }

    return $field;
}

/**
 * Each field of a field list as `handle => [type, default]`.
 *
 * @param  ?Field  $grid  A grid field, or null for the block's own fields.
 * @return array<string, array{0: mixed, 1: mixed}> The handles with their type and default.
 */
function fieldTypes(?Field $grid = null): array
{
    return array_map(static fn (Field $field): array => [$field->type(), $field->defaultValue()], blockFields($grid));
}

/**
 * The option keys of a select field.
 *
 * @param  string  $path  The field's handles, joined by dots.
 * @return list<mixed> The keys, in order.
 */
function optionKeys(string $path): array
{
    $options = blockField($path)->config()['options'] ?? [];

    return is_array($options) ? array_column($options, 'key') : [];
}

/**
 * The handles a block's values fail validation on.
 *
 * @param  array<string, mixed>  $values  The values the Control Panel submits for the block.
 * @return list<string> The failing handles; empty when the values pass.
 */
function validationErrors(array $values): array
{
    $fields = Fieldset::findOrFail(BlockFieldset::FIELDSET)->fields()->addValues($values);
    if (! $fields instanceof Fields) {
        throw new RuntimeException('The block fields did not take the values.');
    }

    try {
        $fields->validate();
    } catch (ValidationException $validationException) {
        return array_keys($validationException->errors());
    }

    return [];
}

it('lists Infographic in the page builder picker, in the Interactive group, importing its fieldset', function (): void {
    expect(interactiveSets()[BlockFieldset::HANDLE] ?? null)->toBe([
        'display' => 'Infographic',
        'instructions' => 'Stat tiles and bar charts, each number with its source and date',
        'icon' => 'chart-monitoring-indicator',
        'fields' => [['import' => 'aether-infographic::uamsweb_block_infographic']],
    ]);
});

it('is absent from the blocks the page builder registers on its own', function (): void {
    // Fill a registry the way the page builder does without this add-on
    $registry = new BlockRegistry;
    DefaultRegistrations::register($registry);

    expect($registry->handles(BlockRegistry::BLOCK))->not->toContain(BlockFieldset::HANDLE)
        ->and($registry->handles(BlockRegistry::BLOCK))->toContain('uamsweb_block_counter');
});

it('is left out of the picker when the page builder config turns it off', function (): void {
    // Turn the block off by handle
    config()->set('aether-page-builder.blocks.disabled', [BlockFieldset::HANDLE]);

    expect(interactiveSets())->not->toHaveKey(BlockFieldset::HANDLE);
});

it('loads every field with its type and default, the imported ones included', function (): void {
    $ownSource = ['different_source' => ['true_false', false], 'source_text' => ['text', null], 'source_url' => ['text', null], 'as_of' => ['text', null]];

    expect(fieldTypes())->toBe([
        'block_heading' => ['text', null],
        'hide_block_heading' => ['true_false', false],
        'heading_level' => ['select', 'h2'],
        'intro' => ['bard', null],
        'tiles' => ['grid', null],
        'charts' => ['grid', null],
        'source_text' => ['text', null],
        'source_url' => ['text', null],
        'as_of' => ['text', null],
        'more_query' => ['true_false', false],
        'more_heading' => ['text', null],
        'more_button_text' => ['text', null],
        'more_button_url' => ['link', null],
        'more_button_target' => ['true_false', false],
        'more_button_link_description' => ['text', null],
        'background_color' => ['select', 'bg-auto'],
        'content_width' => ['select', 'wide'],
    ])
        ->and(fieldTypes(blockField('tiles')))->toBe(['value' => ['text', null], 'label' => ['text', null], 'detail' => ['bard', null]] + $ownSource)
        ->and(fieldTypes(blockField('charts')))->toBe([
            'title' => ['text', null], 'unit' => ['select', 'number'], 'sort' => ['select', 'entered'],
            'label_heading' => ['text', null], 'value_heading' => ['text', null], 'rows' => ['grid', null],
        ] + $ownSource)
        ->and(fieldTypes(blockField('charts.rows')))->toBe(['label' => ['text', null], 'value' => ['text', null], 'display' => ['text', null]]);
});

it('saves the intro and tile detail as HTML, which the normalizer reads', function (): void {
    expect(blockField('intro')->config()['save_html'] ?? null)->toBeTrue()
        ->and(blockField('tiles.detail')->config()['save_html'] ?? null)->toBeTrue();
});

it('offers the heading levels, units, orders, backgrounds and widths the block reads', function (): void {
    expect(optionKeys('heading_level'))->toBe(['h2', 'h3', 'h4', 'h5'])
        ->and(optionKeys('background_color'))->toBe(['bg-auto', 'bg-white', 'bg-gray'])
        ->and(optionKeys('content_width'))->toBe(['wide', 'content'])
        ->and(optionKeys('charts.unit'))->toBe(['number', 'percent', 'dollars'])
        ->and(optionKeys('charts.sort'))->toBe(['entered', 'descending']);
});

it('caps tiles, charts and rows in the Control Panel at the configured limits', function (): void {
    // Configure limits other than the defaults, then run the add-on's registration again
    config()->set('aether-infographic.limits', ['tiles' => 4, 'charts' => 2, 'rows' => 6, 'heading_levels' => ['min' => 3, 'max' => 4]]);
    new ServiceProvider(app())->bootAddon();

    expect(blockField('tiles')->config()['max_rows'] ?? null)->toBe(4)
        ->and(blockField('charts')->config()['max_rows'] ?? null)->toBe(2)
        ->and(blockField('charts.rows')->config()['max_rows'] ?? null)->toBe(6)
        ->and(blockField('heading_level')->defaultValue())->toBe('h3')
        ->and(optionKeys('heading_level'))->toBe(['h3', 'h4']);
});

it('refuses more tiles than the limit when the block is validated', function (): void {
    // Validate eight and nine tiles against the tiles field's rules
    $fieldtype = blockField('tiles')->fieldtype();
    expect($fieldtype)->toBeInstanceOf(Grid::class);
    $rules = $fieldtype instanceof Grid ? $fieldtype->rules() : [];
    $tiles = array_map(static fn (int $i): array => ['value' => (string) $i, 'label' => 'T'.$i], range(1, 9));

    expect($rules)->toContain('max:8')
        ->and(validator(['tiles' => $tiles], ['tiles' => $rules])->fails())->toBeTrue()
        ->and(validator(['tiles' => array_slice($tiles, 0, 8)], ['tiles' => $rules])->fails())->toBeFalse();
});

it('saves a block with no link, whose link fields the Control Panel leaves out', function (): void {
    // Validate what the Control Panel submits when the link toggle is off: the hidden link fields are left out
    $values = [
        'block_heading' => 'By the numbers',
        'hide_block_heading' => false,
        'heading_level' => 'h2',
        'source_text' => 'UAMS Office of the Registrar',
        'as_of' => '2026-12-11',
        'more_query' => false,
        'background_color' => 'bg-auto',
        'content_width' => 'wide',
    ];

    expect(validationErrors($values))->toBe([]);
});

it('requires the link fields once the link toggle is on', function (): void {
    // Turn the link on without filling it in
    $values = [
        'block_heading' => 'By the numbers',
        'hide_block_heading' => false,
        'more_query' => true,
        'more_heading' => '',
        'more_button_text' => '',
        'more_button_url' => '',
        'background_color' => 'bg-auto',
        'content_width' => 'wide',
    ];

    expect(validationErrors($values))->toContain('more_heading', 'more_button_text', 'more_button_url');
});

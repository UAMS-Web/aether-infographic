<?php

declare(strict_types=1);

use Statamic\Facades\Addon;
use UAMSWeb\Aether\Infographic\ServiceProvider;

/**
 * The add-on boots inside a minimal Statamic.
 *
 * @command  vendor/bin/pest tests/Integration/ServiceProviderTest.php
 */
it('is discovered by Statamic as an add-on', function (): void {
    // Expect the add-on among those Statamic booted
    expect(Addon::all()->map->package()->all())->toContain('uams-web/aether-infographic');
});

it('publishes its config file under the tag the README names', function (): void {
    // Read the paths published under the config tag
    $paths = ServiceProvider::pathsToPublish(null, 'aether-infographic-config');

    // Expect the package config to publish to the app's config directory
    expect(array_map(realpath(...), array_keys($paths)))->toBe([realpath(__DIR__.'/../../config/aether-infographic.php')])
        ->and(array_values($paths))->toBe([config_path('aether-infographic.php')]);
});

/**
 * The four limits and their defaults, as `config/aether-infographic.php` sets them.
 *
 * @return array<string, mixed> The config array the add-on ships.
 */
function infographicDefaults(): array
{
    return [
        'limits' => [
            'tiles' => 8,
            'charts' => 3,
            'rows' => 12,
            'heading_levels' => ['min' => 2, 'max' => 5],
        ],
    ];
}

it('merges its config limits into the application config', function (): void {
    // Expect the four limits at their defaults under the add-on's handle
    expect(config('aether-infographic'))->toBe(infographicDefaults());
});

it('publishes a config file holding exactly the four limits and their defaults', function (): void {
    // Load the file the config tag publishes
    $published = require array_key_first(ServiceProvider::pathsToPublish(null, 'aether-infographic-config'));

    // Expect the four limit keys, in order, at their defaults
    expect($published)->toBe(infographicDefaults());
});

it('publishes its stylesheet under the add-on tag, to the path the host layout links', function (): void {
    // Read the paths published under the add-on's own tag
    $paths = ServiceProvider::pathsToPublish(null, 'aether-infographic');

    // Expect the stylesheet among them, published to public/vendor/aether-infographic/css
    expect($paths)->toHaveKey(ServiceProvider::STYLESHEET_SOURCE)
        ->and($paths[ServiceProvider::STYLESHEET_SOURCE])->toBe(public_path('vendor/aether-infographic/css/infographic.css'))
        ->and(realpath(ServiceProvider::STYLESHEET_SOURCE))->toBe(realpath(__DIR__.'/../../resources/css/infographic.css'));
});

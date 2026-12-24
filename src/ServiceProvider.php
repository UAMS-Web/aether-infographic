<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic;

use Illuminate\Support\Facades\View;
use Statamic\Facades\Fieldset;
use Statamic\Providers\AddonServiceProvider;
use UAMSWeb\Aether\PageBuilder\BlockRegistry;

/**
 * Service provider for the add-on.
 *
 * The host application discovers it through `extra.laravel.providers` in
 * `composer.json`. It registers the Infographic block with the page builder's
 * `BlockRegistry`, so the block is listed only where the add-on is installed.
 */
class ServiceProvider extends AddonServiceProvider
{
    /**
     * The Vite build of the Control Panel assets. `input` and `publicDirectory`
     * must match `vite.config.js`; the built files are committed under
     * `resources/dist`.
     *
     * @var array{input: list<string>, publicDirectory: string}
     */
    // A property default holds no executable line, so coverage reports each item as uncovered
    // although tests/Unit/ViteBuildTest.php pins the whole array against vite.config.js.
    // The one marker below removes all four item mutants, for that one reason.
    // check-mutate-ignore-breadth reports a marker that removes more than one, so it is recorded
    // in tests/mutate-ignore-breadth.baseline.json; remove that entry when the marker goes.
    // @pest-mutate-ignore: RemoveArrayItem
    protected $vite = [
        'input' => [
            'resources/js/cp.js',
            'resources/css/cp.css',
        ],
        'publicDirectory' => 'resources/dist',
    ];

    /**
     * The block's front-end stylesheet, plain CSS with no build step.
     */
    public const string STYLESHEET_SOURCE = __DIR__.'/../resources/css/infographic.css';

    /**
     * Where `vendor:publish` copies the stylesheet, relative to the host's public directory, which its layout links.
     */
    public const string STYLESHEET_PATH = 'vendor/aether-infographic/css/infographic.css';

    /**
     * The tag the stylesheet is published under: the add-on's slug, which Statamic publishes after `statamic:install`.
     */
    public const string PUBLISH_TAG = 'aether-infographic';

    /**
     * Register the Infographic block with the page builder, with the configured limits written into its fieldset, the views that render it, and its stylesheet for publishing.
     *
     * The view's tag is loaded from `src/Tags` by Statamic.
     */
    public function bootAddon(): void
    {
        // Add the views as the last place a view is looked for, so the page builder finds the block's view and a host copy wins
        View::addLocation(__DIR__.'/../resources/views');

        // List the block in the page builder picker
        $this->app->make(BlockRegistry::class)->registerBlock(BlockFieldset::HANDLE, BlockFieldset::FIELDSET, BlockFieldset::options());

        // Cap the tiles, charts and rows, and offer the heading levels, as the host configures them
        $fieldset = Fieldset::findOrFail(BlockFieldset::FIELDSET);
        $fieldset->setContents(BlockFieldset::withLimits($fieldset->contents(), Limits::fromConfig()));

        // Publish the front-end stylesheet with the add-on's other public files
        $this->publishes([self::STYLESHEET_SOURCE => public_path(self::STYLESHEET_PATH)], self::PUBLISH_TAG);
    }
}

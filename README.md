# Aether Infographic

A Statamic add-on for an Infographic page builder block: stat tiles and bar charts rendered as live text rather than an image, with every number carrying a source and an as-of date.

The add-on registers the **Infographic** block with the page builder, renders it with its own stylesheet, and refuses a save whose numbers have no source or as-of date. The work that remains is tracked in this repository's [issues](https://github.com/UAMS-Web/aether-infographic/issues).

## Requirements

- PHP 8.4 or later
- Statamic 6.43.2 or later
- [`uams-web/aether-page-builder`](https://github.com/UAMS-Web/aether-page-builder) 0.1 or later, before 1.0
- [`uams-web/aether-shared`](https://github.com/UAMS-Web/aether-shared) 0.3 or later, before 1.0

Composer installs both with the add-on.

## Installation

```bash
composer require uams-web/aether-infographic
```

Statamic discovers the service provider through `extra.laravel.providers` in `composer.json`, so there is nothing to register by hand. To change the add-on's settings, publish its configuration to the host's `config/` directory:

```bash
php artisan vendor:publish --tag=aether-infographic-config
```

The block's stylesheet is published under the add-on's own tag, to `public/vendor/aether-infographic/css/infographic.css`; link it from the site's layout:

```bash
php artisan vendor:publish --tag=aether-infographic
```

```html
<link rel="stylesheet" href="/vendor/aether-infographic/css/infographic.css">
```

The configuration file sets the most stat tiles (`limits.tiles`, 8), bar charts (`limits.charts`, 3) and rows per chart (`limits.rows`, 12) one block holds, and the range of heading levels an editor may choose (`limits.heading_levels`, 2 to 5).

## The block

The add-on registers the block with the page builder's `BlockRegistry` as `uamsweb_block_infographic`, listed as **Infographic** in the **Interactive** group. It is offered wherever the add-on is installed; to turn it off on one site, add `uamsweb_block_infographic` to the page builder's `blocks.disabled` configuration.

The block's field handles are stable: content saved under them keeps working across releases, and a change to one is a breaking change. Each handle, its values and its default are in the wiki's [Block settings](https://github.com/UAMS-Web/aether-infographic/wiki/Block-settings) page.

The [wiki](https://github.com/UAMS-Web/aether-infographic/wiki) holds the rest of the documentation: using the block, writing numbers in AP style, accessibility and troubleshooting.

## License

MIT. See [`LICENSE`](LICENSE).

## Development

- [Development guide](docs/DEVELOPMENT.md): the host application the add-on is exercised in, and the commands to run.
- [Submission checklist](docs/SUBMISSION.md): the Packagist and Marketplace steps.
- `composer ci` runs the gate: repository guards, Pint, Rector, Larastan and Pest. `npm run test:scripts` runs the tests of the scripts in `scripts/`.

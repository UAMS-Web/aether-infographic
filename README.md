# Aether Infographic

A Statamic add-on for an Infographic page builder block: stat tiles and bar charts rendered as live text rather than an image, with every number carrying a source and an as-of date.

The add-on is at its starting point: the package, its service provider and its test harness, with no block yet. The work that builds the block is tracked in this repository's [issues](https://github.com/UAMS-Web/aether-infographic/issues).

## Requirements

- PHP 8.4 or later
- Statamic 6.43.2 or later

## Installation

```bash
composer require uams-web/aether-infographic
```

Statamic discovers the service provider through `extra.laravel.providers` in `composer.json`, so there is nothing to register by hand. To change the add-on's settings, publish its configuration to the host's `config/` directory:

```bash
php artisan vendor:publish --tag=aether-infographic-config
```

## License

None yet. The choice waits on the general decision from UAMS legal in [`UAMS-Web/uams-statamic#261`](https://github.com/UAMS-Web/uams-statamic/issues/261).

## Development

- [Development guide](docs/DEVELOPMENT.md): the host application the add-on is exercised in, and the commands to run.
- [Submission checklist](docs/SUBMISSION.md): the Packagist and Marketplace steps.
- `composer ci` runs the gate: repository guards, Pint, Rector, Larastan and Pest. `npm run test:scripts` runs the tests of the scripts in `scripts/`.

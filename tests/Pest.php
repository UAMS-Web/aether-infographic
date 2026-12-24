<?php

/**
 * Pest configuration for the add-on.
 *
 * Integration tests boot a minimal Statamic through Orchestra Testbench via
 * `Tests\TestCase`; Unit tests stay on PHPUnit's own base class and boot
 * nothing. Shared helpers and custom expectations go here when the suite
 * grows them.
 */

declare(strict_types=1);

use UAMSWeb\Aether\Infographic\Tests\TestCase;

pest()->extend(TestCase::class)->in('Integration');

/**
 * A block's saved data from a JSON fixture in `tests/Fixtures`.
 *
 * @param  string  $name  The fixture's file name, without `.json`.
 * @return array<string, mixed> The decoded object.
 */
function loadFixture(string $name): array
{
    $decoded = json_decode((string) file_get_contents(__DIR__.'/Fixtures/'.$name.'.json'), true, 512, JSON_THROW_ON_ERROR);

    if (! is_array($decoded) || array_is_list($decoded)) {
        throw new UnexpectedValueException('Fixture '.$name.' is not a JSON object.');
    }

    /** @var array<string, mixed> $decoded */
    return $decoded;
}

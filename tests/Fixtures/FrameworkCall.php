<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic\Tests\Fixtures;

use Illuminate\Support\Str;

/**
 * A class that makes the framework calls `tests/Unit/ArchitectureTest.php`
 * forbids in the pure formatters.
 *
 * It exists so the rule's controls have known violations to see, and is never
 * loaded by the add-on.
 */
final class FrameworkCall
{
    /**
     * Read a config value and slug it, through a helper and a framework class.
     */
    public function slug(): string
    {
        return Str::slug(config()->string('app.name'));
    }
}

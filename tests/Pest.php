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

use Illuminate\Support\Facades\View;
use Statamic\Fields\Field;
use UAMSWeb\Aether\Infographic\BlockFieldset;
use UAMSWeb\Aether\Infographic\Tests\TestCase;

pest()->extend(TestCase::class)->in('Integration', 'Browser');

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

/**
 * The block's markup for saved values, rendered through the host's page builder loop.
 *
 * The page carries its own `heading`, `intro` and `source`, so a block value
 * that fell back to the page's would show in the markup.
 *
 * @param  array<string, mixed>  $saved  The block's saved values.
 * @return string The markup.
 */
function renderBlock(array $saved): string
{
    // Augment one block through the page builder field, as an entry's blueprint does
    $block = ['id' => 'set1', 'type' => BlockFieldset::HANDLE, 'enabled' => true] + $saved + ['background_color' => 'bg-auto', 'content_width' => 'wide'];
    $field = new Field('page_builder', ['type' => 'aether_page_builder']);
    $field->setValue([$block]);
    $field = $field->augment();
    if (! $field instanceof Field) {
        throw new RuntimeException('The page builder field did not augment.');
    }

    $value = $field->value();

    // Write the host's loop once per process, then render it
    $loop = sys_get_temp_dir().'/uamsweb-infographic-loop-'.getmypid().'.antlers.html';
    if (! is_file($loop)) {
        file_put_contents($loop, '{{ page_builder scope="block" }}{{ partial src="page_builder/{type}" }}{{ /page_builder }}');
    }

    return View::file($loop, [
        'page_builder' => $value,
        'heading' => 'Page heading',
        'intro' => 'Page intro',
        'source' => 'Page source',
        'title' => 'Page title',
    ])->render();
}

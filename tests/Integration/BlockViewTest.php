<?php

declare(strict_types=1);

use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\View\FileViewFinder;
use Statamic\Facades\Data;
use Statamic\Fields\Field;
use UAMSWeb\Aether\Infographic\BlockFieldset;
use UAMSWeb\Aether\Infographic\Normalizer;
use UAMSWeb\Aether\Infographic\Renderer;

/**
 * The Infographic block's view, rendered through the host's page builder loop.
 *
 * @command  vendor/bin/pest tests/Integration/BlockViewTest.php
 */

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

/**
 * The markup parsed as an HTML document.
 *
 * @param  string  $html  The markup.
 * @return HTMLDocument The document.
 */
function parsed(string $html): HTMLDocument
{
    return HTMLDocument::createFromString('<!DOCTYPE html><html><body>'.$html.'</body></html>', LIBXML_NOERROR);
}

/**
 * The elements a selector matches.
 *
 * @param  HTMLDocument  $document  The document.
 * @param  string  $selector  A CSS selector.
 * @return list<Element> The elements.
 */
function select(HTMLDocument $document, string $selector): array
{
    return array_values(iterator_to_array($document->querySelectorAll($selector)));
}

/**
 * The first element a selector matches.
 *
 * @param  HTMLDocument  $document  The document.
 * @param  string  $selector  A CSS selector.
 * @return Element|null The element, or null when none matches.
 */
function first(HTMLDocument $document, string $selector): ?Element
{
    return $document->querySelector($selector);
}

/**
 * The text of an element with its whitespace collapsed.
 *
 * @param  Element|null  $element  The element.
 * @return string The text, or "" for no element.
 */
function textOf(?Element $element): string
{
    return $element instanceof Element ? trim((string) preg_replace('/\s+/', ' ', $element->textContent ?? '')) : '';
}

it('renders four tiles and a chart as a labeled section, a list and a table', function (): void {
    $document = parsed(renderBlock(loadFixture('basic')));
    $section = first($document, 'section');
    $label = $section?->getAttribute('aria-labelledby') ?? '';

    expect(select($document, 'section'))->toHaveCount(1)
        ->and($label)->not->toBe('')
        ->and(textOf($document->getElementById($label)))->toBe('Graduate education at a glance')
        ->and($document->getElementById($label)?->localName)->toBe('h2')
        ->and(select($document, 'ul.uamsweb-infographic__tiles > li'))->toHaveCount(4)
        ->and(textOf(first($document, 'li:nth-child(2) .uamsweb-infographic__stat')))->toBe('1,652 students enrolled')
        ->and(select($document, 'table'))->toHaveCount(1)
        ->and(select($document, 'figure > figcaption'))->toHaveCount(1)
        ->and(select($document, 'tbody tr'))->toHaveCount(3)
        ->and(select($document, 'tbody tr > th[scope="row"]'))->toHaveCount(3)
        ->and(select($document, 'thead th[scope="col"]'))->toHaveCount(2)
        ->and(select($document, '.uamsweb-infographic__bar'))->toHaveCount(3)
        ->and(select($document, '.uamsweb-infographic__bar[aria-hidden="true"]'))->toHaveCount(3)
        ->and(first($document, 'tr:nth-child(2) .uamsweb-infographic__bar')?->getAttribute('style'))->toBe('--bar-width: 89.47%')
        ->and(select($document, 'h2, h3, h4, h5, h6'))->toHaveCount(1);

    // The table is labeled by its caption
    expect(textOf($document->getElementById((string) first($document, 'table')?->getAttribute('aria-labelledby'))))->toBe('Programs by college');
});

it('prints the hostile fixture with every planted string as text', function (): void {
    // What the renderer hands the view: the planted markup, already stripped of tags in the plain text fields
    $fixture = loadFixture('hostile');
    $view = Renderer::view(Normalizer::fromBlock($fixture)['infographic']);
    $document = parsed(renderBlock($fixture));

    // No planted element, handler or script address reached the page
    $handlers = [];
    foreach (select($document, '*') as $element) {
        foreach ($element->attributes as $attribute) {
            if (str_starts_with(strtolower($attribute->name), 'on')) {
                $handlers[] = $element->localName.'['.$attribute->name.']';
            }
        }
    }

    $hrefs = array_map(static fn (Element $link): string => (string) $link->getAttribute('href'), select($document, 'a[href]'));

    expect(select($document, 'script'))->toBe([])
        ->and(select($document, 'img'))->toBe([])
        ->and($handlers)->toBe([])
        ->and(array_filter($hrefs, static fn (string $href): bool => str_starts_with(strtolower(trim($href)), 'javascript')))->toBe([])
        ->and(select($document, 'section'))->toHaveCount(1)
        // Every value prints as exactly the text the renderer gave it, quotes and brackets included
        ->and($view['heading'])->toContain('">')
        ->and(textOf(first($document, '.title')))->toBe($view['heading'])
        ->and(textOf(first($document, '.uamsweb-infographic__value')))->toBe($view['tiles'][0]['value'])
        ->and(textOf(first($document, '.uamsweb-infographic__label')))->toBe($view['tiles'][0]['label'])
        ->and(textOf(first($document, 'figcaption')))->toBe($view['charts'][0]['title'])
        ->and(textOf(first($document, 'thead th')))->toBe($view['charts'][0]['label_heading'])
        ->and(textOf(first($document, 'tbody th')))->toBe($view['charts'][0]['rows'][0]['label'])
        ->and(textOf(first($document, '.uamsweb-infographic__number')))->toBe($view['charts'][0]['rows'][0]['text'])
        // The intro and detail keep only their allowed tags
        ->and(array_map(static fn (Element $element): string => $element->localName, select($document, '.uamsweb-infographic__intro *, .uamsweb-infographic__detail *')))->toBe(['em'])
        ->and(first($document, 'em')?->attributes->length)->toBe(0)
        // Each source link is printed as one attribute holding the renderer's address, and one the normalizer refused has no link
        ->and(array_map(static fn (Element $link): ?string => $link->getAttribute('href'), select($document, '.uamsweb-infographic__item-source a, .uamsweb-infographic__source a')))
        ->toBe(array_values(array_filter([$view['tiles'][0]['source']['url'] ?? '', $view['charts'][0]['source']['url'] ?? '', $view['source']['url'] ?? ''], static fn (string $url): bool => $url !== '')));
});

it('prints characters that mean something in HTML as the editor typed them', function (): void {
    // Text that passes the normalizer unchanged and reads differently when printed unescaped
    $typed = 'a < b &amp; &lt;i&gt;';
    $fixture = loadFixture('item-sources');
    $tiles = $fixture['tiles'] ?? null;
    $charts = $fixture['charts'] ?? null;
    if (! is_array($tiles) || ! is_array($tiles[1] ?? null) || ! is_array($charts) || ! is_array($charts[1] ?? null) || ! is_array($charts[1]['rows'] ?? null) || ! is_array($charts[1]['rows'][0] ?? null)) {
        throw new RuntimeException('The item-sources fixture lost its second tile or chart.');
    }

    $tiles[1] = ['value' => 'Value '.$typed, 'label' => 'Label '.$typed, 'source_text' => 'Tile source '.$typed] + $tiles[1];
    $charts[1]['rows'][0] = ['label' => 'Row '.$typed, 'display' => 'Display '.$typed] + $charts[1]['rows'][0];
    $charts[1] = ['title' => 'Title '.$typed, 'label_heading' => 'Item '.$typed, 'value_heading' => 'Share '.$typed, 'source_text' => 'Chart source '.$typed] + $charts[1];
    $document = parsed(renderBlock([
        'block_heading' => 'Heading '.$typed,
        'source_text' => 'Block source '.$typed,
        'tiles' => $tiles,
        'charts' => $charts,
        'more_query' => true,
        'more_heading' => 'More '.$typed,
        'more_button_text' => 'Button '.$typed,
        'more_button_url' => 'https://www.uams.edu/',
        'more_button_target' => false,
        'more_button_link_description' => 'words '.$typed,
    ] + $fixture));

    expect(textOf(first($document, '.title')))->toBe('Heading '.$typed)
        ->and(textOf(first($document, 'li:nth-child(2) .uamsweb-infographic__value')))->toBe('Value '.$typed)
        ->and(textOf(first($document, 'li:nth-child(2) .uamsweb-infographic__label')))->toBe('Label '.$typed)
        ->and(textOf(first($document, 'li:nth-child(2) .uamsweb-infographic__item-source')))->toStartWith('Source: Tile source '.$typed.', as of')
        ->and(textOf(first($document, 'figure:nth-of-type(2) figcaption')))->toBe('Title '.$typed)
        ->and(textOf(first($document, 'figure:nth-of-type(2) thead th:nth-child(1)')))->toBe('Item '.$typed)
        ->and(textOf(first($document, 'figure:nth-of-type(2) thead th:nth-child(2)')))->toBe('Share '.$typed)
        ->and(array_map(textOf(...), select($document, 'figure:nth-of-type(2) tbody th')))->toContain('Row '.$typed)
        ->and(array_map(textOf(...), select($document, 'figure:nth-of-type(2) .uamsweb-infographic__number')))->toContain('Display '.$typed)
        ->and(textOf(first($document, 'figure:nth-of-type(2) .uamsweb-infographic__item-source')))->toStartWith('Source: Chart source '.$typed.', as of')
        ->and(textOf(first($document, '.uamsweb-infographic__source')))->toStartWith('Unless noted, source: Block source '.$typed.', as of')
        ->and(textOf(first($document, '.more .lead')))->toBe('More '.$typed)
        ->and(textOf(first($document, '.more a')))->toBe('Button '.$typed)
        ->and(first($document, '.more a')?->getAttribute('aria-label'))->toBe('Button '.$typed.' words '.$typed);
});

it('prints the block source line alone when no item has its own', function (): void {
    $document = parsed(renderBlock(loadFixture('basic')));

    expect(textOf(first($document, '.uamsweb-infographic__source')))->toBe('Source: UAMS Office of the Registrar, as of Dec. 11, 2026.')
        ->and(first($document, '.uamsweb-infographic__source a')?->getAttribute('href'))->toBe('https://www.uams.edu/registrar/')
        ->and(select($document, '.uamsweb-infographic__item-source'))->toBe([]);
});

it('opens the block source line with "Unless noted" when some items have their own', function (): void {
    $document = parsed(renderBlock(loadFixture('item-sources')));
    $items = array_map(textOf(...), select($document, '.uamsweb-infographic__item-source'));

    expect(textOf(first($document, '.uamsweb-infographic__source')))->toBe('Unless noted, source: UAMS Office of the Registrar, as of Dec. 11, 2026.')
        ->and($items)->toBe([
            'Source: UAMS Office of Research and Innovation, Division of Sponsored Programs Administration, as of June 2026.',
            'Source: UAMS Office of the Registrar, as of Sept. 3, 2026.',
            'Source: Arkansas State Board of Nursing, as of Dec. 31, 2025.',
            'Source: UAMS Office of Research, as of June 2026.',
        ]);
});

it('prints no block source line when every item has its own', function (): void {
    $document = parsed(renderBlock(loadFixture('own-sources')));

    expect(select($document, '.uamsweb-infographic__source'))->toBe([])
        ->and(select($document, '.uamsweb-infographic__item-source'))->toHaveCount(3);
});

it('prints only the heading and the source line when there are no tiles or charts', function (): void {
    $document = parsed(renderBlock(loadFixture('empty')));
    $children = array_map(static fn (Element $child): string => $child->localName.'.'.$child->getAttribute('class'), select($document, '.row > .col-12 > *'));

    expect($children)->toBe(['h2.module-title', 'p.uamsweb-infographic__source'])
        ->and(textOf(first($document, '.uamsweb-infographic__source')))->toBe('Source: UAMS Office of Institutional Research, as of Sept. 3, 2026.');
});

it('prints nothing for a block with no heading', function (): void {
    expect(trim(renderBlock(['block_heading' => ''] + loadFixture('basic'))))->toBe('');
});

it('uses the heading level, hides the heading visually and keeps it as the label', function (): void {
    $document = parsed(renderBlock(['heading_level' => 'h4', 'hide_block_heading' => true] + loadFixture('basic')));
    $heading = first($document, 'h4');

    expect($heading?->getAttribute('class'))->toBe('sr-only')
        ->and($heading?->getAttribute('id'))->toBe(first($document, 'section')?->getAttribute('aria-labelledby'))
        ->and(select($document, 'h2'))->toBe([]);
});

it('marks the content width and the background on the section', function (string $width, string $class): void {
    $section = first(parsed(renderBlock(['content_width' => $width] + loadFixture('basic'))), 'section');

    expect(explode(' ', (string) $section?->getAttribute('class')))->toContain($class, 'bg-auto', 'uamsweb-infographic');
})->with([
    'wide' => ['wide', 'uamsweb-infographic--wide'],
    'content' => ['content', 'uamsweb-infographic--content'],
    'anything else reads as wide' => ['full', 'uamsweb-infographic--wide'],
]);

it('prints the link under the numbers with the extra words read after the button text', function (): void {
    $document = parsed(renderBlock([
        'more_query' => true,
        'more_heading' => 'Want the full report?',
        'more_button_text' => 'Read the report',
        'more_button_url' => 'https://www.uams.edu/report/',
        'more_button_target' => false,
        'more_button_link_description' => 'on graduate education',
    ] + loadFixture('basic')));
    $link = first($document, '.more a');

    expect(textOf(first($document, '.more .lead')))->toBe('Want the full report?')
        ->and(textOf($link))->toBe('Read the report')
        ->and($link?->getAttribute('href'))->toBe('https://www.uams.edu/report/')
        ->and($link?->getAttribute('aria-label'))->toBe('Read the report on graduate education')
        ->and($link?->hasAttribute('target'))->toBeFalse();
});

it('reads the block heading once after the button text when the link has no extra words', function (): void {
    $link = first(parsed(renderBlock([
        'more_query' => true,
        'more_heading' => 'Want the full report?',
        'more_button_text' => 'Read the report',
        'more_button_url' => 'https://www.uams.edu/report/',
        'more_button_target' => false,
        'more_button_link_description' => '',
    ] + loadFixture('basic'))), '.more a');

    expect($link?->getAttribute('aria-label'))->toBe('Read the report, Graduate education at a glance');
});

it('leaves the link out while its toggle is off', function (): void {
    expect(select(parsed(renderBlock(['more_query' => false, 'more_button_text' => 'Read'] + loadFixture('basic'))), '.more'))->toBe([]);
});

it('points links to entries and assets in the intro and tile details at their URLs', function (): void {
    // Two items that exist and one that was deleted
    $entry = new class
    {
        public function url(): string
        {
            return '/programs';
        }
    };
    $asset = new class
    {
        public function url(): string
        {
            return '/assets/report.pdf';
        }
    };
    Data::shouldReceive('find')->with('entry::abc')->andReturn($entry);
    Data::shouldReceive('find')->with('asset::main::report.pdf')->andReturn($asset);
    Data::shouldReceive('find')->with('entry::gone')->andReturn(null);
    $log = Log::spy();

    $fixture = loadFixture('basic');
    $tiles = $fixture['tiles'] ?? null;
    if (! is_array($tiles) || ! is_array($tiles[0] ?? null)) {
        throw new RuntimeException('The basic fixture has no first tile.');
    }

    $tiles[0]['detail'] = 'From <a href="statamic://asset::main::report.pdf">the report</a>';
    $fixture['tiles'] = $tiles;
    $fixture['intro'] = 'See <a href="statamic://entry::abc#top">our programs</a> and <a href="statamic://entry::gone">an old page</a>.';
    $document = parsed(renderBlock($fixture));

    // A second render in the same request logs nothing more
    renderBlock($fixture);

    expect(array_map(static fn (Element $link): ?string => $link->getAttribute('href'), select($document, '.uamsweb-infographic__intro a')))->toBe(['/programs#top'])
        ->and(textOf(first($document, '.uamsweb-infographic__intro')))->toBe('See our programs and an old page.')
        ->and(first($document, '.uamsweb-infographic__detail a')?->getAttribute('href'))->toBe('/assets/report.pdf');

    $log->shouldHaveReceived('warning')->once()->withArgs(static fn (string $message, array $context): bool => $context === ['reference' => 'statamic://entry::gone', 'block_heading' => 'Graduate education at a glance']);
});

it('looks for the add-on views after the host views', function (): void {
    $finder = View::getFinder();
    if (! $finder instanceof FileViewFinder) {
        throw new RuntimeException('The view finder does not read directories.');
    }

    // Each path resolved, so the add-on's relative path compares with the configured ones
    $paths = array_values(array_map(static fn (string $path): string => (string) realpath($path), $finder->getPaths()));
    $addon = (string) realpath(__DIR__.'/../../resources/views');
    $host = array_values(array_filter(array_map(static fn (mixed $path): string => is_string($path) ? (string) realpath($path) : '', (array) config('view.paths'))));
    $last = -1;
    foreach ($host as $path) {
        $last = max($last, (int) array_search($path, $paths, true));
    }

    expect($host)->not->toBe([])
        ->and($paths)->toContain($addon, ...$host)
        ->and(array_search($addon, $paths, true))->toBeGreaterThan($last);
});

it('lets a view of the same name in the host override the add-on view', function (): void {
    // Put a host view of the same name in a directory of this test's own
    $directory = sys_get_temp_dir().'/infographic-host-'.uniqid('', true);
    mkdir($directory.'/page_builder', 0o777, true);
    file_put_contents($directory.'/page_builder/_uamsweb_block_infographic.antlers.html', '<p class="host-copy">{{ block_heading }}</p>');
    $finder = View::getFinder();
    if (! $finder instanceof FileViewFinder) {
        throw new RuntimeException('The view finder does not read directories.');
    }

    $finder->prependLocation($directory);

    try {
        expect(trim(renderBlock(loadFixture('basic'))))->toBe('<p class="host-copy">Graduate education at a glance</p>');
    } finally {
        unlink($directory.'/page_builder/_uamsweb_block_infographic.antlers.html');
        rmdir($directory.'/page_builder');
        rmdir($directory);
    }
});

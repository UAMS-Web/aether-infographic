<?php

declare(strict_types=1);

/**
 * Render the block to static HTML pages for the browser check (`tests/Browser/check.mjs`).
 *
 * Not part of `composer test`: the `Browser` directory is in no suite, so it
 * runs only when named, through `composer render:browser`. Each page links the
 * add-on's stylesheet by file URL. Without a theme stylesheet, a small stand-in
 * gives the page builder's `bg-white`, `bg-gray` and `bg-auto` classes the UAMS
 * 2020 theme's colors, Auto taking the gray (the harder case for contrast); with
 * `THEME_CSS` set to the host theme's built stylesheet, that is linked instead.
 *
 * Pages go to `build/browser-pages`, which `check.mjs` reads; pages already there
 * are removed first, so the check never reads one left by an earlier run.
 *
 * @command  composer render:browser
 */

/**
 * A file URL for a local path, valid on Windows (`C:\dir`) as well as macOS and Linux.
 *
 * @param  string  $path  An absolute path.
 * @return string The URL.
 */
function browserFileUrl(string $path): string
{
    $path = str_replace('\\', '/', $path);
    $encoded = str_replace('%3A', ':', implode('/', array_map(rawurlencode(...), explode('/', $path))));

    return 'file://'.(str_starts_with($path, '/') ? '' : '/').$encoded;
}

/**
 * One page holding one rendered block.
 *
 * @param  string  $title  The page title.
 * @param  string  $block  The block's markup.
 * @param  string  $wrapperClass  A class for the element around the block, for a planted failure.
 * @return string The page.
 */
function browserPage(string $title, string $block, string $wrapperClass = ''): string
{
    $theme = getenv('THEME_CSS');
    $themePath = is_string($theme) && $theme !== '' ? realpath($theme) : null;
    if ($themePath === false) {
        throw new RuntimeException('THEME_CSS names '.$theme.', which cannot be read.');
    }

    $head = is_string($themePath)
        ? '<link rel="stylesheet" href="'.htmlspecialchars(browserFileUrl($themePath), ENT_QUOTES).'">'
        : '<style>body{margin:0;font-family:sans-serif}.bg-white{background:#fff}.bg-gray,.bg-auto{background:#faf8f9}.uams-module{padding:2rem 0}.container-fluid{padding:0 1rem}</style>';
    $stylesheet = (string) realpath(__DIR__.'/../../resources/css/infographic.css');

    return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        .'<title>'.htmlspecialchars($title, ENT_QUOTES).'</title>'.$head
        .'<link rel="stylesheet" href="'.htmlspecialchars(browserFileUrl($stylesheet), ENT_QUOTES).'">'
        .'<style>.planted-low-contrast .uamsweb-infographic__label{color:#c8c8c8}</style></head>'
        .'<body><main class="'.htmlspecialchars($wrapperClass, ENT_QUOTES).'">'.$block.'</main></body></html>';
}

it('renders every fixture and tile count to a page', function (): void {
    // Start from an empty output directory
    $out = __DIR__.'/../../build/browser-pages';
    if (! is_dir($out)) {
        mkdir($out, 0777, true);
    }

    foreach (glob($out.'/*.html') ?: [] as $stale) {
        unlink($stale);
    }

    $count = 0;
    $blocks = [];

    // Each fixture on each background at the Wide width, and on white at the Content width
    foreach (glob(__DIR__.'/../Fixtures/*.json') ?: [] as $file) {
        $name = basename($file, '.json');
        $saved = loadFixture($name);
        $planted = $name === 'low-contrast' ? 'planted-low-contrast' : '';

        foreach (['bg-white', 'bg-gray', 'bg-auto'] as $background) {
            $block = renderBlock(['background_color' => $background, 'content_width' => 'wide'] + $saved);
            $blocks[$name.'--'.$background] = $block;
            file_put_contents($out.'/'.$name.'--'.$background.'.html', browserPage($name.' '.$background, $block, $planted));
            $count++;
        }

        $block = renderBlock(['background_color' => 'bg-white', 'content_width' => 'content'] + $saved);
        $blocks[$name.'--content'] = $block;
        file_put_contents($out.'/'.$name.'--content.html', browserPage($name.' content', $block, $planted));
        $count++;
    }

    // The basic block with the link under the numbers, so the page builder's button is checked too
    $block = renderBlock([
        'background_color' => 'bg-gray',
        'content_width' => 'wide',
        'more_query' => true,
        'more_heading' => 'See every program',
        'more_button_text' => 'All programs',
        'more_button_url' => 'https://www.uams.edu/programs/',
    ] + loadFixture('basic'));
    $blocks['more-link'] = $block;
    file_put_contents($out.'/more-link--bg-gray.html', browserPage('more link', $block));
    $count++;

    // One page per tile count, 2 to 8, at each width, whose rows the check reads
    foreach (['wide', 'content'] as $width) {
        for ($tiles = 2; $tiles <= 8; $tiles++) {
            $block = renderBlock([
                'block_heading' => $tiles.' tiles',
                'tiles' => array_map(static fn (int $i): array => ['value' => '$'.$i.'.5 million', 'label' => 'in research funding'], range(1, $tiles)),
                'source_text' => 'UAMS',
                'as_of' => '2026-12-11',
                'background_color' => 'bg-white',
                'content_width' => $width,
            ]);
            $blocks['tiles-'.$tiles.'--'.$width] = $block;
            file_put_contents($out.'/tiles-'.$tiles.'--'.$width.'.html', browserPage($tiles.' tiles '.$width, $block));
            $count++;
        }
    }

    // Expect every page written, each block rendered as the page builder's section
    $pages = glob($out.'/*.html') ?: [];
    $empty = array_keys(array_filter($blocks, static fn (string $block): bool => ! str_contains($block, 'class="uams-module')));
    expect($pages)->toHaveCount($count)
        ->and($count)->toBeGreaterThan(7)
        ->and($empty)->toBe([]);
});

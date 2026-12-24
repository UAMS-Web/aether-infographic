<?php

declare(strict_types=1);

/**
 * The block's front-end stylesheet and view: scoped, static and visible in forced colors.
 *
 * @command  vendor/bin/pest tests/Unit/StylesheetTest.php
 */

/**
 * The stylesheet with its comments removed.
 *
 * @return string The rules.
 */
function stylesheetRules(): string
{
    return (string) preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents(__DIR__.'/../../resources/css/infographic.css'));
}

it('uses no animation or transition', function (): void {
    // Expect none of the properties that move anything
    expect(stylesheetRules())->not->toMatch('/\b(animation|transition|@keyframes)\b/i');
});

it('ships no front-end script in the block view', function (): void {
    // Read the view the page builder renders
    $view = (string) file_get_contents(__DIR__.'/../../resources/views/page_builder/_uamsweb_block_infographic.antlers.html');

    // Expect no script element and no inline event handler
    expect($view)->not->toMatch('/<script\b/i')
        ->and($view)->not->toMatch('/\son[a-z]+\s*=/i');
});

it('scopes every rule under the block class', function (): void {
    // Collect each rule's selectors: text before a brace that follows the start, a brace or a semicolon, so an at-rule's own condition is skipped
    preg_match_all('/(?:^|(?<=[{};]))\s*([^{}@;]+)\{/', stylesheetRules(), $matches);
    $selectors = array_map(trim(...), explode(',', implode(',', $matches[1])));

    // Expect each selector to name the block class
    expect(array_filter($selectors, static fn (string $selector): bool => ! str_contains($selector, '.uamsweb-infographic')))->toBe([]);
});

it('draws the bars in the system text color under forced colors', function (): void {
    // Expect the forced-colors block to set the bar to CanvasText
    expect(stylesheetRules())->toMatch('/@media \(forced-colors: active\)\s*\{[^@]*\.uamsweb-infographic__bar\s*\{[^}]*background:\s*CanvasText/');
});

<?php

/**
 * UAMSWeb\Aether\Infographic\InlineHtml: the inline markup an intro or a tile's detail keeps.
 *
 * Ported from `UAMS-Web/uamswp-infographic` at `f29c8bb`.
 *
 * @see src/InlineHtml.php
 */

declare(strict_types=1);

use UAMSWeb\Aether\Infographic\InlineHtml;

it('keeps strong, em and web links', function (): void {
    expect(InlineHtml::clean('A <strong>bold</strong> and <em>quiet</em> <a href="https://www.uams.edu/">link</a>.'))
        ->toBe('A <strong>bold</strong> and <em>quiet</em> <a href="https://www.uams.edu/">link</a>.');
});

it('keeps root-relative, fragment and mailto links', function (): void {
    expect(InlineHtml::clean('<a href="/about/">a</a> <a href="#top">b</a> <a href="mailto:web@uams.edu">c</a>'))
        ->toBe('<a href="/about/">a</a> <a href="#top">b</a> <a href="mailto:web@uams.edu">c</a>');
});

it('unwraps a link whose target is not allowed, keeping its text', function (string $href): void {
    expect(InlineHtml::clean('<a href="'.$href.'">text</a>'))->toBe('text');
})->with(['javascript:alert(1)', 'JaVaScRiPt:alert(1)', 'data:text/html,x', '//evil.example/', '/\\evil.example/', 'https://uams.edu\\@evil.example/', 'java script:alert(1)', 'javascript&colon;alert(1)', 'java&Tab;script:alert(1)', 'javascript&#58;alert(1)', '']);

it('removes every attribute but a link target', function (): void {
    expect(InlineHtml::clean('<a href="https://x.example/" onclick="alert(1)" style="color:red">x</a> <em onmouseover="alert(2)">y</em>'))
        ->toBe('<a href="https://x.example/">x</a> <em>y</em>');
});

it('drops script and style with their content, and unwraps other tags', function (): void {
    expect(InlineHtml::clean('<p>Hi <script>alert(1)</script><style>p{}</style><span class="x">there</span><img src=x onerror=alert(2)></p>'))
        ->toBe('Hi there');
});

it('escapes text, including quotes and angle brackets', function (): void {
    expect(InlineHtml::clean('5 < 6 & "quotes"'))->toBe('5 &lt; 6 &amp; &quot;quotes&quot;');
});

it('keeps every word after a bare less-than sign', function (): void {
    expect(InlineHtml::clean('a < b and c <= d, 3<4'))->toBe('a &lt; b and c &lt;= d, 3&lt;4');
});

it('keeps non-ASCII text intact', function (): void {
    expect(InlineHtml::clean("Caf\u{e9} \u{2018}quoted\u{2019}"))->toBe("Caf\u{e9} \u{2018}quoted\u{2019}");
});

it('returns an empty string for empty input', function (): void {
    expect(InlineHtml::clean('   '))->toBe('');
});

it('closes what is left open, and matches tags whatever their case', function (): void {
    expect(InlineHtml::clean('<STRONG>bold</Strong> and <em>open'))->toBe('<strong>bold</strong> and <em>open</em>')
        ->and(InlineHtml::clean('<strong><em>both</em>'))->toBe('<strong><em>both</em></strong>')
        ->and(InlineHtml::clean('a <strong>b <em>c'))->toBe('a <strong>b <em>c</em></strong>');
});

it('closes the nearest open element of a name, not an outer one', function (): void {
    expect(InlineHtml::clean('<strong>a<em>b<strong>c</strong>d</em>e</strong>f'))
        ->toBe('<strong>a<em>b<strong>c</strong>d</em>e</strong>f');
});

it('closes the elements opened inside one that closes first', function (): void {
    expect(InlineHtml::clean('<strong><em>x</strong>y</em>'))->toBe('<strong><em>x</em></strong>y');
});

it('ignores a closing tag with nothing to close', function (): void {
    expect(InlineHtml::clean('</em>x<strong>y</a>z</strong>'))->toBe('x<strong>yz</strong>');
});

it('drops an empty strong or em', function (): void {
    expect(InlineHtml::clean('<em></em>x<strong></strong>'))->toBe('x');
});

it('drops comments and declarations', function (): void {
    expect(InlineHtml::clean('a<!-- note -->b<!DOCTYPE html>c<?php x ?>d<!-- open'))->toBe('abcd');
});

it('drops the content of elements that never show their text', function (string $tag): void {
    expect(InlineHtml::clean('a<'.$tag.'>hidden</'.$tag.'>b'))->toBe('ab');
})->with(['script', 'style', 'template', 'noscript', 'iframe', 'object']);

it('decodes entities once and escapes them again', function (): void {
    expect(InlineHtml::clean('AT&amp;T said &quot;hi&quot; &apos;there&apos;'))->toBe('AT&amp;T said &quot;hi&quot; &apos;there&apos;');
});

it('reads a link target in double, single or no quotes, decoded and escaped once', function (string $tag, string $expected): void {
    expect(InlineHtml::clean($tag.'x</a>'))->toBe($expected);
})->with([
    'double quotes' => ['<a href="/about/">', '<a href="/about/">x</a>'],
    'single quotes' => ["<a href='/about/'>", '<a href="/about/">x</a>'],
    'no quotes' => ['<a href=/about/>', '<a href="/about/">x</a>'],
    'an entity in it' => ['<a href="https://x.example/?a=1&amp;b=2">', '<a href="https://x.example/?a=1&amp;b=2">x</a>'],
    'an apostrophe entity' => ['<a href="/a&apos;b">', '<a href="/a&apos;b">x</a>'],
    'a quote inside single quotes' => ["<a href='https://x.example/\"x'>", '<a href="https://x.example/&quot;x">x</a>'],
    'spaces around it' => ['<a href=" /about/ ">', '<a href="/about/">x</a>'],
    'no trailing slash' => ['<a href="/about">', '<a href="/about">x</a>'],
    'plain http' => ['<a href="http://www.uams.edu/">', '<a href="http://www.uams.edu/">x</a>'],
    'an upper-case scheme' => ['<a href="HTTPS://www.uams.edu/">', '<a href="HTTPS://www.uams.edu/">x</a>'],
    'another attribute first' => ['<a title="t" href="/about/">', '<a href="/about/">x</a>'],
    'no href' => ['<a name="top">', 'x'],
    'a data-href only' => ['<a data-href="/about/">', 'x'],
]);

it('keeps the text around a byte that is not valid UTF-8', function (): void {
    expect(InlineHtml::clean("A <em>b</em> c\xff d"))->toBe("A <em>b</em> c\xEF\xBF\xBD d");
});

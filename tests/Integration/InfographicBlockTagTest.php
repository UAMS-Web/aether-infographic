<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Log;
use Statamic\Facades\Data;
use UAMSWeb\Aether\Infographic\Tags\InfographicBlock;

/**
 * The `uamsweb_infographic` tag's own steps: the link label, and links to entries and assets.
 *
 * @command  vendor/bin/pest tests/Integration/InfographicBlockTagTest.php
 */

/**
 * An item `Data::find` returns, with the address given.
 *
 * @param  string|null  $url  The item's address, or null for an item with none.
 * @return object The item.
 */
function linkTarget(?string $url): object
{
    return new readonly class($url)
    {
        public function __construct(private ?string $address) {}

        public function url(): ?string
        {
            return $this->address;
        }
    };
}

it('labels the link under the numbers for screen readers', function (array $data, string $heading, ?string $label): void {
    expect(InfographicBlock::moreLabel($data, $heading))->toBe($label);
})->with([
    'no button text' => [['more_button_link_description' => 'more'], 'Heading', null],
    'button text of spaces' => [['more_button_text' => '  ', 'more_button_link_description' => 'more'], 'Heading', null],
    'button text that is not text' => [['more_button_text' => ['Read'], 'more_button_link_description' => 'more'], 'Heading', null],
    'extra words, each trimmed' => [['more_button_text' => ' Read ', 'more_button_link_description' => ' on research '], 'Heading', 'Read on research'],
    'no extra words' => [['more_button_text' => 'Read'], ' Heading ', 'Read, Heading'],
    'extra words that are not text' => [['more_button_text' => 'Read', 'more_button_link_description' => ['more']], 'Heading', 'Read, Heading'],
    'extra words of spaces' => [['more_button_text' => 'Read', 'more_button_link_description' => '  '], 'Heading', 'Read, Heading'],
    'no heading either' => [['more_button_text' => 'Read'], '  ', 'Read'],
]);

it('reads no heading when the block has none', function (): void {
    $tag = app(InfographicBlock::class);
    $tag->setContext(['more_button_text' => 'Read', 'block_heading' => ['not text']]);
    $tag->setParameters([]);

    expect($tag->index()['more_label'] ?? null)->toBe('Read');
});

it('points each link at its item, keeping what follows the reference', function (): void {
    Data::shouldReceive('find')->with('entry::abc')->andReturn(linkTarget('/programs'));
    Data::shouldReceive('find')->with('asset::main::a.pdf')->andReturn(linkTarget('/assets/a.pdf'));

    expect(InfographicBlock::resolveLinks('<a href="statamic://entry::abc#top">x</a> (statamic://asset::main::a.pdf?v=2)', 'H'))
        ->toBe('<a href="/programs#top">x</a> (/assets/a.pdf?v=2)');
});

it('gives a link with no item, or an item with no address, an empty address', function (): void {
    Data::shouldReceive('find')->with('entry::gone')->andReturn(null);
    Data::shouldReceive('find')->with('asset::private::a.pdf')->andReturn(linkTarget(null));
    Log::spy();

    expect(InfographicBlock::resolveLinks('<a href="statamic://entry::gone#top">x</a> <a href="statamic://asset::private::a.pdf">y</a> (statamic://entry::gone)', 'H'))
        ->toBe('<a href="">x</a> <a href="">y</a> ()');
});

it('passes through what holds no link', function (mixed $value): void {
    expect(InfographicBlock::resolveLinks($value, 'H'))->toBe($value);
})->with([
    'no reference' => ['<a href="/programs">x</a>'],
    'not text' => [['statamic://entry::abc']],
    'nothing' => [null],
]);

it('logs each missing link once per request, per link and heading', function (): void {
    Data::shouldReceive('find')->andReturn(null);
    $log = Log::spy();

    // Two links under one heading, one of them again under another, and the first again
    InfographicBlock::resolveLinks('<a href="statamic://entry::one">x</a> <a href="statamic://entry::two">y</a>', 'First');
    InfographicBlock::resolveLinks('<a href="statamic://entry::one">x</a>', 'Second');
    InfographicBlock::resolveLinks('<a href="statamic://entry::one">x</a>', 'First');

    $logged = [];
    $log->shouldHaveReceived('warning')->withArgs(static function (string $message, array $context) use (&$logged): bool {
        $logged[] = $context;

        return true;
    });

    expect($logged)->toBe([
        ['reference' => 'statamic://entry::one', 'block_heading' => 'First'],
        ['reference' => 'statamic://entry::two', 'block_heading' => 'First'],
        ['reference' => 'statamic://entry::one', 'block_heading' => 'Second'],
    ]);
});

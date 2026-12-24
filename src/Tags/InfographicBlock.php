<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic\Tags;

use Illuminate\Support\Facades\Log;
use Spatie\Blink\Blink as SpatieBlink;
use Statamic\Facades\Blink;
use Statamic\Facades\Data;
use Statamic\Fields\Value;
use Statamic\Tags\Tags;
use UAMSWeb\Aether\Infographic\Normalizer;
use UAMSWeb\Aether\Infographic\Renderer;

/**
 * The `{{ uamsweb_infographic }}` pair the block's view wraps itself in.
 *
 * It reads the block's saved values from the view's context, resolves links
 * to entries and assets in the intro and tile details, and hands the view
 * what the renderer works out: the formatted numbers, bar widths, row order,
 * dates and source lines, and the link label for screen readers.
 */
final class InfographicBlock extends Tags
{
    /**
     * The tag's handle in Antlers.
     *
     * @var string
     */
    protected static $handle = 'uamsweb_infographic';

    /**
     * Statamic's form of a link to an entry or asset in saved HTML: `statamic://entry::<id>`, kept inside quotes or parentheses.
     *
     * The same pattern as Statamic's own `ResolvesStatamicUrls`, so a link resolves here exactly as Bard resolves it.
     */
    private const string REFERENCE = '/([("])statamic:\/\/([^()"?#]*)([^()"]*)([)"])/im';

    /**
     * The block's view values, for the tag's contents.
     *
     * @return array<string, mixed> The renderer's values, the screen reader label of the link under the numbers, and the content width.
     */
    public function index(): array
    {
        // Read the saved values, then point links to entries and assets at their URLs
        $data = self::saved($this->context->all());
        $heading = is_string($data['block_heading'] ?? null) ? $data['block_heading'] : '';
        $data['intro'] = self::resolveLinks($data['intro'] ?? null, $heading);

        if (is_array($data['tiles'] ?? null)) {
            foreach ($data['tiles'] as $index => $tile) {
                if (is_array($tile)) {
                    $tile['detail'] = self::resolveLinks($tile['detail'] ?? null, $heading);
                    $data['tiles'][$index] = $tile;
                }
            }
        }

        // Check the block and work out everything the view prints
        $view = Renderer::view(Normalizer::fromBlock($data)['infographic']);

        // Screen readers hear the button's visible text, then its extra words or else the block's heading
        $view['more_label'] = self::moreLabel($data, $heading);

        // How far the tiles and charts reach: wide unless the block asks for the content width
        $view['content_width'] = ($data['content_width'] ?? null) === 'content' ? 'content' : 'wide';

        return $view;
    }

    /**
     * The screen reader label of the link under the numbers.
     *
     * The page builder's own fallback names the heading twice inside this tag,
     * where `heading` is the block's heading too, so the label is always given.
     *
     * @param  array<array-key, mixed>  $data  The block's saved values.
     * @param  string  $heading  The block's heading.
     * @return string|null The button text and its extra words, or the button text and the heading; null with no button text.
     */
    public static function moreLabel(array $data, string $heading): ?string
    {
        $text = is_string($data['more_button_text'] ?? null) ? trim($data['more_button_text']) : '';
        $words = is_string($data['more_button_link_description'] ?? null) ? trim($data['more_button_link_description']) : '';

        if ($text === '') {
            return null;
        }

        if ($words !== '') {
            return $text.' '.$words;
        }

        return trim($heading) === '' ? $text : $text.', '.trim($heading);
    }

    /**
     * The block's values as saved, unwrapping what the page builder augmented.
     *
     * @param  array<array-key, mixed>  $context  The view's context.
     * @return array<array-key, mixed> The same keys, with each field's saved value.
     */
    public static function saved(array $context): array
    {
        return array_map(static fn (mixed $value): mixed => $value instanceof Value ? $value->raw() : $value, $context);
    }

    /**
     * Saved HTML with each `statamic://` link pointed at the entry or asset it names.
     *
     * A link whose entry or asset no longer exists, or has no web address (an
     * entry in a collection without a route, an asset in a private container),
     * gets an empty address, which the inline cleaner then removes, keeping its
     * text. Unlike Bard, a fragment after such a link is dropped with it. The miss
     * is logged once per request with the reference and the block's heading, so
     * an editor can be told without a warning on every render of a busy page.
     *
     * @param  mixed  $html  The saved HTML, or anything else to pass through.
     * @param  string  $heading  The block's heading, for the log.
     * @return mixed The HTML with links resolved, or the value as given when it is not a string.
     */
    public static function resolveLinks(mixed $html, string $heading): mixed
    {
        if (! is_string($html) || ! str_contains($html, 'statamic://')) {
            return $html;
        }

        return preg_replace_callback(self::REFERENCE, static function (array $match) use ($heading): string {
            $item = Data::find($match[2]);
            $url = is_object($item) && method_exists($item, 'url') ? $item->url() : null;

            if (is_string($url)) {
                return $match[1].$url.$match[3].$match[4];
            }

            // Log each missing link once per request, in a store of the tag's own
            $reference = 'statamic://'.$match[2];
            $key = json_encode([$reference, $heading], JSON_THROW_ON_ERROR);
            /** @var SpatieBlink $misses Statamic's `store()` returns Spatie's store, untyped. */
            $misses = Blink::store(self::class);
            if (! $misses->has($key)) {
                $misses->put($key);
                Log::warning('An Infographic block links to an entry or asset that no longer exists or has no web address; the link is shown as plain text.', [
                    'reference' => $reference,
                    'block_heading' => $heading,
                ]);
            }

            // An empty address, which the inline cleaner removes, keeping the link's text
            return $match[1].$match[4];
        }, $html);
    }
}

<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic\Model;

/**
 * Where numbers come from, and the date they were true: the block's, or one tile's or chart's own.
 */
final readonly class Source
{
    /**
     * @param  string  $text  The source's name, or "" when none was given.
     * @param  string  $url  An http or https link for the name, or "".
     * @param  string  $asOf  The date as YYYY-MM-DD or YYYY-MM, or "" when none was given or it did not parse.
     */
    public function __construct(
        public string $text,
        public string $url,
        public string $asOf,
    ) {}

    /**
     * This source as one item's own, read over the block's.
     *
     * A source with a name stands alone: the block's date is never paired with
     * it, even when its own date is missing. One with no name takes the
     * block's name and link and keeps its own date.
     *
     * @param  self  $shared  The block's source.
     * @return self The source to print under the item.
     */
    public function over(self $shared): self
    {
        return $this->text !== '' ? $this : new self($shared->text, $shared->url, $this->asOf);
    }
}

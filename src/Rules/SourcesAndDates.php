<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Infographic\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Translation\PotentiallyTranslatedString;
use UAMSWeb\Aether\Infographic\Model\Warning;
use UAMSWeb\Aether\Infographic\Normalizer;

/**
 * Refuses an Infographic block until every number it shows has a source and an as-of date, its own or the block's.
 *
 * It runs on the block's Source field and reads the whole block, through the
 * same Normalizer that renders it, so the rule and the rendered source line
 * cannot disagree. It refuses on the Normalizer's warnings for a missing or
 * unreadable source or date, and for a block with exactly one tile. An item's
 * own source fields reach it only while the item's "Different source or date"
 * toggle is on, since the Control Panel leaves hidden fields out when it saves.
 */
final class SourcesAndDates implements DataAwareRule, ValidationRule
{
    /**
     * Run while the Source field is empty too: an empty block source is one of the cases the rule judges.
     *
     * Laravel reads this property from the rule.
     *
     * @var bool
     */
    // A property default holds no executable line, so coverage reports its one mutant as uncovered,
    // although every refusal of an empty Source in tests/Integration/SourcesAndDatesTest.php fails when it is false.
    // @pest-mutate-ignore: TrueToFalse
    public $implicit = true;

    /**
     * Everything being validated, which holds the block.
     *
     * @var array<array-key, mixed>
     */
    private array $data = [];

    /**
     * Keep the data being validated, to read the block the Source field belongs to.
     *
     * @param  array<array-key, mixed>  $data  Everything being validated.
     * @return $this
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    /**
     * Fail once for each source or date a number lacks or cannot show, and for a block with one tile, naming the block and the tile or chart.
     *
     * @param  string  $attribute  The Source field's path, such as `page_builder.0.source_text`.
     * @param  mixed  $value  The Source field's value, read again with the rest of the block.
     * @param  Closure(string, string|null=): PotentiallyTranslatedString  $fail  Adds a message.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // The block is what holds the Source field: the data itself when the fieldset is validated alone
        $block = Arr::wrap(str_contains($attribute, '.') ? Arr::get($this->data, Str::beforeLast($attribute, '.')) : $this->data);

        // Check the block as it would render, within the configured limits, naming it by its heading as rendered
        $result = Normalizer::fromBlock($block);
        $heading = $result['infographic']->heading;
        $name = $heading === '' ? __('aether-infographic::validation.untitled') : '"'.$heading.'"';

        foreach ($result['warnings'] as $warning) {
            // A block date nothing shows is reported to the editor elsewhere, and never refuses a save
            $key = $warning->code === Warning::DATE_INVALID && ! $result['infographic']->usesBlockDate() ? null : self::messageKey($warning->code);
            if ($key !== null) {
                // An item's warning names the tile or chart first; the others name only the block
                $replace = str_starts_with($warning->code, 'item_') ? ['block' => $name, 'item' => implode(', ', $warning->args)] : ['block' => $name];
                $fail('aether-infographic::validation.'.$key)->translate($replace);
            }
        }
    }

    /**
     * The message for a warning that refuses a save, under `aether-infographic::validation`.
     *
     * @param  string  $code  A warning code.
     * @return string|null The message key, or null for a warning that does not refuse a save.
     */
    private static function messageKey(string $code): ?string
    {
        return match ($code) {
            Warning::SOURCE_MISSING => 'source_missing',
            Warning::DATE_MISSING => 'date_missing',
            Warning::DATE_INVALID => 'date_invalid',
            Warning::ITEM_DATE_MISSING => 'item_date_missing',
            Warning::ITEM_DATE_INVALID => 'item_date_invalid',
            Warning::ONE_TILE => 'one_tile',
            default => null,
        };
    }
}

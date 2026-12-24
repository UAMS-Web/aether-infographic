One entry per symptom, as you meet it: the message or behavior, its cause, and the fix.

**For editors**

- [Infographic is not in the page builder's list of blocks](#infographic-is-not-in-the-page-builders-list-of-blocks)
- [The entry is not saved, and the block's Source field shows a message](#the-entry-is-not-saved-and-the-blocks-source-field-shows-a-message)
- [A tile, chart or row is missing from the page](#a-tile-chart-or-row-is-missing-from-the-page)
- [The block is missing from the page](#the-block-is-missing-from-the-page)
- [A tile number has no comma](#a-tile-number-has-no-comma)

**For developers**

- [The block shows with no layout or colors](#the-block-shows-with-no-layout-or-colors)
- [A link in the intro or a tile's detail shows as plain text](#a-link-in-the-intro-or-a-tiles-detail-shows-as-plain-text)
- [Fixed](#fixed)

## Infographic is not in the page builder's list of blocks

Adding a block to the page builder offers no **Infographic** in the **Interactive** group.

**Cause:** the add-on is not installed on the site, or the site turns the block off by listing `uamsweb_block_infographic` in the page builder's `blocks.disabled` configuration.

**Fix:** install the add-on ([Installation (README)](https://github.com/UAMS-Web/aether-infographic#installation)), or remove `uamsweb_block_infographic` from `blocks.disabled`.

## The entry is not saved, and the block's Source field shows a message

The entry is not saved, and under the Infographic block's **Source** field the Control Panel shows one or more of:

```text
Add a source for the numbers in "<heading>", or give each tile and chart its own.
Add an As Of date for the numbers in "<heading>", or give each tile and chart its own.
The As Of date of "<heading>" is not a date. Use YYYY-MM-DD, or YYYY-MM for a whole month.
"<tile or chart>" in "<heading>" has its own source, so it needs its own As Of date too: the block's date is never shown with another source.
The As Of date of "<tile or chart>" in "<heading>" is not a date. Use YYYY-MM-DD, or YYYY-MM for a whole month.
"<heading>" has one tile. Add a second tile or remove it.
```

A block with no heading is named "an Infographic block with no heading" instead, capitalized at the start of the one-tile message. A tile is named by its label and a chart by its title.

**Cause:** every number must have a source and the date it was true, its own or the block's, and tiles are made to sit side by side, so the block refuses the save until the source and date are set and there is not just one tile. [Block settings](Block-settings.md#sources-and-dates-on-save) lists each case.

**Fix:** fill in the block's **Source** and **As Of**. When the message names a tile or chart, fill in its own **As Of** under **Different source or date**, or turn that toggle off to use the block's. Type dates as `2026-12-11`, or `2026-12` for a whole month. For the tile count, add a second tile with a value and a label, or remove the only one.

## A tile, chart or row is missing from the page

The entry saved, but a tile, a chart or a chart row does not appear on the page.

**Cause:** the block leaves out what it cannot show. From the Control Panel, that is a row whose value is not a number of 0 or more (`12%` and `about 40` are not numbers), a chart left with fewer than 2 usable rows, and anything past the configured limits (8 tiles, 3 charts and 12 rows by default). Content saved another way, such as an import, can also leave out a tile with no value or no label, a chart with no title, or a row with no label.

**Fix:** fill in the missing field, or type the row's number in **Value** and its wording in **Show Instead**. [Block settings](Block-settings.md#what-the-block-does-with-a-value-it-cannot-use) lists each case.

## The block is missing from the page

The block is in the page builder, but nothing of it appears on the page.

**Cause:** the block has no **Heading**, which only content saved without the Control Panel can have: the Control Panel asks for a heading before it saves. A block with no heading prints nothing. A block that is switched off in the page builder is not shown either.

**Fix:** open the entry, type a heading and save, or switch the block on. To keep it off the screen, turn on **Hide the heading visually?**; screen readers still read it.

## A tile number has no comma

A tile shows `1652`, where a chart row would show `1,652`.

**Cause:** a tile's **Value** is shown exactly as typed, so that values such as "No. 1" and "$2.7 million" stay as written. Only chart values are formatted.

**Fix:** type the tile's value as it should read: `1,652`. See [Writing numbers in AP style](Writing-numbers-in-AP-style.md#what-you-type-yourself).

## The block shows with no layout or colors

The block's tiles run down the page as a plain list and its bars do not show.

**Cause:** the block's stylesheet is not published or not linked. The add-on ships it as a file the host publishes and its layout links; the page builder does not load it.

**Fix:** publish it with `php artisan vendor:publish --tag=aether-infographic` (`statamic:install` also publishes it after a `composer update`), and link `/vendor/aether-infographic/css/infographic.css` from the site's layout. [Block settings](Block-settings.md#the-blocks-stylesheet) has the tag.

## A link in the intro or a tile's detail shows as plain text

A link made with the link picker shows as its text alone, and the log holds:

```text
local.WARNING: An Infographic block links to an entry or asset that no longer exists or has no web address; the link is shown as plain text. {"reference":"statamic://entry::<id>","block_heading":"<heading>"}
```

**Cause:** the entry or asset the link points at was deleted, or has no web address: an entry in a collection without a route, or an asset in a private container. The warning is logged once per request for each link and block heading.

**Fix:** pick the link again in the intro or detail, or give the collection a route or the asset a public container.

## Fixed

Problems fixed in a release stay here, with the release that fixed them, instead of being deleted. None yet.

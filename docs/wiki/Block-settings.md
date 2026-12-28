Every setting of the Infographic block: the add-on's configuration, each field's handle, values and default, what the block does with a value it cannot use, and the stylesheet. [Using the block](Using-the-block.md) walks through the same fields in the order an editor meets them.

## Configuration

`config/aether-infographic.php` sets how much one block holds. Publish it with `php artisan vendor:publish --tag=aether-infographic-config`. A value that is missing or outside its range is read as the default.

| Key | Values | Default | Effect |
| --- | --- | --- | --- |
| `limits.tiles` | A whole number of 1 or more | `8` | The most tiles a block shows, and the most the Control Panel accepts. |
| `limits.charts` | A whole number of 1 or more | `3` | The most bar charts a block shows, and the most the Control Panel accepts. |
| `limits.rows` | A whole number of 2 or more | `12` | The most rows a chart shows, and the most the Control Panel accepts. |
| `limits.heading_levels.min` | 2 to 6, no more than `max` | `2` | The lowest heading level offered, and the level used for any other. |
| `limits.heading_levels.max` | 2 to 6, no less than `min` | `5` | The highest heading level offered. |

The two heading levels are read together: unless both are valid, the default range of 2 to 5 is used.

### Example

```php
// config/aether-infographic.php
return [
    'limits' => [
        'tiles' => 6,
        'charts' => 2,
        'rows' => 10,
        'heading_levels' => ['min' => 2, 'max' => 4],
    ],
];
```

## The block in the page builder

The add-on registers the block with the page builder's `BlockRegistry` as `uamsweb_block_infographic`, listed as **Infographic** in the **Interactive** group, with its fields in the fieldset `aether-infographic::uamsweb_block_infographic`. The block is listed only where the add-on is installed. To turn it off on a site that has the add-on, add `uamsweb_block_infographic` to the page builder's `blocks.disabled` config list.

## The block's view

The block renders through `page_builder/_uamsweb_block_infographic.antlers.html`, the name the page builder looks up for it, with the source line in `page_builder/_uamsweb_block_infographic_source.antlers.html`. The add-on's views folder is the last place a view is looked for, so a view of the same name in the host's `resources/views` replaces the add-on's.

The add-on's `{{ uamsweb_infographic }}` tag checks the block's saved values and works out what the view prints: the formatted numbers, bar widths, row order, AP-style dates and source lines. The view adds the markup and prints the link under the numbers from the block as saved. A block with no heading prints nothing.

### The block's stylesheet

The block's styles are one plain CSS file, `resources/css/infographic.css`, with no build step. `php artisan vendor:publish --tag=aether-infographic` copies it to `public/vendor/aether-infographic/css/infographic.css`, and `statamic:install` does the same after a `composer update`. The site's layout links it:

```html
<link rel="stylesheet" href="/vendor/aether-infographic/css/infographic.css">
```

Every rule is scoped under `.uamsweb-infographic`. The colors are custom properties on that class (`--uamsweb-infographic-cardinal`, `--uamsweb-infographic-text`, `--uamsweb-infographic-muted`, `--uamsweb-infographic-rule`), so a site can override one there. The stylesheet sets no background: the block's Background field is a page builder class (`bg-white`, `bg-gray`, `bg-auto`) the site's theme colors, Auto included. The fonts and the spacing between blocks come from the theme too.

### Links in the intro and tile details

The intro and each tile's detail keep links, bold and italic; any other markup is removed. A link to an entry or an asset, made with the link picker, points at that entry's or asset's address when the page renders. A link whose entry or asset has since been deleted, or has no web address (an entry in a collection without a route, or an asset in a private container), is shown as its text alone, and the add-on logs a warning naming the link and the block's heading, once per request. Other links are kept only when they start with `http://`, `https://`, `mailto:` or `#`, or are a path on the same site starting with a single `/`.

## Block fields

These handles are stable: content saved under them keeps working across releases of the add-on, and a change to one is a breaking change. A handle with a dot is a field inside a grid: `tiles.value` is the `value` field of each tile.

| Handle | Type | Values | Default |
| --- | --- | --- | --- |
| `block_heading` | Text | Text; required | Empty |
| `hide_block_heading` | Toggle | Yes or no | No |
| `heading_level` | Select | `h2` to `h5`, or the configured range | `h2`, or the lowest configured level |
| `intro` | Bard, saved as HTML | One paragraph; links, bold and italic are kept | Empty |
| `tiles` | Grid | Up to the configured number of tiles | None |
| `tiles.value` | Text | Shown exactly as typed; required | Empty |
| `tiles.label` | Text | Required | Empty |
| `tiles.detail` | Bard, saved as HTML | Links, bold and italic are kept | Empty |
| `tiles.different_source` | Toggle | Shows the tile's own source fields | No |
| `tiles.source_text` | Text | The tile's own source | Empty |
| `tiles.source_url` | Text | An `http://` or `https://` address | Empty |
| `tiles.as_of` | Text | `YYYY-MM-DD`, or `YYYY-MM` for a whole month | Empty |
| `charts` | Grid | Up to the configured number of charts | None |
| `charts.title` | Text | Required | Empty |
| `charts.unit` | Select | `number`, `percent` or `dollars` | `number` |
| `charts.sort` | Select | `entered` or `descending` | `entered` |
| `charts.label_heading` | Text | The label column's header for screen readers | Empty, shown as "Item" |
| `charts.value_heading` | Text | The value column's header for screen readers | Empty, shown as "Value" |
| `charts.rows` | Grid | Up to the configured number of rows | None |
| `charts.rows.label` | Text | Required | Empty |
| `charts.rows.value` | Text | A number of 0 or more; commas are allowed | Empty |
| `charts.rows.display` | Text | Shown in place of the formatted value | Empty |
| `charts.different_source` | Toggle | Shows the chart's own source fields | No |
| `charts.source_text` | Text | The chart's own source | Empty |
| `charts.source_url` | Text | An `http://` or `https://` address | Empty |
| `charts.as_of` | Text | `YYYY-MM-DD`, or `YYYY-MM` for a whole month | Empty |
| `source_text` | Text | The block's source | Empty |
| `source_url` | Text | An `http://` or `https://` address | Empty |
| `as_of` | Text | `YYYY-MM-DD`, or `YYYY-MM` for a whole month | Empty |
| `more_query` | Toggle | Shows the link fields | No |
| `more_heading` | Text | The line above the button | Empty |
| `more_button_text` | Text | The button's words | Empty |
| `more_button_url` | Link | An address, an entry or a file | Empty |
| `more_button_target` | Toggle | Opens the link in a new window | No |
| `more_button_link_description` | Text | Words read after the button text by screen readers | Empty, and the block's heading is read after the button text |
| `background_color` | Select | `bg-auto`, `bg-white` or `bg-gray` | `bg-auto` |
| `content_width` | Select | `wide` or `content` | `wide` |

The heading, the background and the link fields come from the page builder's common block fields and the shared footer link fields, so they behave as they do in the other page builder blocks. The Control Panel saves a tile's or chart's own source fields only while its **Different source or date** toggle is on. The block reads those fields whenever they hold a value, so content written another way, such as by an import, uses them whatever the toggle says.

### What the block does with a value it cannot use

The block shows what it can and leaves the rest out of the page. Apart from the required fields, which the Control Panel asks for before it saves, only the cases under [Sources and dates on save](#sources-and-dates-on-save) stop the save, so the rows below for a missing heading, tile value or label, chart title or row label are reached only by content saved another way, such as an import. Nothing left out is shown to visitors, and the Control Panel does not list it.

| Saved | What the page shows |
| --- | --- |
| A tile with no **Value** or no **Label** | Not that tile. |
| More tiles than `limits.tiles` | The first `limits.tiles` tiles. |
| A chart with no **Title** | Not that chart. |
| More charts than `limits.charts` | The first `limits.charts` charts. |
| A row with no **Label**, or a **Value** that is not a number of 0 or more | Not that row. |
| More rows than `limits.rows` | The first `limits.rows` rows. |
| A chart left with fewer than 2 rows | Not that chart. |
| A **Source Link** that is not an `http://` or `https://` web address, or a link with no **Source** name | The source line without the link. |
| An **As Of** date that is not `YYYY-MM-DD` or `YYYY-MM`, where nothing shows it | Nothing: the save is not stopped for a date the source line does not use. |
| A **Heading Level** outside the configured range | The lowest configured level. |
| No **Heading** | Nothing at all: a block with no heading prints nothing. |

A row's **Value** may carry thousands commas (`1,652`). A value with words or a sign in it, such as `12%`, `$40` or `about 40`, is not a number: type the number in **Value** and the wording in **Show Instead**.

### Sources and dates on save

The block refuses to save until every number it shows has a source and an **As Of** date, its own or the block's. The rule runs on the block's **Source** field and checks the block through the same code that renders it, so what it accepts is what the source line shows. It refuses the save, with a message under the block's **Source** field naming the block's heading and, for a tile or chart, its label or title, when:

- the block has no source and a tile or chart uses it (one with no source of its own, or with only its own date), or the block shows nothing yet;
- the block has no **As Of** date and a tile or chart uses it (one with neither a source nor a date of its own), or the block shows nothing yet;
- a tile or chart has its own source and no date of its own (the block's date is never shown with another source);
- an **As Of** date that is shown, the block's or a tile's or chart's, is not a date in the form `YYYY-MM-DD` or `YYYY-MM` (a block date nothing shows does not refuse the save);
- the block has exactly one tile (add a second tile or remove it).

The tile count passes with no tiles, or with two or more. The rule reads what is saved, so a tile's or chart's own source fields count only while its **Different source or date** toggle is on. As with Statamic's own rules, a block that is switched off in the page builder is still checked. The messages are in the add-on's `lang/en/validation.php`, which a host can override by publishing the `aether-infographic-translations` tag.

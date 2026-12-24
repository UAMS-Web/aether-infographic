The block exists so that a unit's numbers reach every visitor. An infographic posted as an image fails WCAG 2.1 success criterion 1.4.5, which asks that "if the technologies being used can achieve the visual presentation, text is used to convey information rather than images of text." This block presents the same numbers as live text and tables.

## What the block does

| WCAG 2.1 | What the block does |
| --- | --- |
| 1.1.1 Non-text content | No images of data. The bars are decoration hidden from screen readers; each row's value is text beside its bar. |
| 1.3.1 Info and relationships | The block is a `section` named by its heading, even when the heading is hidden visually. Tiles are a list. Each chart is a `figure` with a caption and a table: a row header per row, and column headers named in the Control Panel ("Item" and "Value" when left empty). |
| 1.3.2 Meaningful sequence | Each tile reads value, then label, then detail: "62 programs". A tile's or chart's own source is read right after it, so no note has to be matched to its number. |
| 1.4.1 Use of color | Bar length is never the only carrier of a value, and no meaning is given by color. |
| 1.4.3 Contrast | Text is Cardinal #9D2235, #212121 or #5D5B5C, each above 4.5:1 on white and on the theme gray #FAF8F9. |
| 1.4.10 Reflow | At 320 CSS pixels, tiles stack in one column and each chart row puts its label above its bar. The layout follows the block's own width, so it also reflows at the 630px Content width. |
| 1.4.11 Non-text contrast | Bars are Cardinal on white or gray. In forced colors, bars and the tiles' rules draw in the system text color so they stay visible. |
| 1.4.12 Text spacing | With the WCAG text-spacing override applied, nothing is pushed off the page at 320 CSS pixels. |
| 2.4.4 Link purpose | The source link's text is the source's name. The button under the numbers can carry extra words for screen readers, read after its visible text. |
| 2.4.6 Headings and labels | The editor chooses the heading level (Heading 2 to Heading 5, or the site's configured range) to match the page outline. Chart titles are captions, not headings. |

The block uses no JavaScript on the front end and no animation; `tests/Unit/StylesheetTest.php` fails if the stylesheet gains an animation or a transition, or the view gains a script.

## How it was checked

On Dec. 24, 2026, for v0.1.0, `npm run test:browser` ran in Google Chrome 159 on Windows 11, with the block's own stylesheet and a stand-in for the theme's background classes (white `#FFFFFF`, gray `#FAF8F9`, with Auto drawn gray). It rendered the 12 sample blocks in `tests/Fixtures` (basic, percent, dollars, limits, invalid input, month date, empty, long text, hostile input, tiles and charts with their own sources, own sources only, and a planted failure) on White, Gray and Auto and at the Content width, a block with the link under the numbers, and every tile count from 2 to 8 at both widths: 63 pages, each at 1280 and 320 CSS pixels.

- **axe-core 4.14.1** with the WCAG 2.0, 2.1 and 2.2 A and AA rules: no violations. The planted low-contrast label was reported every time, which shows the check can fail.
- **Reflow:** no page scrolls sideways at 320 pixels, with or without the text-spacing override.
- **Tile rows:** 2, 3, 4, 3+2, 3+3, 4+3 and 4+4 at the Wide width, pairs at the Content width, and one per row at 320 pixels, with the last row centered.
- **Forced colors:** with forced colors emulated, every bar that has a width keeps a color that differs from the background behind it. With the stylesheet's forced-colors rules removed, the same check fails on every page with bars.

The check runs by hand for now ([Development guide](https://github.com/UAMS-Web/aether-infographic/blob/main/docs/DEVELOPMENT.md#the-browser-check)); running it on every pull request is [issue #38](https://github.com/UAMS-Web/aether-infographic/issues/38). Safari, Firefox and macOS browsers are not yet checked, and neither is the block under a site theme's own stylesheet.

## Still to check by hand before wide use

- NVDA or JAWS on Windows, and VoiceOver on macOS and iOS, reading a page with the block.
- 200% and 400% browser zoom.
- Windows forced colors (High Contrast) in a real browser, beyond the emulation above.
- A real unit's numbers on a site page under its theme, at the Wide and Content widths, on all three backgrounds.
- The Control Panel's editing form with a keyboard alone and with a screen reader. Its fields are Statamic's own field types.

Record the results here when they are done.

Add a unit's key numbers to a page as tiles and bar charts, with the source and the date they were true.

**Use this block** for numbers that change once a term or once a year: enrollment, program counts, research funding, rankings, outcomes. Everything it shows is real text and real tables, so screen readers, zoom, translation tools and search engines read exactly what sighted visitors see. Use it instead of posting an infographic as an image.

## Before you start

The block is offered wherever the add-on is installed and the entry has a page builder field; [Installation (README)](https://github.com/UAMS-Web/aether-infographic#installation) says how a site gets it. If **Infographic** is not in the page builder's list of blocks, see [Troubleshooting](Troubleshooting.md#infographic-is-not-in-the-page-builders-list-of-blocks).

Have three things ready: the numbers, where they come from (an office or a report), and the date they were true.

## Steps

1. Open the entry in the Control Panel and, in its page builder, add a block and choose **Infographic** from the **Interactive** group.
2. Type a **Heading**. Choose the **Heading Level** that fits the page outline: Heading 2 directly under the page title, Heading 3 inside a Heading 2 section. Turn on **Hide the heading visually?** only when the page already says what the numbers are; screen readers still read the heading. Add an **Intro** if the numbers need context.
3. Under **Tiles**, add a row for each big number. Type the **Value** exactly as it should appear ("1,652", "No. 1", "1 in 5", "$2.7 million") and a **Label** that reads after it ("students enrolled"). The **Detail** line is optional. Use two or more tiles: one alone stops the save.
4. Under **Bar Charts**, add a chart for a comparison. Give it a **Title**, choose what the **Values Are** (Number, Percent or Dollars), and add its **Rows**, each with a **Label** and a **Value**.
5. Fill in the block's **Source** (for example, "Office of the Registrar"), an optional **Source Link** starting with `https://`, and the **As Of** date as `2026-12-11`, or `2026-12` for a whole month.
6. If one tile or chart has another source or another date, turn on its **Different source or date** and fill in what differs. See [Numbers from more than one source](#numbers-from-more-than-one-source).
7. To point readers to more, turn on **Add a link under the numbers?** and fill in **Text Above the Button**, **Button Text** and **Button Link**. If the button says only "Learn more", use **Extra Words for Screen Readers** to say what about. Left empty, screen readers hear the button text and then the block's heading ("Learn more, Enrollment at a glance").
8. Choose the **Background Color** (Auto, White or Gray) and the **Content Width** (Wide or Content). Auto alternates white and gray with the blocks next to it.
9. Save the entry.

**Note:** the entry is not saved while any number is missing its source or a valid As Of date, or while the block has only one tile. The message appears under the block's **Source** field and names the block by its heading. [Troubleshooting](Troubleshooting.md#the-entry-is-not-saved-and-the-blocks-source-field-shows-a-message) lists each message and its fix.

## Numbers from more than one source

The block's **Source** and **As Of** cover every tile and chart. When one of them is different, set it there and leave the rest alone.

- **Another date, same source:** turn on **Different source or date** in that tile or chart and fill in **As Of** only.
- **Another source:** fill in **Source** and **As Of**. Both are needed, because the block's date may not be true of another source's numbers.
- **Every one is different:** fill in all of them, and leave the block's **Source** and **As Of** empty.

The tile's or chart's own source and date are shown right under it. The line at the bottom then begins "Unless noted, source:" and covers the rest. A long source name makes a narrow tile taller, so use the shortest name readers will know.

## Limits

| Item | Limit |
| --- | --- |
| Tiles | None, or 2 to 8 |
| Charts | Up to 3 |
| Rows in a chart | 2 to 12 |

A site can change the three upper limits in its configuration ([Block settings](Block-settings.md#configuration)). Anything the block cannot show is left out of the page: a tile with no label or value, a row whose value is not a number of 0 or more, a chart with fewer than 2 usable rows, or more items than the limit. [Block settings](Block-settings.md#what-the-block-does-with-a-value-it-cannot-use) lists each case.

## How tiles line up

| Tiles | Rows at the Wide width |
| --- | --- |
| 2, 3 or 4 | One row |
| 5 | 3, then 2 |
| 6 | 3, then 3 |
| 7 | 4, then 3 |
| 8 | 4, then 4 |

A shorter last row is centered. At the **Content** width, and on smaller screens, tiles sit two to a row. On a phone, each tile has its own row.

## Charts

- **Bars start at zero**, and each row shows its value as text beside the bar.
- A **Number** or **Dollars** chart draws its largest value full width and the others in proportion.
- A **Percent** chart draws against 100%: a 56.2% row fills 56.2% of the space. A value over 100 fills the whole width.
- **Order** keeps the rows as you entered them, or shows the largest first.
- **Show Instead** replaces a row's formatted value with your own text, such as "$2.7 million", while the bar still comes from the number.
- **Name of the Label Column** and **Name of the Value Column** are read by screen readers as the table's column headers ("College", "Programs"). Left empty, they are "Item" and "Value".

## Keeping the numbers current

Update the **As Of** date every time you update a number, in the tile or chart itself when it has its own. The date is printed on the page, so a visitor can tell how old the numbers are.

## Reference

- [Block settings](Block-settings.md): every field, its handle, values and default, and the limits.
- [Writing numbers in AP style](Writing-numbers-in-AP-style.md): how the block formats what you enter.
- [Accessibility](Accessibility.md): how the block presents the numbers to every visitor.
- [Troubleshooting](Troubleshooting.md): what each message means and how to fix it.

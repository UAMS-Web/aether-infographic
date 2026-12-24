How the block writes chart values and the As Of date, and what you type yourself. The examples on this page are the cases the add-on's formatter tests check.

## What the block formats

Chart values are formatted for you from the number you enter in a row's **Value**:

| You enter | Values Are | The page shows |
| --- | --- | --- |
| `1652` | Number | 1,652 |
| `999` | Number | 999 |
| `1000` | Number | 1,000 |
| `1234567` | Number | 1,234,567 |
| `12.50` | Number | 12.5 |
| `3.14159` | Number | 3.14 |
| `0.00456` | Number | 0.0046 |
| `56.2` | Percent | 56.2% |
| `40` | Percent | 40% |
| `0.6` | Percent | 0.6% |
| `0.004` | Percent | 0.004% |
| `2700000` | Dollars | $2,700,000 |
| `12.5` | Dollars | $12.50 |
| `1234.5` | Dollars | $1,234.50 |
| `12` | Dollars | $12 |
| `0.5` | Dollars | $0.50 |
| `2.999` | Dollars | $3 |

- A comma goes in numbers of 1,000 and up.
- Numbers and percentages show at most two decimal places, with no trailing zeros.
- A value under 0.01 shows its first two digits instead, so it does not read as zero: 0.004, or 0.0046 for 0.00456.
- A percent sign follows the number with no space.
- A dollar sign leads a dollar amount. Cents show two places, a whole amount shows none, and an amount under one cent keeps its first digits ($0.004).

The As Of date is written the AP way:

| You enter | The page shows |
| --- | --- |
| `2026-01-31` | Jan. 31, 2026 |
| `2026-02-09` | Feb. 9, 2026 |
| `2026-03-15` | March 15, 2026 |
| `2026-04-30` | April 30, 2026 |
| `2026-05-01` | May 1, 2026 |
| `2026-06-30` | June 30, 2026 |
| `2026-07-04` | July 4, 2026 |
| `2026-08-01` | Aug. 1, 2026 |
| `2026-09-03` | Sept. 3, 2026 |
| `2026-10-10` | Oct. 10, 2026 |
| `2026-11-26` | Nov. 26, 2026 |
| `2026-12-11` | Dec. 11, 2026 |
| `2026-09` | September 2026 |
| `2026-12` | December 2026 |

With a day, Jan., Feb., Aug., Sept., Oct., Nov. and Dec. are abbreviated, and March, April, May, June and July are spelled out. A month with no day is always spelled out.

A value that is not a real date or month, such as `2026-02-30`, `2026-13`, `2026-9-3` or `soon`, is not a date, and the entry is not saved while the source line would show it.

## What you type yourself

Tile values are shown exactly as typed, so write them in AP style:

- Use figures: "62 programs", not "sixty-two programs".
- Write large dollar amounts with "million" or "billion": "$2.7 million".
- Use the `%` sign with a figure: "56%".
- Write a ranking as "No. 1".

For a chart row, type the number in **Value** and any wording, such as "$2.7 million", in **Show Instead**. The bar is still drawn from the number.

## Sources checked

The month and number rules are those of the WordPress Infographic block, which were checked against several university style guides that reproduce the AP Stylebook's entries; the Stylebook itself is a subscription and was not read directly. AP has written percentages with the `%` sign and a figure since 2019.

## Reference

- [Block settings](Block-settings.md): the fields these values are typed into.

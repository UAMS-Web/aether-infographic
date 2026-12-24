# Decision log

The canonical record of **why** this repository is the way it is: the reasoning and the **rejected alternatives** behind decisions that have closed. It is the guard against silently relitigating a settled decision.

**Consult it before acting.** Before proposing a change, reopening a question, or picking an approach, check here first: the path under consideration may already be a decided-and-recorded one, or an explicitly rejected one. If it is, follow the record (or make the case to revisit it); do not quietly re-decide.

**When a seam closes, record the verdict in both places.** Capture the *what*, *why* and rejected alternatives **here** (the cross-ticket index) **and** in the GitHub issue's `## Decision` section (the per-ticket record), keeping the two in sync. This file does not replace the issue tracker, which stays the system of record for a single ticket's status.

See the [`design-decision-forks`](../.claude/rules/design-decision-forks.md) rule for how a fork is surfaced and driven to resolution before its verdict lands here.

## How to add an entry

Oldest first, one entry per closed decision, so **a new entry is appended to the end of the file**. Keep it terse; the issue carries the depth. Each entry is preceded by exactly one blank line, which `.claude/skills/decision-log/scripts/check-decision-log-order.mjs` enforces along with the date order. The file is marked `merge=union` in `.gitattributes`, so two branches that each append an entry merge without a conflict.

```markdown
## YYYY-MM-DD: <short decision title> (<#issue or area>)

**Decision.** <what was decided, in a sentence or two>

**Why.** <the reasoning that settled it>

**Rejected.** <the alternatives considered, and why each lost>

**Companion.** <link to the GitHub issue holding the full reasoning>
```

---

## 2026-12-05: A template repository skips the wiki currency check (#134)

**Decision.** `publish-wiki.yml` runs `check-wiki-current.mjs` before publishing, except where `github.event.repository.is_template` is true.

**Why.** The template's `docs/wiki/` pages are skeletons that hold placeholder text on purpose, so the check would fail every publish there. A generated repository is not a template, so its copy of the workflow runs the check with no edit. If the field were ever absent from the event, the check would run, which fails the publish and leaves the wiki as it was.

**Rejected.** A condition on the repository name: a rename of the template's name through a generated repository's files could carry the skip into it. Filling in the skeletons so that they pass: the placeholder text is what an add-on replaces. Removing the step from the template's copy: the add-ons would not inherit it.

**Companion.** `UAMS-Web/statamic-addon-template#134`.

## 2026-12-14: The `statamic/cms` floor is `^6.43.2` (#197)

**Decision.** `composer.json` requires `statamic/cms` `^6.43.2`, as every repository of the organization does.

**Why.** `uams-web/patches-statamic-cms` pins an exact 6.43 release and the version in use is 6.43 or later. Under `^6.35`, only the `Compatibility (lowest statamic/cms)` job installed the older releases, resolving to the oldest one the constraint allowed; every other job and `composer.lock` ran 6.43.

**Rejected.** Keeping `^6.35`: it promised compatibility with 6.35 through 6.42, which only the lowest-version job installed and no site of the organization runs, while the patched and deployed releases are 6.43 or later.

**Companion.** `UAMS-Web/statamic-addon-template#197`.

## 2026-12-14: Pest also runs on Windows (#201)

**Decision.** The chain's `pest` job runs on `windows-latest` as well as `ubuntu-latest` (`windows-jobs: pest`). No job runs on macOS, and every other job stays on Linux. Add-ons already generated from the template keep their own workflow.

**Why.** Two failures of parallel Pest workers happen only on Windows (`UAMS-Web/aether-logo-list#89`, `UAMS-Web/aether-multisite-forms#126`), and Ubuntu cannot reproduce either.

**Rejected.** Linux only, which leaves both guards untested where they matter. Windows and macOS legs: no failure that only macOS shows is on record.

**Companion.** `UAMS-Web/statamic-addon-template#201`.

## 2026-12-23: Started from the add-on template at `1c96701` (#1)

**Decision.** This repository started from `UAMS-Web/statamic-addon-template` at `1c96701`, as `uams-web/aether-infographic` with the namespace `UAMSWeb\Aether\Infographic`. It carries the template's copy of the synced files until its first sync (`UAMS-Web/uams-claude-skills#1295`). It has no `LICENSE`, and `composer.json` has no `license` field. The three entries above came with the template and still describe this repository's workflows and floors.

**Why.** The template copies its default branch with no history, so this entry and the first commit are the only record of the revision it started from. The namespace sits under `UAMSWeb\Aether\` because the add-on is part of the Aether ecosystem, with no family level because no family groups it. The license waits on the general decision from UAMS legal in `UAMS-Web/uams-statamic#261`.

**Rejected.** Copying the synced files from another add-on by hand: the sync delivers them, and a hand copy would fail the synced-files check. `UAMSWeb\Infographic`: that level is for an add-on outside the Aether ecosystem. Copying a license from an existing add-on: legal has not decided which license applies.

**Companion.** `UAMS-Web/aether-infographic#1`.

## 2026-12-23: The add-on is MIT licensed, ahead of UAMS legal's decision (#21)

**Decision.** `aether-infographic` is MIT licensed: a `LICENSE` file with the MIT text, copyright 2026 UAMS Web Services (the `authors` entry in `composer.json`), and `"license": "MIT"` in `composer.json`. The README's License section names it and links the file, and `tests/Unit/ReadmeTest.php` and `tests/Unit/SubmissionReadinessTest.php` pin both. This supersedes the "no `LICENSE`" part of the entry above.

**Why.** Josh ruled on 2026-12-23 that the Aether add-ons are MIT licensed, and a public package needs a declared license. The file can change if UAMS legal decides otherwise in `UAMS-Web/uams-statamic#261`, which no longer gates this.

**Rejected.** Waiting for UAMS legal before declaring a license.

**Companion.** `UAMS-Web/aether-sso#25`, the same change in another Aether add-on.

## 2026-12-24: The block's styles ship as one published stylesheet (#10)

**Decision.** The add-on ships one small standalone CSS file and publishes it with `vendor:publish` to the public directory, where the block's stylesheet link points. The add-on has no SCSS of its own and changes no host build. This is the same choice the flowchart add-on made the same day.

**Why.** The add-on can build and check the file alone, so the accessibility checks of the styling work (`#11`) render it with no host. A host such as `UAMS-Web/uams-statamic` adds one published file and changes nothing in its own build.

**Rejected.** An SCSS partial the host imports into its build: the block would match the theme's variables exactly, but every host would change its build, and the add-on's checks could not render the styles without a host. Inline styles in the view: nothing to publish, but the rules repeat in every block on a page and cannot be overridden cleanly.

**Open.** Whether the link is emitted only on pages that render the block, and whether that is one shared tag in `aether-shared` for every add-on with published assets, is being measured in the flowchart add-on; this add-on adopts its result and builds neither. Until then the host layout lists the stylesheet, as `UAMS-Web/aether-page-builder#174` decided for block assets. The source of the Cardinal and gray color values, and how the Auto background class is read from the page builder, are recorded here by the styling work (`#11`).

**Companion.** `UAMS-Web/aether-infographic#10`.

## 2026-12-24: The stylesheet's colors are fixed brand values, and the background is the page builder's (#11)

**Decision.** `resources/css/infographic.css` sets the Cardinal (`#9D2235`), text (`#212121`), secondary text (`#5D5B5C`) and rule (`#C3C1C2`) colors itself, as custom properties on `.uamsweb-infographic` that a host can override. It sets no background: the page builder's `uamsweb_block` partial puts the block's `bg-white`, `bg-gray` or `bg-auto` class on the section, and the host theme colors it, Auto included.

**Why.** The values are the UAMS 2020 theme's and the WordPress Infographic block's, so the block matches both, and each text color clears 4.5:1 on white and on the theme gray `#FAF8F9` (the rule color is a border, not text). A stylesheet that read them from the host's SCSS would need the host's build, which #10 rejected. Leaving the background to the page builder's class keeps Auto alternating with the blocks around it exactly as every other page builder block does.

**Rejected.** Reading the colors from the host theme's variables: the add-on could not build or check its stylesheet alone. Setting the background in the stylesheet: Auto would stop alternating with the neighboring blocks.

**Companion.** `UAMS-Web/aether-infographic#11`.

## 2026-12-24: Numbers, dates and bar widths are worked out in pure classes (#5)

**Decision.** `NumberFormat`, `ApDate` and `BarScale` format the numbers, write the AP-style dates and scale the bars; `Normalizer` and `Renderer` turn the block's saved values into what the view prints. None of them refers directly to a Statamic or Laravel class or helper, which `tests/Unit/ArchitectureTest.php` enforces; `Normalizer` reads the configured limits through `Limits` only when its caller passes none. The Antlers view adds the markup, the default column headers and the link under the numbers.

**Why.** The numbers must read the same way on every page, so each rule lives in one place that a unit test can reach without booting Statamic. The rules are the WordPress Infographic block's (`UAMS-Web/uamswp-infographic`), ported with its test cases, so the two blocks write a number the same way. The save rule (#8) reads the same normalizer, so what it accepts is what the page shows.

**Rejected.** Formatting in Antlers modifiers or in the view: the rules would be spread over a template no unit test reaches. Locale-aware formatting: the block writes AP style only.

**Companion.** `UAMS-Web/aether-infographic#5`, `UAMS-Web/aether-infographic#6`.

## 2026-12-24: The block's limits live in the add-on's configuration (#4)

**Decision.** `config/aether-infographic.php` holds the most tiles (8), charts (3) and rows (12) a block shows and the range of heading levels (2 to 5). `Limits::fromConfig()` reads them, falling back to the defaults for a value that is missing or out of range, and `BlockFieldset::withLimits()` writes them into the fieldset, so the Control Panel accepts no more than the page shows.

**Why.** The defaults are the WordPress block's, and a site that needs fewer or more changes one published file instead of the fieldset. Reading the limits in one class keeps the save rule, the renderer and the Control Panel on the same numbers.

**Rejected.** No alternative was weighed on the issues. Fixed limits in the fieldset, the one the configuration replaces, would leave a site unable to change them without overriding the fieldset.

**Companion.** `UAMS-Web/aether-infographic#4`, `UAMS-Web/aether-infographic#7`.

## 2026-12-24: Every number needs a source and an As Of date before the entry saves (#8)

**Decision.** The `SourcesAndDates` rule on the block's **Source** field refuses the save while a tile or chart has no source or no date, its own or the block's; while a tile or chart has its own source and no date of its own; while a date the source line shows is not `YYYY-MM-DD` or `YYYY-MM`; or while the block has exactly one tile. It reads the block through the normalizer, so it refuses exactly what the source line would leave out.

**Why.** A number with no source or date reads as fact with no provenance. The WordPress block holds the save in the editor for the same cases, and the Control Panel counterpart keeps the two blocks to one standard. The block's date is never shown with another source, because it may not be true of that source's numbers.

**Rejected.** Requiring the block's source and date always: the WordPress block asks for them only while a tile or chart uses them. Refusing a malformed block date that nothing shows: no reader sees it, so it misleads nobody.

**Companion.** `UAMS-Web/aether-infographic#8`.

// Accessibility, reflow and layout check for the pages tests/Browser/RenderPagesTest.php wrote.
//
// Opens every page at 1280 and 320 CSS pixels and runs axe-core with the WCAG
// 2.0, 2.1 and 2.2 A and AA rules, color contrast included. Every page must
// report no violations and no horizontal scroll, also with the WCAG text-spacing
// override applied at 320. The tile pages must split into the rows the design
// asks for, and under forced colors every bar must still be drawn. The planted
// low-contrast fixture must report a color-contrast violation: that shows the
// check can fail.
//
// PLANTED is the exception list: the fixtures whose pages must report a
// color-contrast violation instead of none. Taking `low-contrast` out of it
// makes the check fail on that fixture's eight pages (UAMS-Web/aether-infographic#12).
//
// playwright-core and axe-core are development dependencies: `npm ci` installs
// them. playwright-core brings no browser: Chrome comes from CHROME_PATH, else
// the installed Chrome, else a Chromium that `npx playwright install` placed.
//
// Usage: node tests/Browser/check.mjs <pages-dir>
//        npm run test:browser (renders the pages first)
// Exit 0: all passed. 1: a check failed. 2: the check could not run.

import { readdirSync, readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { join, resolve } from 'node:path';
import { pathToFileURL } from 'node:url';

const require = createRequire(join(process.cwd(), 'package.json'));
const dir = process.argv[2];

if (!dir) {
	console.error('Usage: node tests/Browser/check.mjs <pages-dir>');
	process.exit(2);
}

let chromium, axeSource;
try {
	({ chromium } = require('playwright-core'));
	axeSource = readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
} catch {
	console.error('playwright-core or axe-core is missing: run npm ci');
	process.exit(2);
}

async function launch() {
	const args = ['--no-sandbox', '--allow-file-access-from-files'];
	const attempts = process.env.CHROME_PATH
		? [{ executablePath: process.env.CHROME_PATH }]
		: [{ channel: 'chrome' }, {}];
	for (const options of attempts) {
		try {
			return await chromium.launch({ ...options, args });
		} catch {}
	}
	return null;
}

const pages = readdirSync(dir).filter((f) => f.endsWith('.html')).sort();
const widths = [1280, 320];
console.log(`pages=${pages.length} widths=${widths.join(',')} checks=${pages.length * widths.length}`);

if (pages.length === 0) {
	console.error('No pages to check: run composer render:browser first.');
	process.exit(2);
}

const browser = await launch();
if (!browser) {
	console.error('No Chrome found: set CHROME_PATH, install Chrome, or run npx playwright install chromium.');
	process.exit(2);
}
console.log(`browser=${browser.version()}`);

const spacing = '* { line-height: 1.5 !important; letter-spacing: 0.12em !important; word-spacing: 0.16em !important; } p { margin-bottom: 2em !important; }';
const overflowOf = (page) => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
const PLANTED = ['low-contrast'];
const isPlanted = (file) => PLANTED.some((name) => file.startsWith(`${name}--`));

let failures = 0;
let planted = 0;
let forced = 0;

for (const file of pages) {
	const expectFailure = isPlanted(file);
	for (const width of widths) {
		const label = `${file} @${width}`;
		const page = await browser.newPage({ viewport: { width, height: 900 } });
		await page.goto(pathToFileURL(resolve(dir, file)).href);
		await page.addScriptTag({ content: axeSource });
		const result = await page.evaluate(() =>
			window.axe.run(document, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] } })
		);
		const ids = result.violations.map((v) => `${v.id}(${v.nodes.length})`);

		if (expectFailure) {
			if (result.violations.some((v) => v.id === 'color-contrast')) {
				planted++;
				console.log(`PLANTED ${label}: reported ${ids.join(' ')}`);
			} else {
				failures++;
				console.log(`FAIL ${label}: the planted low-contrast label was not reported`);
			}
		} else if (ids.length > 0) {
			failures++;
			console.log(`FAIL ${label}: ${ids.join(' ')}`);
			for (const v of result.violations) {
				for (const node of v.nodes.slice(0, 3)) console.log(`     ${v.id}: ${node.target.join(' ')} ${node.failureSummary?.split('\n')[1] ?? ''}`);
			}
		}

		// Each tile count has its own rows: one row up to four, then two, the longer first, and the last one centered.
		// At the Content width the column holds two tiles a row, so a count above two splits into pairs.
		if (file.startsWith('tiles-')) {
			const count = Number(file.match(/\d+/)[0]);
			const pairs = Array(Math.floor(count / 2)).fill(2).concat(count % 2 ? [1] : []).join('+');
			const expected = width === 320 ? Array(count).fill(1).join('+') : file.includes('--content') ? pairs : { 2: '2', 3: '3', 4: '4', 5: '3+2', 6: '3+3', 7: '4+3', 8: '4+4' }[count];
			const { rows, offCenter } = await page.evaluate(() => {
				const list = document.querySelector('.uamsweb-infographic__tiles');
				const byTop = new Map();
				for (const tile of list.children) {
					const box = tile.getBoundingClientRect();
					byTop.set(Math.round(box.top), [...(byTop.get(Math.round(box.top)) || []), box]);
				}
				const last = [...byTop.values()].pop();
				const outer = list.getBoundingClientRect();
				return {
					rows: [...byTop.values()].map((row) => row.length).join('+'),
					offCenter: Math.abs(last[0].left - outer.left - (outer.right - last[last.length - 1].right)),
				};
			});
			if (rows === expected && offCenter < 2) {
				console.log(`ROWS ${label}: ${rows}`);
			} else {
				failures++;
				console.log(`FAIL ${label}: rows ${rows}, expected ${expected}; last row ${offCenter.toFixed(1)}px off center`);
			}
		}

		const overflow = await overflowOf(page);
		if (overflow > 0) {
			failures++;
			console.log(`FAIL ${label}: scrolls horizontally by ${overflow}px`);
		}

		// At 320, the WCAG 1.4.12 text-spacing override must not push anything off the page.
		if (width === 320) {
			await page.addStyleTag({ content: spacing });
			const spaced = await overflowOf(page);
			if (spaced > 0) {
				failures++;
				console.log(`FAIL ${label}: scrolls horizontally by ${spaced}px with the text-spacing override`);
			}
		}

		// Under forced colors every bar keeps a visible width and a background that is not transparent.
		if (width === 1280) {
			await page.emulateMedia({ forcedColors: 'active' });
			const bars = await page.evaluate(() => {
				// A color with zero alpha is see-through, whatever its channels: Chrome reports a page with no background as rgba(255, 255, 255, 0).
				const clear = (color) => color === 'transparent' || /^rgba\(.*,\s*0\)$/.test(color);
				const canvas = () => {
					const probe = document.body.appendChild(document.createElement('div'));
					probe.style.cssText = 'background: Canvas; forced-color-adjust: none';
					const color = getComputedStyle(probe).backgroundColor;
					probe.remove();
					return color;
				};
				const behind = (el) => {
					for (let node = el.parentElement; node; node = node.parentElement) {
						const color = getComputedStyle(node).backgroundColor;
						if (!clear(color)) return color;
					}
					return canvas();
				};
				return [...document.querySelectorAll('.uamsweb-infographic__bar')]
					.filter((bar) => parseFloat(bar.style.getPropertyValue('--bar-width')) > 0)
					.map((bar) => ({ width: bar.getBoundingClientRect().width, color: getComputedStyle(bar).backgroundColor, behind: behind(bar) }));
			});
			const hidden = bars.filter((bar) => !(bar.width > 0) || /^rgba\(.*,\s*0\)$/.test(bar.color) || bar.color === 'transparent' || bar.color === bar.behind);
			if (hidden.length > 0) {
				failures++;
				console.log(`FAIL ${label}: ${hidden.length} of ${bars.length} bars disappear under forced colors`);
			} else if (bars.length > 0) {
				forced++;
			}
		}

		await page.close();
	}
}

await browser.close();
const lowContrastChecks = pages.filter(isPlanted).length * widths.length;
console.log(`checked=${pages.length * widths.length} failures=${failures} planted-reported=${planted}/${lowContrastChecks} forced-colors-pages-with-bars=${forced}`);
process.exit(failures === 0 && planted === lowContrastChecks && lowContrastChecks > 0 && forced > 0 ? 0 : 1);

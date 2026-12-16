// Renders the brand SVGs in design-system/brand/ to the PNG icons the website and admin use.
// Usage (from the repository root): node tools/brand/render.mjs
// Needs Playwright with Chromium (npx playwright install chromium on a new machine).
import { createRequire } from 'node:module';
import { readFileSync, copyFileSync, mkdirSync } from 'node:fs';
import { resolve, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const { chromium } = createRequire(import.meta.url)('playwright');
const root = resolve(dirname(fileURLToPath(import.meta.url)), '../..');
const brand = (f) => resolve(root, 'design-system/brand', f);
const out = (f) => resolve(root, 'backend/public', f);

const jobs = [
  { svg: 'icon.svg', file: 'favicon-32.png', w: 32, h: 32 },
  { svg: 'icon-maskable.svg', file: 'icons/icon-192.png', w: 192, h: 192 },
  { svg: 'icon-maskable.svg', file: 'icons/icon-512.png', w: 512, h: 512 },
  { svg: 'icon-maskable.svg', file: 'icons/apple-touch-icon.png', w: 180, h: 180 },
  { svg: 'og-default.svg', file: 'images/og-default.png', w: 1200, h: 630 },
];

mkdirSync(out('icons'), { recursive: true });
mkdirSync(out('images'), { recursive: true });
copyFileSync(brand('icon.svg'), out('favicon.svg'));

const browser = await chromium.launch();
const page = await browser.newPage({ deviceScaleFactor: 1 });
for (const { svg, file, w, h } of jobs) {
  const markup = readFileSync(brand(svg), 'utf8').replace('<svg ', `<svg width="${w}" height="${h}" `);
  await page.setViewportSize({ width: w, height: h });
  await page.setContent(`<html><body style="margin:0;background:transparent">${markup}</body></html>`);
  await page.locator('svg').screenshot({ path: out(file), omitBackground: true });
  console.log('wrote', file);
}
await browser.close();

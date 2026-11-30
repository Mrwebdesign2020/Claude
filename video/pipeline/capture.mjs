// Takes a full-page mobile screenshot of the site in a script and finds the
// position of every mistake's `selector`, so the video can scroll to it.
//
// Usage: node pipeline/capture.mjs <script.json> <out_dir>
// Writes <out_dir>/site.png and <out_dir>/capture.json

import { createRequire } from 'node:module';
import fs from 'node:fs';
import path from 'node:path';
import { pathToFileURL } from 'node:url';

// CommonJS require so a globally installed Playwright (NODE_PATH) is found too
const { chromium } = createRequire(import.meta.url)('playwright');

const VIEWPORT = { width: 390, height: 844 }; // iPhone 14-ish, in CSS px
const SCALE = 2;
const MAX_HEIGHT = 7000; // CSS px; long pages are cut off here

export async function capture(script, outDir, root) {
  const url = /^https?:\/\//.test(script.site.url)
    ? script.site.url
    : pathToFileURL(path.resolve(root, script.site.url)).href;

  const browser = await chromium.launch();
  try {
    const page = await browser.newPage({
      viewport: VIEWPORT,
      deviceScaleFactor: SCALE,
      isMobile: true,
      hasTouch: true,
      locale: 'nl-NL',
    });
    await page.goto(url, { waitUntil: 'networkidle', timeout: 60000 });
    // Hide common cookie banners so they don't cover the site
    await page.addStyleTag({
      content: '#CybotCookiebotDialog,.cky-consent-container,#cookie-notice,.cmplz-cookiebanner,#onetrust-banner-sdk{display:none!important}',
    });
    // Trigger lazy-loaded images by scrolling through the page
    await page.evaluate(async () => {
      for (let y = 0; y < document.body.scrollHeight; y += 600) {
        window.scrollTo(0, y);
        await new Promise((r) => setTimeout(r, 120));
      }
      window.scrollTo(0, 0);
    });
    await page.waitForTimeout(800);

    const pageHeight = Math.min(
      await page.evaluate(() => document.documentElement.scrollHeight),
      MAX_HEIGHT,
    );

    const boxes = {};
    for (const [i, m] of script.mistakes.entries()) {
      const key = `m${i + 1}`;
      if (m.box) {
        boxes[key] = m.box;
        continue;
      }
      if (!m.selector) {
        boxes[key] = null;
        continue;
      }
      const el = page.locator(m.selector).first();
      if ((await el.count()) === 0) {
        throw new Error(`Mistake ${i + 1}: selector "${m.selector}" not found on ${url}`);
      }
      const b = await el.evaluate((n) => {
        const r = n.getBoundingClientRect();
        return { x: r.left + scrollX, y: r.top + scrollY, w: r.width, h: r.height };
      });
      boxes[key] = b;
    }

    fs.mkdirSync(outDir, { recursive: true });
    await page.screenshot({
      path: path.join(outDir, 'site.png'),
      fullPage: true,
      clip: { x: 0, y: 0, width: VIEWPORT.width, height: pageHeight },
    });

    const data = {
      image: 'site.png',
      width: VIEWPORT.width,
      height: pageHeight,
      viewportHeight: VIEWPORT.height,
      boxes,
    };
    fs.writeFileSync(path.join(outDir, 'capture.json'), JSON.stringify(data, null, 1));
    return data;
  } finally {
    await browser.close();
  }
}

if (import.meta.url === pathToFileURL(process.argv[1]).href) {
  const [scriptPath, outDir] = process.argv.slice(2);
  const script = JSON.parse(fs.readFileSync(scriptPath, 'utf8'));
  const res = await capture(script, outDir, process.cwd());
  console.log(`captured ${res.width}x${res.height}`, res.boxes);
}

#!/usr/bin/env node
/*
 * Mr. Webdesign mockup-tool
 * Maakt van een URL drie website-mockups in de huisstijl:
 *   <naam>-detail.webp  (4:3)  browservenster met de desktop-homepage
 *   <naam>-mobiel.webp  (4:3)  twee telefoons: bovenkant + een sectie verder
 *   <naam>-banner.webp  (16:9) groot browservenster met telefoon ervoor
 *
 * Gebruik:
 *   node mockup.js <url> [--name slug] [--out map] [--theme teal|cream|dark]
 *   node mockup.js --batch cases.json [--out map]
 *   node mockup.js --from-shots <desktop.png> <mobiel.png> --name slug   (eigen screenshots, bv. bij een login)
 *
 * Vereist: Playwright met Chromium (require('playwright')).
 */
const { chromium, devices } = require('playwright');
const fs = require('fs');
const path = require('path');

const BRAND = {
  teal: { bg: '#0D3B3B', glow: 'rgba(185,201,195,.22)' },
  dark: { bg: '#082A2A', glow: 'rgba(185,201,195,.18)' },
  cream: { bg: '#F5F3EB', glow: 'rgba(13,59,59,.10)' },
};

// Formaten (2x de weergavegrootte op de casepagina, zodat het scherp blijft op retina)
const SIZES = {
  detail: { w: 1600, h: 1200 },
  mobiel: { w: 1600, h: 1200 },
  banner: { w: 2560, h: 1440 },
};

// ---------- 1. Screenshots ----------

const COOKIE_TEXT = /^(alle(s)? (cookies )?(accepteren|toestaan)|accepteer( alle)?( cookies)?|akkoord|ik ga akkoord|accepteren|toestaan|accept( all)?( cookies)?|allow( all)?( cookies)?|i agree|agree|got it|ok(é|e)?|prima)$/i;

const HIDE_CSS = `
  *, *::before, *::after { animation-duration: 0s !important; animation-delay: 0s !important; transition: none !important; scroll-behavior: auto !important; caret-color: transparent !important; }
  [data-aos], .elementor-invisible, .wow, .reveal, .fade-in, [class*="animate__"] { opacity: 1 !important; transform: none !important; visibility: visible !important; }
  #CybotCookiebotDialog, #CookiebotWidget, .cmplz-manage-consent, #cookie-law-info-bar, .cky-consent-container, .cmplz-cookiebanner, #cmplz-cookiebanner-container,
  .cookie-notice-container, #cookie-notice, .moove-gdpr-info-bar-container, #onetrust-banner-sdk, #onetrust-consent-sdk,
  .cc-window, .cookiebar, #cookiebar, [id*="cookie-banner"], [class*="cookie-banner"], [class*="cookie-consent"],
  #hubspot-messages-iframe-container, .grecaptcha-badge, #tidio-chat, .crisp-client, #chat-widget-container,
  [class*="whatsapp"][class*="float"], .joinchat, #wpadminbar { display: none !important; }
`;

async function settle(page) {
  // Cookiebanner wegklikken (ook in iframes)
  for (const frame of page.frames()) {
    try {
      const buttons = await frame.$$('button, a[role="button"], a.button, input[type="button"], input[type="submit"]');
      for (const b of buttons) {
        const t = ((await b.innerText().catch(() => '')) || (await b.getAttribute('value')) || '').trim();
        if (t && t.length < 40 && COOKIE_TEXT.test(t) && (await b.isVisible().catch(() => false))) {
          await b.click({ timeout: 1500 }).catch(() => {});
          // Sommige banners (Cookiebot) herladen de pagina na toestemming
          await page.waitForTimeout(800);
          await page.waitForLoadState('networkidle', { timeout: 20000 }).catch(() => {});
          await page.waitForTimeout(800);
          break;
        }
      }
    } catch (e) { /* frame kan weg zijn */ }
  }
  await page.addStyleTag({ content: HIDE_CSS }).catch(() => {});
  // Eén keer door de pagina scrollen voor lazy-loaded afbeeldingen
  await page.evaluate(async () => {
    const step = Math.max(400, window.innerHeight * 0.8);
    const max = Math.min(document.body.scrollHeight, 12000);
    for (let y = 0; y < max; y += step) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 120)); }
    window.scrollTo(0, 0);
  }).catch(() => {});
  await page.evaluate(() => document.fonts && document.fonts.ready).catch(() => {});
  // Wachten op afbeeldingen in beeld
  await page.evaluate(async () => {
    const imgs = [...document.images].filter(i => !i.complete);
    await Promise.race([Promise.all(imgs.map(i => new Promise(r => { i.onload = i.onerror = r; }))), new Promise(r => setTimeout(r, 4000))]);
  }).catch(() => {});
  await page.waitForTimeout(800);
}

async function open(browser, url, contextOpts) {
  const ctx = await browser.newContext({ ...contextOpts, locale: 'nl-NL', timezoneId: 'Europe/Amsterdam' });
  const page = await ctx.newPage();
  let res = null;
  try {
    res = await page.goto(url, { waitUntil: 'networkidle', timeout: 45000 });
  } catch (e) {
    if (/ERR_NAME_NOT_RESOLVED|ERR_CONNECTION|ERR_TIMED_OUT|ERR_CERT/.test(e.message)) throw new Error('site niet bereikbaar (' + e.message.split('\n')[0] + ')');
    // Sommige sites worden nooit 'idle' (chat, analytics): dan is load genoeg
    await page.waitForLoadState('load', { timeout: 15000 }).catch(() => {});
  }
  if (res && res.status() >= 400) throw new Error('site geeft HTTP ' + res.status());
  await page.waitForTimeout(1200);
  await settle(page);
  const textLen = await page.evaluate(() => (document.body && document.body.innerText || '').trim().length).catch(() => 0);
  if (textLen < 40) throw new Error('pagina is (bijna) leeg, controleer de site');
  return { ctx, page };
}

// Scrollpositie voor de tweede shot: begin van de tweede of derde sectie
async function secondSectionY(page) {
  return page.evaluate(() => {
    const vh = window.innerHeight;
    const blocks = [...document.querySelectorAll('main section, main > div, section, .wp-block-group.alignfull, .elementor-section, .e-con')]
      .map(e => e.getBoundingClientRect().top + window.scrollY)
      .filter(y => y > vh * 0.9 && y < vh * 3.5)
      .sort((a, b) => a - b);
    return Math.round(blocks.length ? blocks[0] : vh * 1.1);
  });
}

async function capture(url, dir) {
  const browser = await chromium.launch();
  const shots = {};
  try {
    // Desktop
    const d = await open(browser, url, { viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 });
    shots.desktop = path.join(dir, 'desktop.png');
    await d.page.screenshot({ path: shots.desktop });
    await d.ctx.close();
    // Mobiel (iPhone 13)
    // Volledige schermhoogte (844) i.p.v. Playwrights 664, zodat de shot precies in het telefoonscherm past
    const m = await open(browser, url, { ...devices['iPhone 13'], viewport: { width: 390, height: 844 }, screen: { width: 390, height: 844 } });
    shots.mobile = path.join(dir, 'mobile.png');
    await m.page.screenshot({ path: shots.mobile });
    const y = await secondSectionY(m.page);
    await m.page.evaluate(y => window.scrollTo(0, y), y);
    await m.page.waitForTimeout(900);
    shots.mobile2 = path.join(dir, 'mobile2.png');
    await m.page.screenshot({ path: shots.mobile2 });
    await m.ctx.close();
  } finally {
    await browser.close();
  }
  return shots;
}

// ---------- 2. Opmaak ----------

const dataUrl = f => 'data:image/png;base64,' + fs.readFileSync(f).toString('base64');

function html(kind, shots, domain, theme) {
  const T = BRAND[theme] || BRAND.teal;
  const { w, h } = SIZES[kind];
  const browser = (width, img) => `
    <div class="win" style="width:${width}px">
      <div class="bar"><i></i><i></i><i></i><div class="url">${domain}</div></div>
      <div class="screen" style="aspect-ratio:1440/900"><img src="${img}"></div>
    </div>`;
  const phone = (height, img) => `
    <div class="phone" style="height:${height}px">
      <div class="screen"><img src="${img}"></div><div class="island"></div>
    </div>`;
  let body = '';
  if (kind === 'detail') body = `<div class="c">${browser(1360, shots.desktop)}</div>`;
  if (kind === 'mobiel') body = `<div class="c row">${phone(1010, shots.mobile)}${phone(1010, shots.mobile2)}</div>`;
  if (kind === 'banner') body = `<div class="c combo">${browser(1840, shots.desktop)}<div class="front">${phone(1040, shots.mobile)}</div></div>`;
  return `<!doctype html><html><head><meta charset="utf-8"><style>
    *{box-sizing:border-box;margin:0}
    body{width:${w}px;height:${h}px;overflow:hidden;background:${T.bg};font-family:-apple-system,"Segoe UI",Roboto,Helvetica,Arial,sans-serif}
    body::before{content:"";position:absolute;inset:0;background:radial-gradient(60% 70% at 50% 40%,${T.glow},transparent 70%)}
    .c{position:relative;width:100%;height:100%;display:flex;align-items:center;justify-content:center}
    .row{gap:90px}
    .win{border-radius:22px;overflow:hidden;background:#fff;box-shadow:0 60px 120px -30px rgba(0,0,0,.45),0 18px 40px -12px rgba(0,0,0,.28)}
    .bar{height:64px;background:#EFEFEB;display:flex;align-items:center;gap:12px;padding:0 26px;position:relative}
    .bar i{width:16px;height:16px;border-radius:50%;background:#D6D6D0;display:block}
    .url{position:absolute;left:50%;transform:translateX(-50%);height:38px;min-width:420px;padding:0 28px;border-radius:19px;background:#fff;color:#55605E;font-size:20px;display:flex;align-items:center;justify-content:center;letter-spacing:.2px}
    .screen{overflow:hidden;background:#fff}
    .screen img{width:100%;display:block}
    .phone{aspect-ratio:390/844;border-radius:64px;background:#111;padding:14px;position:relative;box-shadow:0 60px 110px -30px rgba(0,0,0,.5),0 16px 36px -10px rgba(0,0,0,.3),inset 0 0 0 2px #2a2a2a}
    .phone .screen{width:100%;height:100%;border-radius:50px}
    .phone .screen img{height:100%;width:100%;object-fit:cover;object-position:top}
    .island{position:absolute;top:30px;left:50%;transform:translateX(-50%);width:118px;height:34px;border-radius:17px;background:#111}
    .combo{justify-content:flex-start;padding-left:200px}
    .front{position:absolute;right:200px;top:50%;transform:translateY(-44%)}
  </style></head><body>${body}</body></html>`;
}

async function compose(shots, outDir, name, domain, theme) {
  const data = { desktop: dataUrl(shots.desktop), mobile: dataUrl(shots.mobile), mobile2: dataUrl(shots.mobile2 || shots.mobile) };
  const browser = await chromium.launch();
  const out = [];
  try {
    for (const kind of Object.keys(SIZES)) {
      const { w, h } = SIZES[kind];
      const page = await browser.newPage({ viewport: { width: w, height: h }, deviceScaleFactor: 1 });
      const t = kind === 'mobiel' ? 'cream' : kind === 'banner' ? 'dark' : theme;
      await page.setContent(html(kind, data, domain, t), { waitUntil: 'load' });
      const png = path.join(outDir, `${name}-${kind}.png`);
      await page.screenshot({ path: png });
      await page.close();
      out.push(png);
    }
  } finally {
    await browser.close();
  }
  return out;
}

// WebP via Python/Pillow als die er is, anders blijft het PNG
function toWebp(files) {
  const { execFileSync } = require('child_process');
  try {
    execFileSync('python3', ['-I', '-c', `
import sys
from PIL import Image
for f in sys.argv[1:]:
    Image.open(f).convert('RGB').save(f[:-4]+'.webp', quality=86, method=6)
`, ...files]);
    files.forEach(f => fs.unlinkSync(f));
    return files.map(f => f.replace(/\.png$/, '.webp'));
  } catch (e) {
    return files;
  }
}

// ---------- 3. CLI ----------

async function run({ url, name, out, theme, fromShots }) {
  const domain = url ? new URL(url).hostname.replace(/^www\./, '') : name;
  name = name || domain.split('.')[0];
  const work = path.join(out, '_shots', name);
  fs.mkdirSync(work, { recursive: true });
  const shots = fromShots
    ? { desktop: fromShots[0], mobile: fromShots[1], mobile2: fromShots[2] || fromShots[1] }
    : await capture(url, work);
  const files = toWebp(await compose(shots, out, name, domain, theme));
  console.log(`✓ ${name}: ${files.map(f => path.basename(f)).join(', ')}`);
  return files;
}

(async () => {
  const a = process.argv.slice(2);
  const opt = k => { const i = a.indexOf(k); return i >= 0 ? a[i + 1] : undefined; };
  const out = path.resolve(opt('--out') || 'output');
  const theme = opt('--theme') || 'teal';
  fs.mkdirSync(out, { recursive: true });
  if (a.includes('--batch')) {
    const list = JSON.parse(fs.readFileSync(opt('--batch'), 'utf8'));
    const only = opt('--only');
    const failed = [];
    for (const c of list) {
      if (only && !only.split(',').includes(c.name)) continue;
      try { await run({ url: c.url, name: c.name, out, theme: c.theme || theme }); }
      catch (e) { failed.push(c.name); console.log(`✗ ${c.name}: ${e.message.split('\n')[0]}`); }
    }
    if (failed.length) console.log('Mislukt:', failed.join(', '));
    return;
  }
  if (a.includes('--from-shots')) {
    const i = a.indexOf('--from-shots');
    const files = a.slice(i + 1).filter(x => !x.startsWith('--') && /\.(png|jpe?g|webp)$/i.test(x));
    await run({ name: opt('--name'), out, theme, fromShots: files });
    return;
  }
  const url = a.find(x => /^https?:\/\//.test(x));
  if (!url) { console.log('Gebruik: node mockup.js <url> [--name slug] [--out map] [--theme teal|cream|dark]'); process.exit(1); }
  await run({ url, name: opt('--name'), out, theme });
})();

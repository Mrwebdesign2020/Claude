/**
 * Mobile spacing audit (iPhone 13, 390px).
 * For every card-like block it measures, in layout pixels (transforms/scale removed):
 *  - heading → next element gap          (flag > 28px)
 *  - any gap between two children        (flag > 48px)
 *  - empty space under the last child    (flag > 40px beyond the card padding)
 *  - children sticking out of the card   (flag > 1px)
 * Page level: horizontal overflow, elements wider than the viewport.
 * Section level: a heading followed by a big gap (> 56px) before its next sibling.
 * Usage: node spacing-audit.js <out.json> [query] [paths...]
 */
const { chromium, devices } = require('playwright');
const fs = require('fs');
const out = process.argv[2];
const q = process.argv[3] && process.argv[3] !== '-' ? process.argv[3] + '&' : '';
const paths = process.argv.slice(4);

const audit = () => {
  const issues = [];
  const label = el => {
    const h = el.querySelector('h1,h2,h3,h4,h5,strong');
    return ((h ? h.textContent : el.textContent) || '').trim().replace(/\s+/g, ' ').slice(0, 40);
  };
  const vis = el => { const s = getComputedStyle(el); return s.display !== 'none' && s.visibility !== 'hidden' && el.offsetHeight > 0 && s.position !== 'absolute' && s.position !== 'fixed'; };
  const docTop = el => el.getBoundingClientRect().top + scrollY;

  // ---- Cards ----
  const cards = [...document.querySelectorAll('main .is-style-card, main .mw-case-card, main .is-style-panel, main .mw-swipe > li, main .mw-tgrid > *, main .mw-roster > *')]
    .filter(c => c.offsetHeight > 0 && !c.closest('.mw-marquee__track > [aria-hidden]'));
  for (const card of cards) {
    const r = card.getBoundingClientRect();
    const scale = card.offsetHeight ? r.height / card.offsetHeight : 1;
    const cs = getComputedStyle(card);
    const padT = parseFloat(cs.paddingTop) + parseFloat(cs.borderTopWidth);
    const padB = parseFloat(cs.paddingBottom) + parseFloat(cs.borderBottomWidth);
    const kids = [...card.children].filter(vis);
    if (!kids.length) continue;
    const rel = k => { const b = k.getBoundingClientRect(); return { top: (b.top - r.top) / scale, bottom: (b.bottom - r.top) / scale, right: (b.right - r.left) / scale, el: k }; };
    const ks = kids.map(rel).sort((a, b) => a.top - b.top);
    const H = card.offsetHeight, W = card.offsetWidth;
    const name = label(card);
    const pseudo = ['::before', '::after'].some(p => { const s = getComputedStyle(card, p); return s.content !== 'none' && s.position === 'static' && parseFloat(s.height) > 0; });
    for (let i = 0; i < ks.length - 1; i++) {
      const a = ks[i], b = ks[i + 1];
      const gap = Math.round(b.top - a.bottom);
      const isHead = /^H[1-6]$/.test(a.el.tagName);
      const auto = getComputedStyle(b.el).marginTop !== '0px' && parseFloat(getComputedStyle(b.el).marginTop) > 40;
      if ((isHead && gap > 28) || gap > 48) {
        issues.push({ type: isHead ? 'heading→text gap' : 'inner gap', gap, card: name, between: a.el.tagName + ' → ' + b.el.tagName + (b.el.className ? '.' + b.el.className.split(' ')[0] : ''), pushedByAutoMargin: auto, y: Math.round(docTop(card)) });
      }
    }
    const last = ks[ks.length - 1];
    const bottomSpace = Math.round(H - padB - last.bottom);
    if (bottomSpace > 40) issues.push({ type: 'empty space at bottom', gap: bottomSpace, card: name, y: Math.round(docTop(card)) });
    const topSpace = Math.round(ks[0].top - padT);
    if (topSpace > 24 && !pseudo) issues.push({ type: 'empty space at top', gap: topSpace, card: name, y: Math.round(docTop(card)) });
    for (const k of ks) {
      if (k.bottom > H + 1 || k.right > W + 1) issues.push({ type: 'content overflows card', card: name, el: k.el.tagName, by: Math.round(Math.max(k.bottom - H, k.right - W)), y: Math.round(docTop(card)) });
    }
  }

  // ---- Section headings with a big gap to what follows ----
  for (const h of document.querySelectorAll('main h2')) {
    if (h.closest('.is-style-card, .mw-case-card')) continue;
    const next = h.nextElementSibling;
    if (!next || !vis(next)) continue;
    const gap = Math.round(next.getBoundingClientRect().top - h.getBoundingClientRect().bottom);
    if (gap > 56) issues.push({ type: 'section heading gap', gap, card: h.textContent.trim().slice(0, 40), y: Math.round(docTop(h)) });
  }

  // ---- Page overflow ----
  const vw = document.documentElement.clientWidth;
  if (document.documentElement.scrollWidth > vw + 1) issues.push({ type: 'page scrolls sideways', by: document.documentElement.scrollWidth - vw });
  for (const el of document.querySelectorAll('main *')) {
    if (el.closest('.mw-swipe, .mw-marquee, .mw-strip')) continue;
    const b = el.getBoundingClientRect();
    if (b.width > 0 && b.right > vw + 2 && getComputedStyle(el).position !== 'fixed') {
      issues.push({ type: 'element wider than screen', el: el.tagName + '.' + (el.className || '').toString().split(' ')[0], by: Math.round(b.right - vw), y: Math.round(docTop(el)) });
      break;
    }
  }
  return { H: document.body.scrollHeight, issues };
};

(async () => {
  const b = await chromium.launch();
  const ctx = await b.newContext({ ...devices['iPhone 13'] });
  const report = {};
  for (const path of paths) {
    const p = await ctx.newPage();
    try {
      await p.goto('https://abc15574.sg-host.com/' + path + '?' + q + 'nc=' + Date.now(), { waitUntil: 'networkidle', timeout: 45000 });
      // let entrance animations play everywhere
      for (let y = 0; y < 40000; y += 500) { await p.evaluate(y => scrollTo(0, y), y); await p.waitForTimeout(60); }
      await p.waitForTimeout(2500);
      await p.evaluate(() => scrollTo(0, 0));
      await p.waitForTimeout(400);
      report[path || '/'] = await p.evaluate(audit);
      const n = report[path || '/'].issues.length;
      console.log((path || '/').padEnd(62), 'H', report[path || '/'].H, '| issues', n);
    } catch (e) {
      console.log(path, 'ERROR', e.message.split('\n')[0]);
    }
    await p.close();
  }
  fs.writeFileSync(out, JSON.stringify(report, null, 1));
  await b.close();
})();

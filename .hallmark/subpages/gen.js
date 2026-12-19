// Generates Parq Point subpages in the homepage style from extracted Figma JSON.
// usage: node gen.js <frameId> <slug> [--kind location|service|info|legal]
const fs = require('fs');
const path = require('path');
const ROOT = path.join(__dirname, '..', '..', 'parqpoint');
const DATA = path.join(__dirname, 'data');
const home = fs.readFileSync(path.join(ROOT, 'index.html'), 'utf8');

const between = (s, a, b) => { const i = s.indexOf(a); const j = s.indexOf(b, i); return s.slice(i, j + b.length); };
const NAV = between(home, '<header class="nav">', '</header>')
  .replace(/href="#(locaties|diensten|zo-werkt-het|over-ons)"/g, 'href="index.html#$1"')
  .replace('href="#contact">Contact', 'href="contact.html">Contact')
  .replace('href="#top"', 'href="index.html"')
  .replace('href="#boeken"', 'href="#boeken"');
const FOOT_MAST = between(home, '<div class="foot__mast">', '</form>\n    </div>')
  .replace(/href="#(locaties|diensten)"/g, 'href="index.html#$1"');
const FOOT_LEGAL = between(home, '<div class="foot__legal">', '</ul>\n    </div>')
  .replace(/href="#over-ons"/, 'href="over-ons.html"').replace(/href="#contact">Contact/, 'href="contact.html">Contact')
  .replace(/href="#contact">Privacybeleid/, 'href="privacybeleid.html">Privacybeleid');
const SCRIPT = (() => { let sc = home.slice(home.indexOf('<script>\n'), home.lastIndexOf('</script>') + 9);
  const a = sc.indexOf('// Booking:'); const b = sc.indexOf("document.querySelectorAll('form[data-endpoint]')");
  if (a > 0 && b > a) sc = sc.slice(0, a) + 'if (document.getElementById(\'locatie\')) {\n' + sc.slice(a, b) + '}\n' + sc.slice(b);
  return sc; })();
const FORM = between(home, '<form class="book"', '</form>');

// ---------- icons (lucide, 24 grid) ----------
const P = {
  check: '<path d="M20 6 9 17l-5-5"/>',
  plane: '<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/>',
  ship: '<path d="M2 21c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1 .6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/><path d="M19.38 20A11.6 11.6 0 0 0 21 14l-9-4-9 4c0 2.9.94 5.34 2.81 7.76"/><path d="M19 13V7a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v6"/><path d="M12 10v4"/><path d="M12 2v3"/>',
  bus: '<path d="M8 6v6"/><path d="M15 6v6"/><path d="M2 12h19.6"/><path d="M18 18h3s.5-1.7.8-2.8c.1-.4.2-.8.2-1.2 0-.4-.1-.8-.2-1.2l-1.4-5C20.1 6.8 19.1 6 18 6H4a2 2 0 0 0-2 2v10h3"/><circle cx="7" cy="18" r="2"/><path d="M9 18h5"/><circle cx="16" cy="18" r="2"/>',
  key: '<path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4"/><path d="m21 2-9.6 9.6"/><circle cx="7.5" cy="15.5" r="5.5"/>',
  calendar: '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>',
  'map-pin': '<path d="M20 10c0 4.99-5.54 10.19-7.4 11.8a1 1 0 0 1-1.2 0C9.54 20.19 4 14.99 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
  shield: '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
  clock: '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
  zap: '<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/>',
  phone: '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
  mail: '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
  car: '<path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>',
  star: '<path d="M11.5 2.3a.53.53 0 0 1 .95 0l2.31 4.68a2.12 2.12 0 0 0 1.6 1.16l5.16.76a.53.53 0 0 1 .3.9l-3.74 3.64a2.12 2.12 0 0 0-.61 1.88l.88 5.14a.53.53 0 0 1-.77.56l-4.62-2.43a2.12 2.12 0 0 0-1.97 0L6.4 21.01a.53.53 0 0 1-.77-.56l.88-5.14a2.12 2.12 0 0 0-.61-1.88L2.16 9.8a.53.53 0 0 1 .3-.9l5.16-.76a2.12 2.12 0 0 0 1.6-1.16z"/>',
  euro: '<path d="M4 10h12"/><path d="M4 14h9"/><path d="M19 6a7.7 7.7 0 0 0-5.2-2A7.9 7.9 0 0 0 6 12c0 4.4 3.5 8 7.8 8 2 0 3.8-.8 5.2-2"/>',
  info: '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
  droplet: '<path d="M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5s-3.5-4-4-6.5c-.5 2.5-2 4.9-4 6.5C6 11.1 5 13 5 15a7 7 0 0 0 7 7z"/>',
  sparkles: '<path d="M9.94 14.06 4 20"/><path d="m12 3 1.9 5.8a2 2 0 0 0 1.3 1.3L21 12l-5.8 1.9a2 2 0 0 0-1.3 1.3L12 21l-1.9-5.8a2 2 0 0 0-1.3-1.3L3 12l5.8-1.9a2 2 0 0 0 1.3-1.3z"/>',
  wrench: '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
  gift: '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5"/>',
  users: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
  'file-text': '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
  ticket: '<path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2"/><path d="M13 17v2"/><path d="M13 11v2"/>',
  'message-circle': '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
  bell: '<path d="M10.27 21a2 2 0 0 0 3.46 0"/><path d="M3.26 15.33A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.67C19.41 13.96 18 12.5 18 8A6 6 0 0 0 6 8c0 4.5-1.41 5.96-2.74 7.33"/>',
  'credit-card': '<rect width="20" height="14" x="2" y="5" rx="2"/><path d="M2 10h20"/>',
  'parking': '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 17V7h4a3 3 0 0 1 0 6H9"/>',
  'thumbs-up': '<path d="M7 10v12"/><path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z"/>',
  globe: '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
};
const ALIAS = { 'bolt': 'zap', 'user-check': 'users', 'shield-check': 'shield', 'battery-charging': 'zap', 'plug': 'zap', 'plug-zap': 'zap', 'timer': 'clock', 'car-front': 'car', 'arrow-right': null, 'chevron-down': null, plus: null, minus: null, 'square-parking': 'parking', 'map': 'map-pin', 'navigation': 'map-pin', 'badge-euro': 'euro', 'wallet': 'credit-card', 'headphones': 'phone', 'smartphone': 'phone', 'whatsapp': 'message-circle', 'message-square': 'message-circle', 'heart': 'thumbs-up', 'award': 'star', 'badge-check': 'shield', 'lock': 'shield', 'cctv': 'shield', 'camera': 'shield', 'sparkle': 'sparkles', 'spray-can': 'droplet', 'scroll-text': 'file-text', 'file': 'file-text', 'tag': 'ticket', 'percent': 'ticket', 'luggage': 'plane', 'plane-takeoff': 'plane', 'plane-landing': 'plane', 'anchor': 'ship' };
const icon = (n, size = 24) => {
  let k = n in P ? n : (n in ALIAS ? ALIAS[n] : 'check');
  if (!k) return '';
  return `<svg aria-hidden="true" width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${P[k]}</svg>`;
};
const unknownIcons = new Set();

// ---------- copy rules ----------
const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const isCaps = (s) => /[A-ZÀ-Ý]{3}/.test(s) && s === s.toUpperCase();
const ACR = ['RTM', 'EIN', 'AMS', 'BRU', 'DUS', 'BTW', 'KvK', 'FAQ', 'NS', 'EV', 'APK', 'IBAN', 'AVG', 'GDPR', 'PDF', 'NL', 'BE', 'DE', 'P+R'];
const sentence = (s) => {
  if (!isCaps(s)) return s;
  let t = s.toLowerCase();
  t = t.charAt(0).toUpperCase() + t.slice(1);
  for (const a of ACR) t = t.replace(new RegExp('\\b' + a.toLowerCase() + '\\b', 'gi'), a);
  t = t.replace(/\bv\.a\./i, 'vanaf');
  return t;
};
const clean = (s) => s
  .replace(/\s*·\s*/g, ', ')
  .replace(/(\d)\s*[—–]\s*(\d)/g, '$1 tot $2')
  .replace(/\s+[—–]\s+/g, ': ')
  .replace(/[—–]/g, ', ')
  .replace(/\s*→\s*$/,'')
  .replace(/\n+/g, ' ')
  .trim();
const txt = (s) => esc(clean(sentence(s)));

// ---------- parsing ----------
const groupsOf = (items) => { const m = new Map(); for (const it of items) { if (!m.has(it.g)) m.set(it.g, []); m.get(it.g).push(it); } return m; };
const isLabel = (it) => !it.r && it.s <= 13 && (isCaps(it.x) || /^\d{1,2}$/.test(it.x));
const T = (it) => !it.r;

function classifyGroup(g) {
  const texts = g.filter(T);
  const fl = [];
  for (let k = 0; k < texts.length - 1; k++) if (texts[k].w === 'S' && !texts[k].b && texts[k].s <= 16 && texts[k + 1].w === 'R' && texts[k + 1].s <= 16) fl.push({ l: texts[k].x, ph: texts[k + 1].x });
  if (fl.length >= 2) {
    const ttl = texts.find((t) => t.s >= 24);
    const intro = texts.find((t) => t.w === 'R' && texts.indexOf(t) === texts.indexOf(ttl) + 1);
    return { type: 'form', title: ttl && ttl.x, intro: intro && intro.x, fields: fl, submit: (texts.find((t) => t.b) || { x: 'Versturen' }).x };
  }
  const icons = g.filter((i) => i.r === 'icon');
  const big = texts.find((t) => t.s >= 32 && /[\d%+€]/.test(t.x) && t.x.length < 14);
  const label = texts.find((t) => isLabel(t) && !t.b);
  const checks = icons.filter((i) => i.x === 'check').length;
  if (label && /kort|samengevat|inbegrepen/i.test(label.x) && !texts.some((t) => t.s >= 18)) {
    return { type: 'kort', label: label.x, items: texts.filter((t) => t !== label && t.s >= 14 && t.s <= 18).map((t) => t.x) };
  }
  if (label && !texts.some((t) => t.s >= 18) && texts.filter((t) => t !== label).length >= 3 && texts.every((t) => t === label || (t.w === 'R' && t.s <= 16))) {
    return { type: 'links', label: label.x, items: texts.filter((t) => t !== label).map((t) => t.x) };
  }
  if (label && checks >= 2 && /kort|samengevat|voordelen|inbegrepen|let op|tip/i.test(label.x + ' kort')) {
    const lis = texts.filter((t) => t !== label && t.s >= 14 && t.s <= 18);
    return { type: 'kort', label: label.x, items: lis.map((t) => t.x) };
  }
  if (big && texts.length <= 4) return { type: 'stat', value: big.x, label: texts.filter((t) => t !== big).map((t) => t.x).join(' ') };
  const heads = texts.filter((t) => !isLabel(t) && t.s >= 18 && t.w !== 'R');
  const price = heads.length >= 2 ? heads.sort((a, b) => b.s - a.s)[0] : null;
  const title = heads.filter((t) => t !== price).sort((a, b) => b.s - a.s)[0] || null;
  const ic = icons.find((i) => !['arrow-right', 'chevron-down', 'chevron-right', 'plus', 'minus', 'check'].includes(i.x)) || null;
  const rest = texts.filter((t) => t !== title && t !== price);
  const links = rest.filter((t) => t.b || (isLabel(t) && icons.some((i) => i.x === 'arrow-right')));
  const tags = rest.filter((t) => isLabel(t) && !links.includes(t));
  const body = rest.filter((t) => !links.includes(t) && !tags.includes(t));
  const checkItems = checks >= 2 ? body.filter((t) => t.s <= 16) : [];
  return { type: 'card', price: price && price.x, icon: ic && ic.x, title: title && title.x, tags: tags.map((t) => t.x), body: body.filter((t) => !checkItems.includes(t)).map((t) => ({ x: t.x, s: t.s, w: t.w })), checks: checkItems.map((t) => t.x), links: links.map((t) => t.x) };
}

function parseSection(sec) {
  const items = sec.i;
  const gs = groupsOf(items);
  const flow = gs.get(0) || [];
  const out = { name: sec.n, eyebrow: null, title: null, lead: [], flow: [], groups: [], actions: [], faq: [] };
  // FAQ: plus/minus icons
  const isFaq = items.some((i) => i.r === 'icon' && (i.x === 'plus' || i.x === 'minus')) && items.filter((i) => i.r === 'icon' && i.x === 'plus').length >= 2;
  const texts = flow.filter(T);
  let ti = texts.findIndex((t) => t.s >= 28 && !(/^[\d.,%+€]+$/.test(t.x)));
  if (ti >= 0) { out.title = texts[ti].x; texts.slice(0, ti).forEach((t) => { out.eyebrow = t.x; }); }
  const after = ti >= 0 ? texts.slice(ti + 1) : texts;
  if (isFaq) {
    const seq = items;
    let cur = null;
    const skip = new Set(texts.slice(0, ti + 1));
    for (let k = 0; k < seq.length; k++) {
      const it = seq[k];
      if (skip.has(it) || (T(it) && isLabel(it))) continue;
      if (T(it) && it.s >= 17 && it.s <= 24 && it.w !== 'R') { cur = { q: it.x, a: [] }; out.faq.push(cur); continue; }
      if (T(it) && cur && it.s <= 17 && !it.b) { cur.a.push(it.x); continue; }
      if (T(it) && !cur) { if (it.b) out.actions.push(it.x); else if (it.s >= 17) out.lead.push(it.x); else if (!isLabel(it)) out.lead.push(it.x); }
    }
    return out;
  }
  out.contacts = [];
  for (let k = 0; k < flow.length - 2; k++) {
    const a = flow[k], b = flow[k + 1], c = flow[k + 2];
    if (a.r === 'icon' && T(b) && isLabel(b) && T(c) && c.s >= 17) { out.contacts.push({ icon: a.x, label: b.x, value: c.x, ref: c }); }
  }
  const cset = new Set(out.contacts.map((c) => c.ref));
  let stepNext = false;
  for (const t of after) {
    if (cset.has(t)) continue;
    if (/^\d{1,2}$/.test(t.x) && t.s >= 20) { stepNext = true; continue; }
    if (/^[—–•\-·]$/.test(t.x.trim())) { out._li = true; continue; }
    if (out._li && !(t.s >= 18 && t.w !== 'R')) { out.flow.push({ li: t.x }); out._li = false; continue; }
    out._li = false;
    if (stepNext && t.s >= 18) { out.flow.push({ step: t.x }); stepNext = false; continue; }
    if (t.b) { out.actions.push(t.x); continue; }
    if (isLabel(t)) continue;
    if (t.s >= 18.5 && t.s <= 22 && t.w === 'R') { out.lead.push(t.x); continue; }
    if (t.s >= 18 && t.w !== 'R') { out.flow.push({ h: t.x }); continue; }
    out.flow.push({ p: t.x });
  }
  // flow check list (icons in g0)
  const flowChecks = flow.filter((i) => i.r === 'icon' && i.x === 'check').length;
  if (flowChecks >= 2 && out.flow.filter((f) => f.p).length >= flowChecks) out.flowList = true;
  for (const [g, arr] of gs) { if (g === 0) continue; out.groups.push(classifyGroup(arr)); }
  for (const i of items) if (i.r === 'icon' && !(i.x in P) && !(i.x in ALIAS)) unknownIcons.add(i.x);
  return out;
}

// ---------- rendering ----------
let hid = 0;
const id = (s) => (s || 'sec').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 40) || 'sec' + (++hid);
const btnHref = (x) => /bel|085/i.test(x) ? 'tel:+31850043457' : /mail/i.test(x) ? 'mailto:info@parqpoint.nl' : /whatsapp|app ons/i.test(x) ? '#contact' : '#boeken';

function renderCard(c) {
  const ic = c.icon ? `<span class="card__icon">${icon(c.icon)}</span>` : '';
  const tags = c.tags.map((t) => `<p class="card__tag">${txt(t)}</p>`).join('');
  const price = c.price ? `<p class="card__price">${txt(c.price)}</p>` : '';
  const body = price + c.body.map((b) => b.s >= 24 ? `<p class="card__price">${txt(b.x)}</p>` : `<p>${txt(b.x)}</p>`).join('');
  const checks = c.checks.length ? `<ul class="ticks">${c.checks.map((x) => `<li>${icon('check', 18)}${txt(x)}</li>`).join('')}</ul>` : '';
  const links = c.links.map((l) => `<a class="textlink" href="${btnHref(l)}">${txt(l)}</a>`).join('');
  return `<article class="card">${ic}${c.title ? `<h3>${txt(c.title)}</h3>` : ''}${tags}${body}${checks}${links ? `<div class="card__links">${links}</div>` : ''}</article>`;
}
const ftype = (l) => /mail/i.test(l) ? 'email' : /telefoon/i.test(l) ? 'tel' : 'text';
let fidN = 0;
const renderForm = (f) => `<form class="msgform" data-endpoint="" novalidate aria-label="${txt(f.title || 'Formulier')}">${f.title ? `<p class="bookcard__title">${txt(f.title)}</p>` : ''}${f.intro ? `<p class="bookcard__text">${txt(f.intro)}</p>` : ''}<div class="msgform__fields">${f.fields.map((x) => { const i = 'f' + (++fidN); const opt = /optioneel/i.test(x.l); const big = /bericht|vraag|opmerking/i.test(x.l); return `<div class="field${big ? ' field--wide' : ''}"><label for="${i}">${txt(x.l)}</label>${big ? `<textarea id="${i}" name="${i}" rows="4" placeholder="${esc(clean(x.ph))}"${opt ? '' : ' required'}></textarea>` : `<input id="${i}" name="${i}" type="${ftype(x.l)}" placeholder="${esc(clean(x.ph))}"${opt ? '' : ' required'}>`}</div>`; }).join('')}</div><button class="btn book__submit" type="submit">${txt(f.submit)}</button><p class="book__help" aria-live="polite"></p></form>`;
const renderContacts = (cs) => `<dl class="contacts">${cs.map((c) => `<div><dt>${icon(c.icon, 20)}${txt(c.label)}</dt><dd>${/@/.test(c.value) ? `<a href="mailto:${esc(c.value)}">${esc(c.value)}</a>` : /^0\d/.test(c.value) ? `<a href="tel:+31${c.value.replace(/\D/g, '').slice(1)}">${esc(c.value)}</a>` : txt(c.value)}</dd></div>`).join('')}</dl>`;
const renderKort = (k) => `<aside class="kort"><p class="kort__title">${txt(k.label)}</p><ul class="ticks">${k.items.map((x) => `<li>${icon('check', 18)}${txt(x)}</li>`).join('')}</ul></aside>`;
const renderStats = (ss) => `<dl class="stats stats--aside">${ss.map((s) => `<div><dt>${txt(s.label)}</dt><dd>${txt(s.value)}</dd></div>`).join('')}</dl>`;

const anchor = (t) => { const m = clean(t).match(/^(artikel\s+\d+|\d+)\./i); return m ? 'h-' + id(m[1]) : id(t); };
const SLUGS = [[/d[uü]sseldorf/i, 'parkeren-dusseldorf-airport'], [/^parkeren brussel/i, 'parkeren-brussel-airport'], [/^parkeren eindhoven/i, 'parkeren-eindhoven-airport'], [/^parkeren rotterdam/i, 'parkeren-rotterdam-airport'], [/^parkeren schiphol/i, 'parkeren-schiphol'], [/^valet parke?(ren|ing)$/i, 'valet-parkeren'], [/^shuttle parkeren$/i, 'shuttle-parkeren'], [/shuttle.*zaventem/i, 'shuttle-parkeren-zaventem'], [/valet.*(zaventem|brussel)/i, 'valet-parkeren-brussel-airport'], [/valet.*eindhoven/i, 'valet-parkeren-eindhoven-airport'], [/valet.*schiphol/i, 'valet-parkeren-schiphol'], [/shuttle.*schiphol/i, 'shuttle-parkeren-schiphol'], [/shuttle.*rotterdam/i, 'shuttle-parkeren-rotterdam-airport'], [/valet.*rotterdam/i, 'valet-parkeren-rotterdam-airport'], [/auto ?service|extra/i, 'extra-services'], [/cruise/i, 'parkeren-cruise-terminal'], [/tarieven/i, 'tarieven'], [/reserver/i, 'reserveren'], [/groupon/i, 'groupon'], [/contact/i, 'contact'], [/^diensten/i, 'diensten'], [/over ons|over parq/i, 'over-ons'], [/voorwaarden/i, 'algemene-voorwaarden'], [/privacy/i, 'privacybeleid'], [/sitemap/i, 'sitemap'], [/^home/i, 'index']];
const slugFor = (t) => { for (const [r, sl] of SLUGS) if (r.test(t)) return sl + '.html'; return 'index.html'; };
const renderLinks = (l) => /inhoud/i.test(l.label)
  ? `<nav class="kort toc" aria-label="Inhoud"><p class="kort__title">Inhoud</p><ol>${l.items.map((x) => `<li><a href="#${anchor(x)}" title="${txt(x)}">${txt(x)}</a></li>`).join('')}</ol></nav>`
  : `<div class="linkcol"><h3>${txt(l.label)}</h3><ul>${l.items.map((x) => `<li><a href="${slugFor(x)}">${txt(x)}</a></li>`).join('')}</ul></div>`;
function renderFlow(s) {
  let html = '';
  if (s.flowList) {
    const ps = s.flow.filter((f) => f.p);
    return `<ul class="ticks ticks--flow">${ps.map((f) => `<li>${icon('check', 18)}${txt(f.p)}</li>`).join('')}</ul>`;
  }
  let steps = [], lis = [];
  const flushLis = () => { if (lis.length) { html += `<ul class="dashlist">${lis.map((x) => `<li>${txt(x)}</li>`).join('')}</ul>`; lis = []; } };
  const flushSteps = () => { if (steps.length) { html += `<ol class="how__steps">${steps.map((st) => `<li><h3>${txt(st.t)}</h3>${st.p.map((x) => `<p>${txt(x)}</p>`).join('')}</li>`).join('')}</ol>`; steps = []; } };
  for (const f of s.flow) {
    if (f.li) { lis.push(f.li); continue; }
    flushLis();
    if (f.step) { steps.push({ t: f.step, p: [] }); continue; }
    if (f.p && steps.length && steps[steps.length - 1].p.length === 0) { steps[steps.length - 1].p.push(f.p); continue; }
    flushSteps();
    const hl = s.title ? 'h3' : 'h2';
    html += f.h ? `<${hl} class="prose__h" id="${anchor(f.h)}">${txt(f.h)}</${hl}>` : `<p>${txt(f.p)}</p>`;
  }
  flushLis(); flushSteps();
  return html ? `<div class="prose">${html}</div>` : '';
}

function renderSection(s, n, photo, flip, cardPhotos) {
  const hId = id(s.title) + '-h';
  const head = s.title ? `<h2 id="${hId}">${txt(s.title)}</h2>` : '';
  const lead = s.lead.map((l) => `<p class="lead">${txt(l)}</p>`).join('');
  const actions = s.actions.length ? `<div class="sub-actions">${s.actions.map((a, i) => `<a class="btn${i ? ' btn--quiet' : ''}" href="${btnHref(a)}">${txt(a)}</a>`).join('')}</div>` : '';
  if (s.faq.length) {
    return `<section class="faq" id="vragen" aria-labelledby="${hId}">
  <div class="container faq__grid">
    <div class="faq__intro">
      ${head}${lead}
      <div class="faq__contact">
        <p class="faq__contact-title">Bel, app of mail ons</p>
        <a href="tel:+31850043457">${icon('phone', 20)}085 004 3457</a>
        <a href="mailto:info@parqpoint.nl">${icon('mail', 20)}info@parqpoint.nl</a>
        <a class="btn btn--quiet btn--s" href="contact.html">Neem contact op</a>
      </div>
    </div>
    <div class="faq__list">
      ${s.faq.map((f, i) => `<details${i === 0 ? ' open' : ''}><summary>${txt(f.q)}</summary><p>${f.a.length ? f.a.map(txt).join('</p><p>') : '<span class="fill" data-fill="faq">Antwoord aanvullen</span>'}</p></details>`).join('\n      ')}
    </div>
  </div>
</section>`;
  }
  const korts = s.groups.filter((g) => g.type === 'kort');
  const stats = s.groups.filter((g) => g.type === 'stat');
  const cards = s.groups.filter((g) => g.type === 'card' && (g.title || g.body.length));
  const forms = s.groups.filter((g) => g.type === 'form');
  const flow = renderFlow(s) + (s.contacts && s.contacts.length ? renderContacts(s.contacts) : '');
  const links = s.groups.filter((g) => g.type === 'links');
  const toc = links.filter((l) => /inhoud/i.test(l.label));
  const cols = links.filter((l) => !toc.includes(l));
  const aside = toc.map(renderLinks).join('') + forms.map((f) => `<div class="bookcard bookcard--light">${renderForm(f)}</div>`).join('') + korts.map(renderKort).join('') + (stats.length ? renderStats(stats) : '');
  const tone = n % 2 ? ' sub--tint' : '';
  let body;
  if (photo) {
    const p = PH[photo[0]];
    body = `<div class="media-row${flip ? ' media-row--flip' : ''}">${photoFig(p, photo[1], 'media-row__img photo--' + p.shape)}<div class="media-row__text">${head}${lead}${flow}${actions}${aside}</div></div>`;
  } else if (flow && aside) {
    body = `<div class="sub-split${forms.length ? ' sub-split--form' : ''}"><div class="sub-main">${head}${lead}${flow}${actions}</div><div class="sub-aside">${aside}</div></div>`;
  } else if (flow) {
    body = `<div class="sub-split sub-split--solo"><div class="sub-head">${head}</div><div class="sub-main">${lead}${flow}${actions}</div></div>`;
  } else {
    body = (head || lead || actions ? `<div class="split-head">${head}<div>${lead}${actions}</div></div>` : '') + (aside ? `<div class="sub-asiderow">${aside}</div>` : '');
  }
  if (cols.length) body += `<div class="linkcols">${cols.map(renderLinks).join('')}</div>`;
  if (cards.length) {
    const cols = cards.length === 4 ? 4 : cards.length % 3 === 0 ? 3 : cards.length === 1 ? 1 : 2;
    body += `<div class="cards cards--${cols}${cardPhotos ? ' cards--photo' : ''}">${cards.map((c) => cardPhotos && SVC(c.title) ? renderCard(c).replace(/<span class="card__icon">[\s\S]*?<\/span>/, '').replace('<article class="card">', `<article class="card">${SVC(c.title) ? photoFig(PH[SVC(c.title)[0]], SVC(c.title)[1], 'card__photo') : ''}`) : renderCard(c)).join('')}</div>`;
    if (flow && !aside && cards.length) body = body; // keep
  }
  return `<section class="sub${tone}" aria-labelledby="${hId}">\n  <div class="container">${body}</div>\n</section>`;
}

function parseHero(sec) {
  const texts = sec.i.filter(T);
  const h1 = texts.filter((t) => !/^[A-Z]{3}$/.test(t.x)).sort((a, b) => b.s - a.s)[0];
  const code = texts.find((t) => /^[A-Z]{3}$/.test(t.x) && t.s >= 32);
  const hi = texts.indexOf(h1);
  const pre = texts.slice(0, hi).filter((t) => t !== code && !/^gate$/i.test(t.x));
  const crumbs = pre.find((t) => /·/.test(t.x));
  const crumbList = crumbs ? [sentence(crumbs.x.split('·')[0].trim())] : null;
  const g1 = h1.g;
  const post = texts.slice(hi + 1).filter((t) => t.g === g1);
  const lead = post.filter((t) => t.s >= 17).map((t) => t.x);
  const chips = post.filter((t) => t.s < 17 && !t.b).map((t) => t.x);
  const btns = post.filter((t) => t.b).map((t) => t.x);
  const hasBook = texts.some((t) => /Kies je luchthaven|Kies je terminal|Auto inleveren/i.test(t.x));
  const other = texts.filter((t) => t.g !== g1 && !hasBook);
  return { h1: h1.x, code: code && code.x, crumbs: crumbList, lead, chips, btns, hasBook, other };
}


// ---------- photos (BYQ patterns: alternating image/text rows, split hero with image) ----------
const PH = {
  valet: { src: 'images/valet-rtm.jpg', w: 1408, h: 760, pos: '52% 50%', shape: 'land', alt: 'Een Parq Point-valet neemt de auto van een reiziger over voor de terminal' },
  garage: { src: 'images/garage.jpg', w: 572, h: 652, pos: '40% 60%', shape: 'port', alt: 'Auto’s in een rij op het overdekte terrein van Parq Point' },
  arrivals: { src: 'images/arrivals.jpg', w: 532, h: 592, pos: '50% 45%', shape: 'port', alt: 'Het aankomstbord in een terminal, Arrivals en Aankomst' },
};
// per page: [photo, slot name the client's own picture replaces]
const PLAN = (slug) => {
  if (/^(algemene|privacy|sitemap)/.test(slug)) return [];
  if (/^valet/.test(slug)) return [['valet', 'valet-overdracht'], ['arrivals', 'terminal-aankomst']];
  if (/^shuttle/.test(slug)) return [['garage', 'shuttle-terrein'], ['arrivals', 'shuttle-bus']];
  if (/cruise/.test(slug)) return [['garage', 'cruise-terrein'], ['valet', 'cruise-terminal']];
  if (/rotterdam/.test(slug)) return [['valet', 'rtm-terminal'], ['garage', 'rtm-terrein']];
  if (/^parkeren-/.test(slug)) return [['garage', 'terrein'], ['arrivals', 'terminal']];
  if (slug === 'contact') return [['arrivals', 'contact']];
  if (slug === 'tarieven') return [['garage', 'terrein'], ['arrivals', 'terminal']];
  return [['valet', 'valet-overdracht'], ['garage', 'terrein']];
};
const SVC = (t) => !t ? null : /valet/i.test(t) ? ['valet', 'card-valet'] : /shuttle/i.test(t) ? ['garage', 'card-shuttle'] : /cruise/i.test(t) ? ['arrivals', 'card-cruise'] : /extra/i.test(t) ? ['arrivals', 'card-extra'] : null;
const photoFig = (p, slot, cls) => `<figure class="photo ${cls}" data-slot="${slot}" data-alt="${esc(p.alt)}"><img src="${p.src}" width="${p.w}" height="${p.h}" alt="${esc(p.alt)}" loading="lazy" style="object-position: ${p.pos}"></figure>`;

const CRUMB = { locaties: 'index.html#locaties', diensten: 'diensten.html', info: 'over-ons.html', juridisch: 'algemene-voorwaarden.html' };
function renderHero(h, opts) {
  if (opts.book) h.hasBook = true;
  const crumbs = h.crumbs ? `<nav class="crumbs" aria-label="Kruimelpad"><ol><li><a href="index.html">Home</a></li>${h.crumbs.map((c) => `<li><a href="${CRUMB[c.toLowerCase()] || 'index.html'}">${esc(c)}</a></li>`).join('')}<li aria-current="page">${txt(h.h1)}</li></ol></nav>` : '';
  const code = h.code ? `<p class="gate"><span class="gate__code">${h.code}</span><span class="gate__label">Luchthavencode</span></p>` : '';
  const chips = h.chips.length ? `<ul class="about__safety hero__chips">${h.chips.map((c) => `<li>${icon('check', 18)}${txt(c)}</li>`).join('')}</ul>` : '';
  const btns = h.btns.length ? `<div class="sub-actions">${h.btns.map((b, i) => `<a class="btn${i ? ' btn--quiet' : ''}" href="${btnHref(b)}">${txt(b)}</a>`).join('')}</div>` : '';
  let right = '';
  if (opts.notify) {
    right = `<div class="bookcard">
      <p class="bookcard__title">${esc(opts.notify.title)}</p>
      <p class="bookcard__text">${esc(opts.notify.text)}</p>
      <form class="book book--notify" id="boeken" data-endpoint="" novalidate aria-label="${esc(opts.notify.title)}">
        <div class="field field--wide"><label for="notify-email">E-mailadres</label><input id="notify-email" name="email" type="email" autocomplete="email" required></div>
        <button class="btn book__submit" type="submit">Houd mij op de hoogte</button>
        <p class="book__help" aria-live="polite"></p>
      </form>
    </div>`;
  } else if (h.hasBook) {
    let f = FORM;
    if (opts.airport) f = f.replace(`<option value="${opts.airport}">`, `<option value="${opts.airport}" selected>`);
    right = `<div class="bookcard"><p class="bookcard__title">Bekijk je prijs</p>${f}</div>`;
  }
  if (!right && opts.heroPhoto) right = photoFig(PH[opts.heroPhoto[0]], opts.heroPhoto[1], 'photo--subhero photo--' + PH[opts.heroPhoto[0]].shape);
  const cls = right ? 'hero sub-hero' : 'hero sub-hero sub-hero--text';
  return `<section class="${cls}" id="top">
  <div class="container sub-hero__grid">
    <div class="hero__text">
      ${crumbs}${code}
      <h1>${txt(h.h1)}</h1>
      ${h.lead.map((l) => `<p class="lead">${txt(l)}</p>`).join('')}
      ${chips}${btns}
    </div>
    ${right}
  </div>
</section>`;
}

function renderTrust(sec) {
  const t = sec.i.filter(T).map((x) => x.x);
  return `<section class="trust" aria-label="Waarom Parq Point">\n  <div class="container"><ul class="trust__list">${t.map((x) => `<li>${icon('check', 20)}${txt(x)}</li>`).join('')}</ul></div>\n</section>`;
}

function renderPage(data, slug, opts = {}) {
  const secs = data.secs;
  let heroHtml = '', heroData = null, body = [], cta = null, n = 0, title = '';
  for (const sec of secs) {
    const nm = sec.n;
    const texts = sec.i.filter(T);
    if (/^hero/i.test(nm) || (!heroHtml && texts.some((t) => t.s >= 56))) { const h = parseHero(sec); heroData = h; title = h.h1; heroHtml = renderHero(h, opts); continue; }
    if (/cta/i.test(nm) || texts.some((t) => t.s >= 100)) {
      const tt = texts.filter((t) => t.s < 100);
      cta = { h: tt.find((t) => t.s >= 28), lead: tt.filter((t) => t.s >= 17 && t.s < 28 && !t.b), btns: tt.filter((t) => t.b) };
      continue;
    }
    if (sec.i.every((i) => i.r === 'icon' ? i.x === 'check' : i.s <= 16) && texts.length <= 6 && texts.length >= 2 && !texts.some((t) => t.s >= 28)) { body.push(renderTrust(sec)); continue; }
    if (/review|ervaring|trustindex/i.test(nm + texts.map((t) => t.x).join(' ').slice(0, 300)) && texts.length < 10) {
      const s = parseSection(sec);
      body.push(`<section class="reviews" id="ervaringen" aria-labelledby="rev-h">
  <div class="container reviews__grid">
    <div><h2 id="rev-h">${txt(s.title || 'Wat reizigers zeggen')}</h2>${s.lead.map((l) => `<p class="lead">${txt(l)}</p>`).join('')}<p class="reviews__source">Google-reviews, live via Trustindex.</p></div>
    <div class="reviews__widget" data-widget="trustindex"><p><span class="fill" data-fill="reviews">Hier laadt de bestaande Google-reviewwidget van Trustindex.</span></p></div>
  </div>
</section>`);
      continue;
    }
    const s = parseSection(sec);
    if (!s.lead.length && !s.flow.length && !s.groups.length && !s.faq.length && !(s.contacts && s.contacts.length)) { console.error('skip empty section', slug, s.title); continue; }
    if (opts.transform) opts.transform(s, sec);
    body.push({ s, n: n++ });
  }
  // place photos: text hero gets one; media rows on text sections, never two photo blocks in a row
  const plan = PLAN(slug).slice();
  const heroHasRight = !!(opts.notify || opts.book || /class="bookcard"/.test(heroHtml));
  if (!heroHasRight && plan.length && slug !== 'diensten') { opts.heroPhoto = plan.shift(); heroHtml = renderHero(heroData, opts); }
  let lastPhoto = opts.heroPhoto ? -1 : -3, flip = false;
  const fits = (s) => !s.faq.length && !s.groups.some((g) => g.type === 'form' || g.type === 'card' || (g.type === 'links' && !/inhoud/i.test(g.label))) && (s.lead.length || s.flow.length) && s.title;
  body = body.map((b, i) => {
    if (typeof b === 'string') return b;
    let ph = null;
    const svc = b.s.groups.filter((g) => g.type === 'card' && SVC(g.title)).length >= 2;
    if (plan.length && i - lastPhoto >= 2 && svc) { plan.shift(); lastPhoto = i; return renderSection(b.s, b.n, null, false, true); }
    if (plan.length && i - lastPhoto >= 2 && fits(b.s)) { ph = plan.shift(); lastPhoto = i; }
    const out = renderSection(b.s, b.n, ph, flip); if (ph) flip = !flip; return out;
  });
  const close = cta ? `<div class="foot__close">
      <h2>${txt(cta.h ? cta.h.x : 'Klaar om te parkeren?')}</h2>
      ${cta.lead.map((l) => `<p class="lead">${txt(l.x)}</p>`).join('')}
      <div class="foot__actions">${(cta.btns.length ? cta.btns : [{ x: 'Bekijk prijzen' }]).map((b, i) => `<a class="btn${i ? ' btn--quiet' : ''}" href="${btnHref(b.x)}">${txt(b.x)}</a>`).join('')}</div>
    </div>` : '';
  const desc = (secs[0] && secs[0].i.find((i) => !i.r && i.s >= 17 && i.s < 28)) || { x: '' };
  const html = `<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>${esc(clean(opts.title || title))}, Parq Point</title>
<meta name="description" content="${esc(clean(desc.x)).replace(/"/g, '&quot;')}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Geist+Mono:wght@500&display=swap">
<link rel="stylesheet" href="sub.css">
<script>document.documentElement.classList.add('js');</script>
</head>
<body class="subpage">
<a class="skip" href="#main">Naar de inhoud</a>

${NAV}

<main id="main">

${heroHtml}

${body.join('\n\n')}

</main>

<footer class="foot" id="contact">
  <div class="container">
    ${close}

    ${FOOT_MAST}

    ${FOOT_LEGAL}
  </div>
</footer>

${SCRIPT}
</body>
</html>
`;
  fs.writeFileSync(path.join(ROOT, slug + '.html'), html);
  return { slug, unknownIcons: [...unknownIcons] };
}

module.exports = { renderPage, parseSection, parseHero, icon, txt, clean, esc };

if (require.main === module) {
  const [fid, slug, airport] = process.argv.slice(2);
  const data = JSON.parse(fs.readFileSync(path.join(DATA, fid.replace(':', '-') + '.json'), 'utf8'));
  console.log(renderPage(data, slug, { airport }));
}

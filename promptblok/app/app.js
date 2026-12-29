const $ = i => document.getElementById(i), B = DATA.blokken, op = id => B.find(b => b.id === id);
const FONTS = ['Inter', 'Manrope', 'DM Sans', 'Figtree', 'Space Grotesk', 'Sora', 'Archivo', 'Outfit', 'Fraunces', 'Playfair Display', 'Lora'];
const PRESETS = [
  ['Atelier', { accent: '#2c4a3b', ink: '#1d211e', paper: '#ffffff', kop: 'Archivo', tekst: 'Figtree', radius: 4 }],
  ['Fris', { accent: '#1746d1', ink: '#0c1730', paper: '#ffffff', kop: 'Manrope', tekst: 'Manrope', radius: 14 }],
  ['Uitgesproken', { accent: '#ff5a36', ink: '#1b1413', paper: '#ffffff', kop: 'Space Grotesk', tekst: 'DM Sans', radius: 0 }],
  ['Zacht', { accent: '#8a3b5c', ink: '#2e1b25', paper: '#fdf3f5', kop: 'Fraunces', tekst: 'DM Sans', radius: 28 }],
  ['Nacht', { accent: '#c6f24e', ink: '#f1f3ee', paper: '#14171a', kop: 'Sora', tekst: 'Inter', radius: 10 }],
];
const KEY = 'promptblok-1';
let S = { naam: '', over: '', stack: 'react', modus: 'eigen', code: true, stapel: [], ...PRESETS[2][1] };
let cat = 'Alles', open = null, breedte = 1280, tab = 'prompt', wens = {}, tijd;

const bewaar = () => { try { localStorage.setItem(KEY, JSON.stringify({ ...S, wens })); } catch {} };
function laad(d) {
  try { d = d || JSON.parse(localStorage.getItem(KEY)); } catch {}
  if (!d) return;
  const { wens: w, ...rest } = d;
  for (const k in S) if (typeof rest[k] === typeof S[k]) S[k] = rest[k];
  S.stapel = S.stapel.filter(op); if (!STACKS[S.stack]) S.stack = 'react';
  wens = w || {};
}

// Voorbeelden: elk blok in een eigen shadow root, zodat stijlen elkaar niet raken.
const vel = new CSSStyleSheet();
const bladen = new Map();
const blad = b => bladen.get(b.id) || (() => { const s = new CSSStyleSheet(); s.replaceSync(b.css); bladen.set(b.id, s); return s; })();
const basis = new CSSStyleSheet(); basis.replaceSync(DATA.basis);
function teken(host, blokken, inert) {
  const r = host.shadowRoot || host.attachShadow({ mode: 'open' });
  r.adoptedStyleSheets = [vel, basis, ...new Set(blokken.map(blad))];
  r.innerHTML = blokken.map(b => vul(b.html, S.naam)).join('');
  if (inert) host.inert = true;
  else if (!host.dataset.k) { host.dataset.k = 1; r.addEventListener('submit', e => e.preventDefault()); r.addEventListener('click', e => e.target.closest('a') && e.preventDefault()); }
}
function pas(kijk) {
  const h = kijk.firstElementChild, b = op(kijk.dataset.id), w = b.el ? 440 : 1200;
  h.style.width = w + 'px';
  const W = kijk.clientWidth, H = kijk.clientHeight, m = b.el ? 14 : 0, k = Math.min((W - 2 * m) / w, (H - 2 * m) / h.offsetHeight, 1);
  h.style.transform = `scale(${k})`; h.style.left = (W - w * k) / 2 + 'px'; h.style.top = (H - h.offsetHeight * k) / 2 + 'px';
}
const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting && !e.target.dataset.klaar) { e.target.dataset.klaar = 1; teken(e.target.firstElementChild, [op(e.target.dataset.id)], true); pas(e.target); } }), { rootMargin: '600px' });
const ro = new ResizeObserver(es => es.forEach(e => e.target.id === 'groot' ? pasGroot() : e.target.dataset.klaar && pas(e.target)));

function stijl() {
  vel.replaceSync(`:host{display:block;container-type:inline-size;background:var(--paper);\n${tokens(S)}\n}`);
  const t = stijlVan(S), f = [...new Set([t.kop, t.tekst])];
  let l = $('fonts'); if (!l) { l = document.createElement('link'); l.id = 'fonts'; l.rel = 'stylesheet'; document.head.append(l); }
  const url = 'https://fonts.googleapis.com/css2?' + f.map(x => `family=${x.replaceAll(' ', '+')}:wght@400;500;600;700`).join('&') + '&display=swap';
  if (l.href !== url) { l.onload = () => document.fonts.ready.then(herpas); l.href = url; }
}
const kijkers = () => document.querySelectorAll('.kijk[data-klaar]');
function herpas() { kijkers().forEach(pas); if (open) pasGroot(); }

function paneel() {
  document.querySelectorAll('[data-s]').forEach(e => { const v = S[e.dataset.s]; if (e.type === 'checkbox') e.checked = v; else if (e.value !== String(v)) e.value = v; });
  $('m-' + S.modus).checked = true;
  const sk = S.modus === 'skelet';
  $('stijl').hidden = sk;
  $('uitleg').textContent = sk ? 'Je AI-tool neemt de stijl van je bestaande project over.' : 'Je kleuren en lettertypen gaan mee in de prompt.';
  $('presets').innerHTML = PRESETS.map(([n, p], i) => `<button data-p="${i}" title="${n}" aria-label="${n}" aria-pressed="${Object.keys(p).every(k => p[k] === S[k])}"><i style="background:${p.accent}"></i><i style="background:${p.paper}"></i></button>`).join('');
  const c = contrast(S.ink, S.paper);
  $('contrast').textContent = c < 4.5 ? `Tekst op vlak is slecht leesbaar (${c.toFixed(1).replace('.', ',')}:1). Kies minimaal 4,5:1.` : '';
}
function lijstUit() {
  const cats = ['Alles', ...new Set(B.map(b => b.cat))];
  $('filters').innerHTML = cats.map(c => `<button data-c="${c}" aria-pressed="${c === cat}">${c} ${c === 'Alles' ? B.length : B.filter(b => b.cat === c).length}</button>`).join('');
  const q = $('zoek').value.toLowerCase().trim().split(/\s+/);
  let n = 0;
  document.querySelectorAll('article').forEach(a => {
    const b = op(a.dataset.id), t = [b.naam, b.cat, b.wat, b.gedrag, b.id].join(' ').toLowerCase();
    a.hidden = !((cat === 'Alles' || b.cat === cat) && q.every(w => t.includes(w))); n += !a.hidden;
  });
  $('niets').hidden = n > 0;
}
function stapelUit() {
  const n = S.stapel.length;
  $('stapel').hidden = !n;
  $('aantal').textContent = n === 1 ? '1 blok op je pagina' : `${n} blokken op je pagina`;
  $('namen').textContent = S.stapel.map(i => op(i).naam).join(', ');
  document.querySelectorAll('[data-plus]').forEach(b => { const i = S.stapel.includes(b.dataset.plus); b.className = i ? 'in' : ''; b.textContent = i ? 'Op pagina' : 'Voeg toe'; b.setAttribute('aria-pressed', i); });
}
const huidig = () => open === 'pagina' ? S.stapel.map(op) : [op(open)];
function uitvoer() {
  const b = huidig();
  $('uitvoer').textContent = tab === 'prompt' ? maakPrompt(b, S, wens[open]) : tab === 'html' ? b.map(x => vul(x.html, S.naam)).join('\n\n') : maakCss(b, S);
  $('dkopie').textContent = 'Kopieer ' + { prompt: 'prompt', html: 'HTML', css: 'CSS' }[tab];
  document.querySelectorAll('[data-t]').forEach(x => x.setAttribute('aria-pressed', x.dataset.t === tab));
}
function pasGroot() {
  const g = $('groot'), doos = g.firstElementChild; if (!doos) return;
  const h = doos.firstElementChild, w = op(open)?.el ? Math.min(breedte, 480) : breedte, st = getComputedStyle(g), k = Math.min(1, (g.clientWidth - parseFloat(st.paddingLeft) * 2) / w);
  h.style.width = w + 'px'; h.style.transform = `scale(${k})`;
  doos.style.width = w * k + 'px'; doos.style.height = h.offsetHeight * k + 'px';
}
const hoogte = new ResizeObserver(pasGroot);
function detail(vers = true) {
  if (open === 'pagina' && !S.stapel.length) return $('detail').close();
  const pg = open === 'pagina';
  $('dnaam').textContent = pg ? 'Jouw pagina' : op(open).naam;
  $('dstapel').hidden = pg; $('dstapel').textContent = S.stapel.includes(open) ? 'Haal van pagina' : 'Voeg toe aan pagina';
  $('volgorde').innerHTML = pg ? S.stapel.map((id, i) => `<li><span>${op(id).naam}</span><button data-v="${i},-1" aria-label="${op(id).naam} omhoog" ${i ? '' : 'disabled'}>↑</button><button data-v="${i},1" aria-label="${op(id).naam} omlaag" ${i < S.stapel.length - 1 ? '' : 'disabled'}>↓</button><button data-v="${i},0" aria-label="${op(id).naam} verwijderen">×</button></li>`).join('') : '';
  document.querySelectorAll('[data-w]').forEach(x => x.setAttribute('aria-pressed', +x.dataset.w === breedte));
  if (vers) { $('wens').value = wens[open] || ''; $('groot').innerHTML = '<div><div></div></div>'; const h = $('groot').firstElementChild.firstElementChild; hoogte.disconnect(); hoogte.observe(h); teken(h, huidig()); }
  if (!$('detail').open) $('detail').showModal();
  pasGroot(); uitvoer();
}
function toast(t, terug) {
  const e = $('toast'), k = e.querySelector('button'); e.querySelector('span').textContent = t; k.hidden = !terug; k.onclick = () => { terug(); e.hidePopover(); };
  // In de dialog zetten, anders is de knop onbereikbaar zolang het venster open is.
  if (e.matches(':popover-open')) e.hidePopover();
  ($('detail').open ? $('detail') : document.body).append(e); e.showPopover();
  clearTimeout(tijd); tijd = setTimeout(() => e.matches(':popover-open') && e.hidePopover(), terug ? 6000 : 2200);
}
async function kopieer(tekst, wat, knop) {
  try { await navigator.clipboard.writeText(tekst); }
  catch {
    if (!$('detail').open) { open = knop.dataset.kop || 'pagina'; tab = 'prompt'; detail(); }
    getSelection().selectAllChildren($('uitvoer')); return toast('Kopiëren is geblokkeerd. De tekst is geselecteerd: druk op Ctrl+C of Cmd+C.');
  }
  knop.classList.add('ok'); setTimeout(() => knop.classList.remove('ok'), 1400);
  toast(`${wat} gekopieerd`);
}
function wissel(id) { S.stapel = S.stapel.includes(id) ? S.stapel.filter(x => x !== id) : [...S.stapel, id]; stapelUit(); bewaar(); }
function wijzig(naamAnders) {
  stijl(); paneel(); bewaar();
  if (naamAnders) kijkers().forEach(k => teken(k.firstElementChild, [op(k.dataset.id)], true));
  herpas();
}

$('stack').innerHTML = Object.entries(STACKS).map(([k, v]) => `<option value="${k}">${v[0]}</option>`).join('');
$('kop').innerHTML = $('tekst').innerHTML = FONTS.map(f => `<option>${f}</option>`).join('');
$('raster').innerHTML = B.map(b => `<article data-id="${b.id}"><button class="kijk" data-id="${b.id}" aria-label="Bekijk ${b.naam}"><div></div></button><h3>${b.naam}</h3><div class="rij"><button class="hoofd" data-kop="${b.id}">Kopieer prompt</button><button data-plus="${b.id}"></button></div></article>`).join('');

$('project').addEventListener('input', e => {
  const k = e.target.dataset.s;
  if (e.target.name === 'modus') S.modus = e.target.value;
  else if (k) S[k] = e.target.type === 'checkbox' ? e.target.checked : e.target.type === 'range' ? +e.target.value : e.target.value;
  wijzig(k === 'naam');
});
$('presets').onclick = e => { const b = e.target.closest('[data-p]'); if (!b) return; const i = b.dataset.p; Object.assign(S, PRESETS[i][1]); wijzig(); $('presets').children[i].focus(); };
$('filters').onclick = e => { const b = e.target.closest('[data-c]'); if (b) { cat = b.dataset.c; lijstUit(); document.querySelector(`[data-c="${cat}"]`).focus(); } };
$('zoek').oninput = () => { cat = 'Alles'; lijstUit(); };
$('wisfilter').onclick = () => { $('zoek').value = ''; cat = 'Alles'; lijstUit(); };
$('raster').onclick = e => {
  const b = e.target.closest('button'); if (!b) return;
  if (b.dataset.kop) kopieer(maakPrompt([op(b.dataset.kop)], S, wens[b.dataset.kop]), 'Prompt', b);
  else if (b.dataset.plus) wissel(b.dataset.plus);
  else { open = b.dataset.id; tab = 'prompt'; detail(); }
};
$('bekijk').onclick = () => { open = 'pagina'; tab = 'prompt'; detail(); };
$('kopieerstapel').onclick = e => kopieer(maakPrompt(S.stapel.map(op), S, wens.pagina), 'Paginaprompt', e.currentTarget);
$('dicht').onclick = () => $('detail').close();
$('detail').onclose = () => { document.body.append($('toast')); open = null; };
$('maten').onclick = e => { if (e.target.dataset.w) { breedte = +e.target.dataset.w; detail(false); } };
$('tabs').onclick = e => { if (e.target.dataset.t) { tab = e.target.dataset.t; uitvoer(); } };
$('wens').oninput = e => { wens[open] = e.target.value; tab = 'prompt'; uitvoer(); bewaar(); };
$('dkopie').onclick = e => kopieer($('uitvoer').textContent, { prompt: 'Prompt', html: 'HTML', css: 'CSS' }[tab], e.currentTarget);
$('dstapel').onclick = () => { wissel(open); detail(false); };
$('volgorde').onclick = e => {
  const v = e.target.dataset.v; if (!v) return;
  const [i, d] = v.split(',').map(Number), oud = [...S.stapel];
  if (d) [S.stapel[i], S.stapel[i + d]] = [S.stapel[i + d], S.stapel[i]]; else S.stapel.splice(i, 1);
  const na = () => { stapelUit(); bewaar(); if (open) detail(); };
  na();
  if (!d) toast('Blok verwijderd', () => { S.stapel = oud; na(); });
  else { const li = $('volgorde').children[i + d], k = li.querySelector(`[data-v="${i + d},${d}"]`); (k.disabled ? li.querySelector('button:not(:disabled)') : k).focus(); }
};

function start(d) {
  laad(d && d.stack ? d : null);
  if (innerWidth <= 820) $('project').open = false;
  stijl(); paneel(); lijstUit(); stapelUit();
  document.querySelectorAll('.kijk').forEach(k => { io.observe(k); ro.observe(k); }); ro.observe($('groot'));
}
matchMedia('(max-width:820px)').onchange = e => { $('project').open = !e.matches; };
const hot = window.claude?.hot;
hot?.snapshot?.(() => ({ ...S, wens }));
hot?.ready ? hot.ready(start) : start(hot?.data);

// Branded 1600x900 blog covers. Usage: node make.js  (writes cover-*.jpg next to this file)
const { chromium } = require('playwright');
const path = require('path');
const dir = __dirname;
const f = (n) => require('fs').readFileSync(path.join(dir, n)).toString('base64');

const C = { base: '#0D3B3B', base2: '#124343', base3: '#082525', accent: '#E7EFB1', hi: '#C94A28', cream: '#F5F3EB', muted: '#B8B5AE' };

const art = {
  kosten: `
    <div class="card" style="top:150px;right:120px;width:430px">
      <div class="lbl">Offerte A</div><div class="big">€ 800</div><div class="row"><span>Aanvragen per maand</span><b>0</b></div>
    </div>
    <div class="card hi" style="top:390px;right:220px;width:470px">
      <div class="lbl">Offerte B</div><div class="big">€ 6.000</div><div class="row"><span>Aanvragen per maand</span><b>+3</b></div>
      <div class="bar"><i style="width:78%"></i></div><div class="row small"><span>Terugverdiend na</span><b>2 opdrachten</b></div>
    </div>`,
  lekken: `
    <svg class="svg" viewBox="0 0 600 640" style="top:120px;right:110px;width:560px">
      <path d="M40 40 H560 L380 330 V560 H220 V330 Z" fill="none" stroke="${C.cream}" stroke-width="4" stroke-linejoin="round" opacity=".9"/>
      <g fill="${C.hi}">
        <circle cx="110" cy="140" r="14"/><circle cx="96" cy="196" r="10"/><circle cx="88" cy="244" r="7"/>
        <circle cx="500" cy="150" r="14"/><circle cx="514" cy="206" r="10"/><circle cx="522" cy="252" r="7"/>
        <circle cx="390" cy="420" r="11"/><circle cx="410" cy="468" r="7"/>
      </g>
      <g fill="${C.accent}"><circle cx="300" cy="610" r="18"/></g>
      <text x="300" y="20" fill="${C.muted}" font-family="Manrope" font-size="22" text-anchor="middle">bezoekers</text>
    </svg>`,
  profiel: `
    <div class="map" style="top:110px;right:110px;width:520px;height:300px">
      <div class="pin" style="left:120px;top:90px"></div><div class="pin" style="left:300px;top:60px"></div><div class="pin hi" style="left:240px;top:170px"></div>
    </div>
    <div class="card hi" style="top:440px;right:110px;width:520px">
      <div class="row"><b style="font-size:30px">Jouw bedrijf</b><span class="stars">★★★★★</span></div>
      <div class="row small"><span>Kozijnen · Amersfoort</span><b>Bellen · Route</b></div>
    </div>`,
  reviews: `
    <div class="card" style="top:150px;right:150px;width:500px">
      <div class="stars" style="font-size:44px">★★★★★</div>
      <div class="quote">“Netjes gewerkt, in één dag klaar. Echt een aanrader.”</div>
      <div class="row small"><span>Sandra · 2 dagen geleden</span></div>
    </div>
    <div class="card hi" style="top:470px;right:240px;width:440px">
      <div class="row"><span style="font-size:26px">Reviews deze maand</span><b style="font-size:44px">+12</b></div>
    </div>`,
  leads: `
    <svg class="svg" viewBox="0 0 620 620" style="top:130px;right:90px;width:600px">
      <circle cx="90" cy="310" r="26" fill="${C.cream}"/>
      <g stroke="${C.muted}" stroke-width="3" fill="none" opacity=".75">
        <path d="M116 300 C260 300 300 90 470 90"/><path d="M116 305 C260 305 320 210 470 210"/><path d="M116 315 C260 315 320 410 470 410"/>
      </g>
      <g fill="${C.base2}" stroke="${C.muted}" stroke-width="2"><circle cx="500" cy="90" r="30"/><circle cx="500" cy="210" r="30"/><circle cx="500" cy="410" r="30"/></g>
      <path d="M116 320 C240 330 300 530 470 530" stroke="${C.accent}" stroke-width="6" fill="none"/>
      <circle cx="505" cy="530" r="40" fill="${C.accent}"/>
      <text x="505" y="539" fill="${C.base3}" font-family="Manrope" font-weight="700" font-size="24" text-anchor="middle">jij</text>
    </svg>`
};

const posts = [
  { slug: 'wat-kost-een-website-laten-maken', cat: 'Kosten en keuzes', title: 'Wat kost een website laten maken?', art: 'kosten' },
  { slug: 'website-levert-geen-aanvragen-op', cat: 'Website en conversie', title: 'Waarom je website geen aanvragen oplevert', art: 'lekken' },
  { slug: 'google-bedrijfsprofiel-optimaliseren', cat: 'Lokaal gevonden worden', title: 'Google Bedrijfsprofiel optimaliseren', art: 'profiel' },
  { slug: 'meer-google-reviews-krijgen', cat: 'Lokaal gevonden worden', title: 'Meer Google-reviews krijgen', art: 'reviews' },
  { slug: 'leads-kopen-of-eigen-aanvragen', cat: 'Kosten en keuzes', title: 'Leads kopen of eigen aanvragen?', art: 'leads' },
];

const page = (p) => `<!doctype html><html><head><meta charset="utf-8"><style>
@font-face{font-family:NM;src:url(data:font/woff2;base64,${f('neuemontreal-bold-webfont.woff2')});font-weight:700}
@font-face{font-family:Manrope;src:url(data:font/ttf;base64,${f('manrope-500.ttf')});font-weight:500}
@font-face{font-family:Manrope;src:url(data:font/ttf;base64,${f('manrope-700.ttf')});font-weight:700}
*{box-sizing:border-box;margin:0}
body{width:1600px;height:900px;overflow:hidden;background:${C.base3};font-family:Manrope,sans-serif;color:${C.cream};position:relative}
body::before{content:"";position:absolute;inset:0;background:radial-gradient(900px 600px at 85% 30%,rgba(231,239,177,.10),transparent 60%),radial-gradient(700px 500px at 10% 110%,rgba(201,74,40,.16),transparent 60%)}
.txt{position:absolute;left:110px;top:0;bottom:0;width:720px;display:flex;flex-direction:column;justify-content:center;gap:34px}
.eb{font-size:22px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:${C.accent}}
h1{font-family:NM,sans-serif;font-weight:700;font-size:84px;line-height:.98;letter-spacing:-.035em;text-transform:uppercase;text-wrap:balance}
.brand{position:absolute;left:110px;bottom:70px;font-size:22px;color:${C.muted};font-weight:500}
.card{position:absolute;background:${C.base2};border-radius:26px;padding:34px 38px;box-shadow:0 30px 80px rgba(0,0,0,.35);border:1px solid rgba(245,243,235,.08)}
.card.hi{background:${C.cream};color:${C.base3}}
.lbl{font-size:20px;letter-spacing:.1em;text-transform:uppercase;opacity:.7;font-weight:700}
.big{font-family:NM;font-size:76px;font-weight:700;letter-spacing:-.03em;margin:8px 0 18px}
.row{display:flex;justify-content:space-between;align-items:center;gap:20px;font-size:24px}
.row.small{font-size:20px;opacity:.75;margin-top:14px}
.bar{height:12px;border-radius:99px;background:rgba(8,37,37,.12);margin-top:22px;overflow:hidden}.bar i{display:block;height:100%;background:${C.hi};border-radius:99px}
.stars{color:#E9B949;letter-spacing:4px;font-size:30px}
.quote{font-size:30px;line-height:1.3;margin:18px 0 6px;font-weight:500}
.svg{position:absolute}
.map{position:absolute;border-radius:26px;background:${C.base2};border:1px solid rgba(245,243,235,.08);overflow:hidden;
 background-image:linear-gradient(rgba(245,243,235,.06) 2px,transparent 2px),linear-gradient(90deg,rgba(245,243,235,.06) 2px,transparent 2px);background-size:64px 64px}
.pin{position:absolute;width:44px;height:44px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);background:${C.muted}}
.pin.hi{background:${C.hi};width:62px;height:62px}
</style></head><body>
<div class="txt"><div class="eb">${p.cat}</div><h1>${p.title}</h1></div>
<div class="brand">Mr. Webdesign · Blog</div>
${art[p.art]}
</body></html>`;

(async () => {
  const b = await chromium.launch();
  const pg = await b.newPage({ viewport: { width: 1600, height: 900 } });
  for (const p of posts) {
    await pg.setContent(page(p), { waitUntil: 'networkidle' });
    await pg.evaluate(() => document.fonts.ready);
    await pg.screenshot({ path: path.join(dir, `cover-${p.slug}.jpg`), type: 'jpeg', quality: 88 });
    console.log('ok', p.slug);
  }
  await b.close();
})();

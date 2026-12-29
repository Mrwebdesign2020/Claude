// Bouwt blokken + app tot één bestand: dist/index.html (geen dependencies).
import { readFileSync as r, writeFileSync, mkdirSync } from 'node:fs';
import een from './blokken/secties-1.mjs';
import twee from './blokken/secties-2.mjs';
import elementen from './blokken/elementen.mjs';
const lees = p => r(new URL(p, import.meta.url), 'utf8');
const blokken = [...een, ...twee, ...elementen], gezien = new Set();
for (const b of blokken) {
  for (const k of ['id', 'naam', 'cat', 'wat', 'gedrag', 'html', 'css']) if (!b[k]) throw Error(`${b.id}: ${k} ontbreekt`);
  if (gezien.has(b.id)) throw Error(`dubbel id: ${b.id}`);
  gezien.add(b.id);
  if (!b.html.includes(`blok ${b.el ? 'element ' : ''}${b.id}`) || !b.css.includes(`.${b.id} {`)) throw Error(`${b.id}: class moet gelijk zijn aan id`);
}
const data = JSON.stringify({ basis: lees('blokken/basis.css').trim(), blokken }).replace(/</g, '\\u003c');
const uit = lees('app/index.html')
  .replace('/*CSS*/', () => lees('app/app.css'))
  .replace('/*DATA*/', () => `const DATA = ${data};`)
  .replace('/*PROMPT*/', () => lees('app/prompt.js'))
  .replace('/*APP*/', () => lees('app/app.js'));
mkdirSync(new URL('dist/', import.meta.url), { recursive: true });
writeFileSync(new URL('dist/index.html', import.meta.url), uit);
console.log(`${blokken.length} blokken, ${Math.round(uit.length / 1024)} kB`);

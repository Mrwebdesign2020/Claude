// Zet blokken + projectinstellingen om in een prompt.
const STACKS = {
  react: ['React + Tailwind', 'Maak een React-component in TypeScript met Tailwind-klassen. Zet herhaalde inhoud in een array boven het component. Vertaal de containerqueries naar Tailwind-varianten.'],
  next: ['Next.js + Tailwind', 'Maak een Server Component in TypeScript met Tailwind-klassen. Gebruik "use client" alleen voor het deel dat interactie nodig heeft. Gebruik next/image en next/link.'],
  vue: ['Vue / Nuxt', 'Maak een Single File Component met <script setup lang="ts"> en scoped styles.'],
  astro: ['Astro', 'Maak een .astro-component met scoped styles. Voeg alleen JavaScript toe waar het gedrag erom vraagt.'],
  html: ['HTML + CSS', 'Gebruik semantische HTML en gewone CSS, zonder framework of buildstap.'],
  wp: ['WordPress-blokthema', 'Maak een block pattern in de map patterns met kernblokken, zodat de klant alles in de editor kan aanpassen. Zet kleuren en lettertypen in theme.json. Gebruik eigen CSS alleen voor wat kernblokken niet kunnen.'],
  shopify: ['Shopify-sectie', 'Maak een Liquid-sectie met een schema. Maak teksten, beelden, links en herhaalde items aanpasbaar via settings en blocks, en voeg een preset toe.'],
};
const SKELET = { accent: '#3f3f46', ink: '#27272a', paper: '#ffffff', radius: 6, kop: 'Inter', tekst: 'Inter' };
const lum = h => { const c = [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16) / 255).map(v => v <= .03928 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4); return .2126 * c[0] + .7152 * c[1] + .0722 * c[2]; };
const contrast = (a, b) => { const [x, y] = [lum(a), lum(b)].sort((p, q) => q - p); return (x + .05) / (y + .05); };
const stijlVan = s => s.modus === 'skelet' ? SKELET : s;
function tokens(s) {
  const t = stijlVan(s), op = contrast(t.accent, '#ffffff') >= 4.5 || contrast(t.accent, '#ffffff') > contrast(t.accent, '#111111') ? '#ffffff' : '#111111';
  return `  --accent: ${t.accent};
  --on-accent: ${op};
  --ink: ${t.ink};
  --paper: ${t.paper};
  --soft: color-mix(in srgb, var(--ink) 6%, var(--paper));
  --line: color-mix(in srgb, var(--ink) 18%, var(--paper));
  --muted: color-mix(in srgb, var(--ink) 70%, var(--paper));
  --radius: ${t.radius}px;
  --font-head: "${t.kop}", sans-serif;
  --font-body: "${t.tekst}", sans-serif;`;
}
const vul = (html, naam) => html.replaceAll('{{naam}}', naam.replace(/[&<>"]/g, c => `&#${c.charCodeAt(0)};`) || 'Jouw merk');
function maakPrompt(blokken, s, wens = '') {
  const pagina = blokken.length > 1, skelet = s.modus === 'skelet', b0 = blokken[0], uit = [];
  uit.push(pagina
    ? `Bouw een pagina met deze ${blokken.length} onderdelen, in deze volgorde: ${blokken.map(b => b.naam).join(', ')}.`
    : `Bouw dit onderdeel: ${b0.naam}.`);
  uit.push(`## Project\n${s.naam ? `- Naam: ${s.naam}\n` : ''}${s.over ? `- Waar het over gaat: ${s.over}\n` : ''}- Techniek: ${STACKS[s.stack][0]}. ${STACKS[s.stack][1]}`);
  if (wens.trim()) uit.push(`## Mijn aanpassingen\nDeze gaan voor op de rest van de prompt.\n${wens.trim()}`);
  uit.push('## Wat je bouwt\n' + blokken.map((b, i) => `${pagina ? `### ${i + 1}. ${b.naam}\n` : ''}- Opbouw: ${b.wat}\n- Gedrag: ${b.gedrag}`).join('\n\n'));
  uit.push(skelet
    ? `## Stijl\nNeem de stijl over van mijn bestaande project. Zoek eerst de kleuren, lettertypen, afrondingen en knoppen op die er al zijn en gebruik die.${s.code ? ' De grijstinten in de referentie zijn alleen een skelet.' : ''} Heeft het project nog geen stijl, stel dan eerst een palet en lettertype voor.`
    : `## Stijl\nGebruik deze waarden als design tokens. Bestaan er al tokens met dezelfde rol, werk dan daarmee.\n\n\`\`\`css\n:root {\n${tokens(s)}\n}\n\`\`\``);
  uit.push(`## Regels
- Kijk eerst welke componenten het project al heeft en hergebruik die.
- Schrijf alle voorbeeldteksten om naar mijn project. Verzin geen reviews, cijfers, prijzen of klantnamen: laat een herkenbare plek open en zeg mij wat er nog moet komen.
- Vervang elk vlak met de class "beeld" door een echte afbeelding met passende alt-tekst, of laat de plek herkenbaar open.
- Het werkt vanaf 360px breed zonder horizontaal scrollen van de pagina.
- Alles is met het toetsenbord te bedienen, focus is zichtbaar en tekstcontrast is minimaal 4,5:1.
- Voeg geen extra libraries of onderdelen toe waar ik niet om vraag.${pagina ? '\n- Maak per onderdeel een eigen component of bestand. Gebruik één h1 op de pagina.' : ''}`);
  if (s.code) uit.push(`## Referentie\nDit is de bedoelde opbouw en verhouding. Vertaal het naar mijn techniek in plaats van het letterlijk te plakken.\n\n\`\`\`html\n${blokken.map(b => vul(b.html, s.naam)).join('\n\n')}\n\`\`\`\n\n\`\`\`css\n${maakCss(blokken, s, false)}\n\`\`\``);
  uit.push(`## Controle\nBekijk het resultaat op 1280px en 390px breed en herstel wat niet klopt. Vertel daarna kort welke bestanden je hebt gemaakt en wat ik nog moet aanleveren.`);
  return uit.join('\n\n');
}
function maakCss(blokken, s, metTokens = true) {
  return (metTokens ? `:root {\n${tokens(s)}\n}\n\n` : '') + DATA.basis + '\n\n' + [...new Set(blokken)].map(b => b.css).join('\n\n');
}

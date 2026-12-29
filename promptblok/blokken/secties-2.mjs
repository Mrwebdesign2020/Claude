import { lijst } from './hulp.mjs';
export default [
{ id:'reviews-drie', naam:'Drie reviews', cat:'Vertrouwen',
  wat:'Drie kaarten met een citaat, naam en rol.',
  gedrag:'Onder 800px wordt het een horizontale rij die je kunt vegen, met scroll-snap. Gebruik blockquote en figcaption.',
  html:`<section class="blok reviews-drie">
  <div class="wrap">
    <div class="kop"><h2>Wat klanten zeggen</h2></div>
    <div class="rij">
${lijst(['Zet hier een echt citaat van een klant. Twee of drie zinnen werken het best.','Kies een citaat dat een twijfel wegneemt, bijvoorbeeld over prijs of planning.','Laat de klant een concreet resultaat noemen. Dat overtuigt meer dan een compliment.'],(t,i)=>`      <figure>
        <blockquote>${t}</blockquote>
        <figcaption><span class="beeld" aria-hidden="true"></span><span><strong>Naam klant</strong><br>Rol of plaats</span></figcaption>
      </figure>`)}
    </div>
  </div>
</section>`,
  css:`.reviews-drie { background: var(--soft);
  .rij { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
  figure { display: flex; flex-direction: column; justify-content: space-between; gap: 28px; padding: 28px; border-radius: var(--radius); background: var(--paper); }
  blockquote { font-size: 18px; }
  figcaption { display: flex; align-items: center; gap: 12px; font-size: 15px; line-height: 1.4; }
  .beeld { flex: none; width: 44px; aspect-ratio: 1; border-radius: 50%; }
  @container (max-width: 800px) {
    .rij { grid-template-columns: none; grid-auto-flow: column; grid-auto-columns: 84%; overflow-x: auto; scroll-snap-type: x mandatory; }
    figure { scroll-snap-align: start; }
  }
}` },
{ id:'review-groot', naam:'Eén groot citaat', cat:'Vertrouwen',
  wat:'Eén citaat in grote letters over de volle breedte op een donkere achtergrond, met foto en naam.',
  gedrag:'Het citaat schaalt mee met de breedte. Onder 700px staat de foto boven de tekst.',
  html:`<section class="blok review-groot">
  <figure class="wrap">
    <div class="beeld" role="img" aria-label="Portret van de klant"></div>
    <div>
      <blockquote>Zet hier je sterkste klantcitaat, in de woorden van de klant zelf.</blockquote>
      <figcaption><strong>Naam klant</strong>, rol bij bedrijf</figcaption>
    </div>
  </figure>
</section>`,
  css:`.review-groot { background: var(--ink); color: var(--paper);
  figure { display: grid; grid-template-columns: 280px 1fr; gap: clamp(28px, 6cqi, 80px); align-items: center; }
  .beeld { aspect-ratio: 4 / 5; }
  blockquote { margin-bottom: 28px; font: 600 clamp(26px, 4cqi, 48px)/1.18 var(--font-head); letter-spacing: -0.02em; text-wrap: balance; }
  @container (max-width: 700px) { figure { grid-template-columns: 1fr; } .beeld { width: 140px; aspect-ratio: 1; } }
}` },
{ id:'prijzen-drie', naam:'Drie pakketten', cat:'Prijzen',
  wat:'Drie prijskaarten naast elkaar. Het middelste pakket valt op door de accentkleur.',
  gedrag:'Kaarten zijn even hoog en de knoppen staan op één lijn. Onder 840px onder elkaar, met het aanbevolen pakket bovenaan.',
  html:`<section class="blok prijzen-drie">
  <div class="wrap">
    <div class="kop"><h2>Kies wat bij je past</h2><p class="lead">Je kunt elke maand wisselen of stoppen.</p></div>
    <ul>
${lijst([['Start','€ 19','Voor wie alleen werkt',['1 gebruiker','5 projecten','Hulp per e-mail'],''],['Team','€ 49','Voor teams tot tien mensen',['10 gebruikers','Onbeperkt projecten','Klanten kijken mee','Hulp per telefoon'],'tip'],['Bureau','€ 99','Voor meerdere teams',['Onbeperkt gebruikers','Eigen huisstijl','Vaste contactpersoon'],'']],([a,b,c,d,k])=>`      <li${k?` class="${k}"`:''}>
        <h3>${a}${k?' <small>Meest gekozen</small>':''}</h3>
        <p>${c}</p>
        <p class="prijs"><strong>${b}</strong> per maand</p>
        <ul>${d.map(x=>`<li>${x}</li>`).join('')}</ul>
        <a class="knop${k?'':' stil'}" href="#">Kies ${a}</a>
      </li>`)}
    </ul>
  </div>
</section>`,
  css:`.prijzen-drie {
  .wrap > ul { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
  .wrap > ul > li { display: flex; flex-direction: column; gap: 16px; padding: 32px; border: 1.5px solid var(--line); border-radius: var(--radius); }
  .wrap > ul > .tip { background: var(--accent); border-color: var(--accent); color: var(--on-accent); }
  h3 { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; font-size: 24px; }
  small { padding: 5px 10px; border-radius: 99px; background: var(--on-accent); color: var(--accent); font: 600 13px/1.2 var(--font-body); letter-spacing: 0; }
  .prijs strong { font: 700 48px/1 var(--font-head); letter-spacing: -0.03em; }
  li ul { display: grid; gap: 10px; margin-bottom: auto; padding-block: 8px 16px; }
  li li::before { content: "✓"; margin-right: 10px; font-weight: 700; }
  .tip .knop { background: var(--on-accent); border-color: var(--on-accent); color: var(--accent) !important; }
  @container (max-width: 840px) { .wrap > ul { grid-template-columns: 1fr; } .tip { order: -1; } }
}` },
{ id:'prijzen-tabel', naam:'Vergelijkingstabel', cat:'Prijzen',
  wat:'Tabel met functies in rijen en drie pakketten in kolommen.',
  gedrag:'Op smalle schermen scrolt de tabel horizontaal binnen zijn eigen kader en blijft de eerste kolom staan. Gebruik th met scope.',
  html:`<section class="blok prijzen-tabel">
  <div class="wrap">
    <div class="kop"><h2>Vergelijk de pakketten</h2></div>
    <div class="scroll" tabindex="0" role="region" aria-label="Vergelijking van pakketten">
      <table>
        <thead><tr><th scope="col">Functie</th><th scope="col">Start</th><th scope="col">Team</th><th scope="col">Bureau</th></tr></thead>
        <tbody>
${lijst([['Gebruikers','1','10','Onbeperkt'],['Projecten','5','Onbeperkt','Onbeperkt'],['Klanten kijken mee','Nee','Ja','Ja'],['Eigen huisstijl','Nee','Nee','Ja'],['Hulp','E-mail','Telefoon','Vaste contactpersoon']],([a,...r])=>`          <tr><th scope="row">${a}</th>${r.map(x=>`<td>${x}</td>`).join('')}</tr>`)}
        </tbody>
      </table>
    </div>
  </div>
</section>`,
  css:`.prijzen-tabel {
  .scroll { overflow-x: auto; }
  table { width: 100%; min-width: 640px; border-collapse: collapse; text-align: left; }
  :is(th, td) { padding: 18px 16px; border-bottom: 1px solid var(--line); }
  thead th { font: 700 20px/1.2 var(--font-head); border-bottom: 2px solid var(--ink); }
  th:first-child { position: sticky; left: 0; padding-left: 0; background: var(--paper); }
  :is(th, td):nth-child(3) { background: var(--soft); }
}` },
{ id:'faq', naam:'Veelgestelde vragen', cat:'Vragen',
  wat:'Links kop en contactlink, rechts een uitklaplijst met vijf vragen.',
  gedrag:'Eerste vraag staat open. Elke vraag klapt open met klik, Enter of spatie. Onder 800px staat de kop boven de lijst.',
  html:`<section class="blok faq">
  <div class="wrap">
    <div class="kop"><h2>Goed om te weten</h2><p class="lead">Staat je vraag er niet bij? <a href="#">Stuur ons een bericht</a>.</p></div>
    <div>
${lijst([['Hoe lang duurt het?','Reken op acht weken na jouw akkoord op het ontwerp. In drukke maanden kan het iets langer duren. Dat hoor je vooraf.'],['Wat kost een ontwerp?','Het eerste gesprek is gratis. Het ontwerp rekenen we apart en verrekenen we als je doorgaat.'],['Werken jullie door heel Nederland?','Ja. Buiten onze eigen regio rekenen we reiskosten.'],['Kan ik nog iets wijzigen?','Tot de start van het zagen kan dat. Daarna bekijken we samen wat nog lukt.'],['Hoe zit het met garantie?','Je krijgt garantie op constructie en scharnieren. De voorwaarden staan in de offerte.']],([a,b],i)=>`      <details${i?'':' open'}>
        <summary>${a}</summary>
        <p class="zacht">${b}</p>
      </details>`)}
    </div>
  </div>
</section>`,
  css:`.faq {
  .wrap { display: grid; grid-template-columns: 1fr 1.6fr; gap: 0 clamp(32px, 7cqi, 96px); align-items: start; }
  details { border-bottom: 1px solid var(--line); }
  summary { display: flex; justify-content: space-between; gap: 20px; padding: 20px 0; font: 600 19px/1.35 var(--font-head); cursor: pointer; list-style: none; }
  summary::-webkit-details-marker { display: none; }
  summary::after { content: "+"; font-size: 26px; line-height: 1; color: var(--accent); }
  [open] summary::after { content: "–"; }
  details p { padding-bottom: 22px; max-width: 62ch; }
  @container (max-width: 800px) { .wrap { grid-template-columns: 1fr; } }
}` },
{ id:'cta-band', naam:'Actieband', cat:'Actie',
  wat:'Volle breedte in accentkleur met links een grote kop en rechts één knop.',
  gedrag:'Onder 760px staat de knop onder de kop.',
  html:`<section class="blok cta-band">
  <div class="wrap">
    <h2>Benieuwd wat er in jouw ruimte past?</h2>
    <a class="knop" href="#">Plan een gesprek</a>
  </div>
</section>`,
  css:`.cta-band { background: var(--accent); color: var(--on-accent);
  .wrap { display: flex; align-items: end; justify-content: space-between; gap: 32px; }
  h2 { max-width: 16ch; font-size: clamp(32px, 5cqi, 60px); }
  .knop { flex: none; background: var(--on-accent); border-color: var(--on-accent); color: var(--accent) !important; }
  @container (max-width: 760px) { .wrap { flex-direction: column; align-items: start; } }
}` },
{ id:'nieuwsbrief', naam:'Nieuwsbrief', cat:'Actie',
  wat:'Afgerond vlak met kop, korte belofte en een e-mailveld met knop op één regel.',
  gedrag:'Toon een foutmelding bij een ongeldig adres en een bevestiging na aanmelden. Onder 720px staan veld en knop onder elkaar.',
  html:`<section class="blok nieuwsbrief">
  <div class="wrap">
    <div class="vlak">
      <div><h2>Eén mail per maand</h2><p class="zacht">Nieuw werk en tips over hout. Afmelden kan altijd.</p></div>
      <form>
        <label class="veld">E-mailadres <input type="email" autocomplete="email" placeholder="naam@voorbeeld.nl" required></label>
        <button class="knop" type="submit">Meld me aan</button>
      </form>
    </div>
  </div>
</section>`,
  css:`.nieuwsbrief {
  .vlak { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; align-items: end; padding: clamp(28px, 5cqi, 64px); border-radius: var(--radius); background: var(--soft); }
  .vlak > div { display: grid; gap: 10px; }
  form { display: flex; align-items: end; gap: 10px; }
  .veld { flex: 1; }
  .knop { flex: none; }
  @container (max-width: 860px) { .vlak { grid-template-columns: 1fr; } }
  @container (max-width: 480px) { form { flex-direction: column; align-items: stretch; } }
}` },
{ id:'contact', naam:'Contact met gegevens', cat:'Contact',
  wat:'Links adres, telefoon en openingstijden, rechts een contactformulier.',
  gedrag:'Telefoon en e-mail zijn klikbaar. Fouten staan onder het veld en worden voorgelezen. Onder 800px staan de gegevens boven het formulier.',
  html:`<section class="blok contact">
  <div class="wrap">
    <div class="gegevens">
      <h2>Kom langs of stuur een bericht</h2>
      <dl>
        <div><dt>Adres</dt><dd>Voorbeeldstraat 1<br>1234 AB Plaats</dd></div>
        <div><dt>Telefoon</dt><dd><a href="tel:+31000000000">000 000 00 00</a></dd></div>
        <div><dt>E-mail</dt><dd><a href="mailto:hallo@voorbeeld.nl">hallo@voorbeeld.nl</a></dd></div>
        <div><dt>Open</dt><dd>Maandag tot en met vrijdag<br>9.00 tot 17.00 uur</dd></div>
      </dl>
    </div>
    <form>
      <label class="veld">Naam <input autocomplete="name" required></label>
      <label class="veld">E-mailadres <input type="email" autocomplete="email" required></label>
      <label class="veld breed">Bericht <textarea rows="5" required></textarea></label>
      <button class="knop" type="submit">Verstuur bericht</button>
    </form>
  </div>
</section>`,
  css:`.contact {
  .wrap { display: grid; grid-template-columns: 1fr 1.2fr; gap: clamp(36px, 7cqi, 96px); }
  .gegevens { display: grid; gap: 32px; align-content: start; }
  dl div { display: grid; grid-template-columns: 100px 1fr; padding: 14px 0; border-top: 1px solid var(--line); }
  dt { color: var(--muted); }
  form { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; align-content: start; justify-items: start; }
  .veld { width: 100%; }
  .breed { grid-column: 1 / -1; }
  @container (max-width: 800px) { .wrap { grid-template-columns: 1fr; } }
  @container (max-width: 520px) { form { grid-template-columns: 1fr; } }
}` },
{ id:'team', naam:'Teamraster', cat:'Over ons',
  wat:'Kop met vier portretten, elk met naam en functie.',
  gedrag:'Vier kolommen op desktop, twee op tablet en mobiel.',
  html:`<section class="blok team">
  <div class="wrap">
    <div class="kop"><h2>Deze mensen kom je tegen</h2></div>
    <ul>
${lijst(['Ontwerp','Werkplaats','Montage','Planning'],t=>`      <li>
        <div class="beeld" role="img" aria-label="Portret van teamlid"></div>
        <h3>Naam teamlid</h3>
        <p class="zacht">${t}</p>
      </li>`)}
    </ul>
  </div>
</section>`,
  css:`.team {
  ul { display: grid; grid-template-columns: repeat(4, 1fr); gap: 28px 20px; }
  .beeld { margin-bottom: 14px; aspect-ratio: 4 / 5; }
  @container (max-width: 800px) { ul { grid-template-columns: 1fr 1fr; } }
}` },
{ id:'projecten', naam:'Projecten asymmetrisch', cat:'Portfolio',
  wat:'Vier projecten in twee kolommen met wisselende hoogtes. Titel en jaartal onder het beeld.',
  gedrag:'De hele kaart is klikbaar. Bij hover zoomt het beeld licht in, behalve bij prefers-reduced-motion. Onder 680px één kolom.',
  html:`<section class="blok projecten">
  <div class="wrap">
    <div class="kop"><h2>Recent werk</h2></div>
    <ul>
${lijst([['Keuken in eiken','2026'],['Wandkast met leeshoek','2026'],['Vergadertafel voor twaalf','2025'],['Winkelinrichting','2025']],([a,b])=>`      <li><a href="#">
        <div class="beeld" role="img" aria-label="Foto van ${a.toLowerCase()}"></div>
        <h3>${a}</h3><span class="zacht">${b}</span>
      </a></li>`)}
    </ul>
  </div>
</section>`,
  css:`.projecten {
  ul { columns: 2; column-gap: 24px; }
  li { break-inside: avoid; padding-bottom: 36px; }
  a { display: grid; grid-template-columns: 1fr auto; gap: 14px; text-decoration: none; }
  .beeld { grid-column: 1 / -1; transition: scale 0.3s; }
  a:hover .beeld { scale: 1.015; }
  li:nth-child(2) .beeld, li:nth-child(3) .beeld { aspect-ratio: 5 / 4; }
  li:nth-child(1) .beeld, li:nth-child(4) .beeld { aspect-ratio: 1; }
  @container (max-width: 680px) { ul { columns: 1; } }
  @media (prefers-reduced-motion: reduce) { .beeld { transition: none; } a:hover .beeld { scale: 1; } }
}` },
{ id:'artikelen', naam:'Artikelen met uitgelicht stuk', cat:'Blog',
  wat:'Links één groot artikel met beeld, rechts drie kleinere artikelen in een lijst.',
  gedrag:'Onder 820px staat de lijst onder het grote artikel. Gebruik time met datetime.',
  html:`<section class="blok artikelen">
  <div class="wrap">
    <div class="kop"><h2>Uit de werkplaats</h2></div>
    <div class="raster">
      <article class="groot">
        <div class="beeld" role="img" aria-label="Beeld bij het artikel"></div>
        <p class="zacht"><time datetime="2026-11-12">12 november 2026</time></p>
        <h3><a href="#">Eiken of noten: wat past bij jouw keuken?</a></h3>
        <p class="zacht">We vergelijken kleur, prijs en onderhoud, met foto’s van keukens die al jaren in gebruik zijn.</p>
      </article>
      <div>
${lijst([['Zo houd je een houten blad mooi','2026-10-28','28 oktober 2026'],['Vijf vragen voor je inmeting','2026-10-09','9 oktober 2026'],['Waarom wij met lijnolie werken','2026-09-17','17 september 2026']],([a,b,c])=>`        <article>
          <div class="beeld" role="img" aria-label="Beeld bij het artikel"></div>
          <div><p class="zacht"><time datetime="${b}">${c}</time></p><h3><a href="#">${a}</a></h3></div>
        </article>`)}
      </div>
    </div>
  </div>
</section>`,
  css:`.artikelen {
  .raster { display: grid; grid-template-columns: 1.3fr 1fr; gap: clamp(28px, 5cqi, 64px); }
  .raster > div { display: grid; gap: 24px; align-content: start; }
  a { text-decoration: none; }
  a:hover { text-decoration: underline; text-underline-offset: 4px; }
  .groot { display: grid; gap: 12px; align-content: start; }
  .groot h3 { font-size: 30px; }
  .groot .beeld { aspect-ratio: 16 / 10; }
  div article { display: grid; grid-template-columns: 140px 1fr; gap: 20px; align-items: center; }
  .raster > .groot { grid-template-columns: 1fr; }
  @container (max-width: 820px) { .raster { grid-template-columns: 1fr; } }
  @container (max-width: 420px) { div article { grid-template-columns: 96px 1fr; } }
}` },
{ id:'producten', naam:'Productraster', cat:'Webshop',
  wat:'Vier producten met foto, naam, prijs en een knop om toe te voegen. Eén product heeft een aanbiedingslabel.',
  gedrag:'Vier kolommen op desktop, twee op mobiel. De knop geeft feedback na toevoegen. Oude prijs krijgt een s-element en een voorgelezen toelichting.',
  html:`<section class="blok producten">
  <div class="wrap">
    <div class="kop"><h2>Voor in huis</h2></div>
    <ul>
${lijst([['Snijplank eiken','€ 45'],['Kruk laag','€ 129','€ 149'],['Wandplank','€ 69'],['Dienblad rond','€ 58']],([a,b,o])=>`      <li>
        <div class="beeld" role="img" aria-label="Foto van ${a.toLowerCase()}"></div>${o?'\n        <span class="label">Aanbieding</span>':''}
        <h3><a href="#">${a}</a></h3>
        <p>${b}${o?` <s class="zacht" aria-label="was ${o}">${o}</s>`:''}</p>
        <button class="knop stil" type="button">In winkelmand</button>
      </li>`)}
    </ul>
  </div>
</section>`,
  css:`.producten {
  ul { display: grid; grid-template-columns: repeat(4, 1fr); gap: 32px 20px; }
  li { position: relative; display: grid; gap: 6px; align-content: start; }
  .beeld { margin-bottom: 8px; aspect-ratio: 4 / 5; }
  h3 { font-size: 18px; }
  h3 a { text-decoration: none; }
  .knop { margin-top: 8px; padding-inline: 12px; }
  .label { position: absolute; top: 12px; left: 12px; padding: 5px 11px; border-radius: min(var(--radius), 99px); background: var(--accent); color: var(--on-accent); font-size: 14px; font-weight: 600; }
  @container (max-width: 800px) { ul { grid-template-columns: 1fr 1fr; } }
}` },
{ id:'footer-kolommen', naam:'Footer met kolommen', cat:'Footer',
  wat:'Donkere footer met naam en omschrijving links, drie linkkolommen rechts en een onderregel.',
  gedrag:'Onder 800px staan de kolommen twee aan twee. Elke linkgroep is een nav met eigen label.',
  html:`<footer class="blok footer-kolommen">
  <div class="wrap">
    <div class="boven">
      <div class="merk"><strong>{{naam}}</strong><p>Meubels en keukens op maat, gemaakt in eigen werkplaats.</p></div>
${lijst([['Werk',['Keukens','Kasten','Tafels']],['Bedrijf',['Over ons','Werkwijze','Vacatures']],['Hulp',['Contact','Garantie','Onderhoud']]],([a,l])=>`      <nav aria-label="${a}"><h3>${a}</h3>${l.map(x=>`<a href="#">${x}</a>`).join('')}</nav>`)}
    </div>
    <div class="onder"><span>© 2026 {{naam}}</span><a href="#">Privacy</a><a href="#">Voorwaarden</a></div>
  </div>
</footer>`,
  css:`.footer-kolommen { padding: clamp(48px, 6cqi, 80px) 0 28px; background: var(--ink); color: var(--paper);
  .boven { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 40px; padding-bottom: 56px; }
  .merk { display: grid; gap: 12px; align-content: start; max-width: 300px; }
  .merk strong { font: 700 30px/1 var(--font-head); }
  nav { display: grid; align-content: start; }
  nav h3 { margin-bottom: 8px; font-size: 17px; }
  a { padding: 7px 0; text-decoration: none; }
  a:hover { text-decoration: underline; }
  .onder { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 24px; padding-top: 20px; border-top: 1px solid color-mix(in srgb, var(--paper) 25%, transparent); font-size: 15px; }
  .onder span { margin-right: auto; }
  @container (max-width: 800px) { .boven { grid-template-columns: 1fr 1fr; } }
}` },
];

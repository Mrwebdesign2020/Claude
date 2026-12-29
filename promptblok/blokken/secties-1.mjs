import { lijst } from './hulp.mjs';
export default [
{ id:'nav-simpel', naam:'Navigatie met knop', cat:'Navigatie',
  wat:'Logo links, vier links in het midden, één actieknop rechts.',
  gedrag:'Onder 760px verdwijnen de links achter een menuknop. Het menu opent en sluit met klik en toetsenbord. Markeer de huidige pagina met aria-current.',
  html:`<header class="blok nav-simpel">
  <div class="wrap">
    <a class="merk" href="#">{{naam}}</a>
    <nav aria-label="Hoofdmenu">
      <a href="#" aria-current="page">Werk</a>
      <a href="#">Werkwijze</a>
      <a href="#">Prijzen</a>
      <a href="#">Over ons</a>
    </nav>
    <a class="knop" href="#">Plan een gesprek</a>
    <details>
      <summary>Menu</summary>
      <nav aria-label="Mobiel menu">
        <a href="#">Werk</a>
        <a href="#">Werkwijze</a>
        <a href="#">Prijzen</a>
        <a href="#">Over ons</a>
      </nav>
    </details>
  </div>
</header>`,
  css:`.nav-simpel { padding: 16px 0; border-bottom: 1px solid var(--line);
  .wrap { display: flex; align-items: center; justify-content: space-between; gap: 24px; }
  .merk { font: 700 22px/1 var(--font-head); text-decoration: none; }
  nav { display: flex; gap: 28px; }
  nav a { padding: 10px 0; text-decoration: none; font-weight: 500; border-bottom: 2px solid transparent; }
  nav a:is(:hover, [aria-current]) { border-color: var(--accent); }
  details { display: none; }
  summary { padding: 12px 18px; border: 1.5px solid var(--line); border-radius: var(--radius); font-weight: 600; cursor: pointer; list-style: none; }
  @container (max-width: 760px) {
    .wrap > nav, .knop { display: none; }
    details { display: block; }
    details[open] { flex-basis: 100%; }
    details nav { flex-direction: column; gap: 0; padding-top: 12px; }
    .wrap:has(details[open]) { flex-wrap: wrap; }
  }
}` },
{ id:'hero-beeld', naam:'Hero met beeld rechts', cat:'Hero',
  wat:'Twee kolommen: links kop, korte uitleg en twee knoppen, rechts een staand beeld dat de hele hoogte vult.',
  gedrag:'Onder 800px komt het beeld onder de tekst en wordt het liggend.',
  html:`<section class="blok hero-beeld">
  <div class="wrap">
    <div class="tekst">
      <h1>Meubels die precies passen</h1>
      <p class="lead">Wij ontwerpen en maken kasten, tafels en keukens op maat. Van eerste schets tot montage bij jou thuis.</p>
      <div class="knoppen">
        <a class="knop" href="#">Plan een gesprek</a>
        <a class="knop stil" href="#">Bekijk ons werk</a>
      </div>
      <p class="zacht">Je hebt binnen twee werkdagen antwoord.</p>
    </div>
    <div class="beeld" role="img" aria-label="Vervang door een foto van je werk"></div>
  </div>
</section>`,
  css:`.hero-beeld { padding: clamp(24px, 4cqi, 56px) 0;
  .wrap { display: grid; grid-template-columns: 1.1fr 1fr; gap: clamp(32px, 6cqi, 80px); align-items: center; }
  .tekst { display: grid; gap: 24px; }
  .beeld { aspect-ratio: 5 / 6; max-height: 620px; }
  @container (max-width: 800px) {
    .wrap { grid-template-columns: 1fr; }
    .beeld { aspect-ratio: 4 / 3; }
  }
}` },
{ id:'hero-midden', naam:'Hero gecentreerd met schermbeeld', cat:'Hero',
  wat:'Gecentreerde kop, uitleg en knoppen, met daaronder een breed beeld dat onderaan wordt afgesneden.',
  gedrag:'Het beeld loopt door tot de onderrand van de sectie. Op mobiel staan de knoppen onder elkaar op volle breedte.',
  html:`<section class="blok hero-midden">
  <div class="wrap">
    <h1>Al je projecten in één overzicht</h1>
    <p class="lead">Zie wat er loopt, wie eraan werkt en wat er vandaag af moet. Zonder losse lijstjes.</p>
    <div class="knoppen">
      <a class="knop" href="#">Probeer het gratis</a>
      <a class="knop stil" href="#">Bekijk de demo</a>
    </div>
    <div class="beeld" role="img" aria-label="Vervang door een schermafbeelding van je product"></div>
  </div>
</section>`,
  css:`.hero-midden { padding-bottom: 0; background: var(--soft); text-align: center;
  .wrap { display: grid; gap: 24px; justify-items: center; }
  h1 { max-width: 15ch; }
  .beeld { margin-top: 32px; aspect-ratio: 16 / 7; background-color: var(--paper); border: 1px solid var(--line); border-bottom: 0; border-radius: var(--radius) var(--radius) 0 0; }
  @container (max-width: 520px) { .knoppen, .knop { width: 100%; } .beeld { aspect-ratio: 4 / 3; } }
}` },
{ id:'hero-formulier', naam:'Hero met offerteformulier', cat:'Hero',
  wat:'Accentkleur over de volle breedte. Links de belofte met drie voordelen, rechts een wit formulier met drie velden.',
  gedrag:'Formulier valideert per veld en toont de fout onder het veld. Na verzenden komt er een bevestiging op dezelfde plek. Onder 820px staat het formulier onder de tekst.',
  html:`<section class="blok hero-formulier">
  <div class="wrap">
    <div class="tekst">
      <h1>Weet morgen wat je keuken kost</h1>
      <p>Vul drie gegevens in. Je krijgt een richtprijs op basis van jouw ruimte.</p>
      <ul>
        <li>Vaste prijs na de inmeting</li>
        <li>Gemaakt in onze eigen werkplaats</li>
        <li>Eén aanspreekpunt van begin tot eind</li>
      </ul>
    </div>
    <form>
      <h2>Vraag een richtprijs aan</h2>
      <label class="veld">Naam <input name="naam" autocomplete="name" required></label>
      <label class="veld">E-mailadres <input type="email" name="email" autocomplete="email" required></label>
      <label class="veld">Waar gaat het om?
        <select name="soort"><option>Keuken</option><option>Kast</option><option>Tafel</option></select>
      </label>
      <button class="knop" type="submit">Verstuur aanvraag</button>
    </form>
  </div>
</section>`,
  css:`.hero-formulier { background: var(--accent); color: var(--on-accent);
  .wrap { display: grid; grid-template-columns: 1.2fr 1fr; gap: clamp(32px, 7cqi, 96px); align-items: center; }
  .tekst { display: grid; gap: 24px; font-size: 18px; }
  ul { display: grid; gap: 12px; }
  li { display: flex; gap: 12px; }
  li::before { content: "✓"; font-weight: 700; }
  form { display: grid; gap: 18px; padding: clamp(24px, 3cqi, 40px); border-radius: var(--radius); background: var(--paper); color: var(--ink); }
  form h2 { font-size: 26px; }
  @container (max-width: 820px) { .wrap { grid-template-columns: 1fr; } }
}` },
{ id:'logos-rij', naam:'Logorij', cat:'Vertrouwen',
  wat:'Eén regel uitleg met daaronder zes logo’s in één kleur.',
  gedrag:'Zes naast elkaar op desktop, drie op tablet, twee op mobiel. Alle logo’s even hoog en in de tekstkleur.',
  html:`<section class="blok logos-rij">
  <div class="wrap">
    <p class="zacht">Zij werken met {{naam}}</p>
    <ul>
${lijst(['Logo één','Logo twee','Logo drie','Logo vier','Logo vijf','Logo zes'],t=>`      <li>${t}</li>`)}
    </ul>
  </div>
</section>`,
  css:`.logos-rij { padding: 48px 0; text-align: center;
  ul { display: grid; grid-template-columns: repeat(6, 1fr); gap: 12px; margin-top: 24px; }
  li { display: grid; place-items: center; min-height: 72px; background: var(--soft); border-radius: var(--radius); font: 700 17px/1 var(--font-head); color: var(--muted); }
  @container (max-width: 860px) { ul { grid-template-columns: repeat(3, 1fr); } }
  @container (max-width: 480px) { ul { grid-template-columns: repeat(2, 1fr); } }
}` },
{ id:'cijfers', naam:'Cijfers naast tekst', cat:'Vertrouwen',
  wat:'Links een kop, rechts vier grote cijfers in een raster van twee bij twee met dunne lijnen.',
  gedrag:'Onder 760px staat de kop boven de cijfers. Het raster blijft twee kolommen.',
  html:`<section class="blok cijfers">
  <div class="wrap">
    <h2>Klein team, veel gemaakt</h2>
    <dl>
${lijst([['14','jaar in hetzelfde vak'],['320','projecten opgeleverd'],['6','vakmensen in dienst'],['10 jaar','garantie op ons werk']],([a,b])=>`      <div><dt>${b}</dt><dd>${a}</dd></div>`)}
    </dl>
  </div>
</section>`,
  css:`.cijfers {
  .wrap { display: grid; grid-template-columns: 1fr 1.5fr; gap: clamp(32px, 6cqi, 88px); }
  dl { display: grid; grid-template-columns: 1fr 1fr; gap: 0 32px; }
  dl div { display: flex; flex-direction: column-reverse; justify-content: flex-end; gap: 6px; padding: 24px 0; border-top: 1px solid var(--line); }
  dt { color: var(--muted); }
  dd { font: 700 clamp(34px, 5cqi, 60px)/1 var(--font-head); letter-spacing: -0.03em; }
  @container (max-width: 760px) { .wrap { grid-template-columns: 1fr; } }
}` },
{ id:'functies-drie', naam:'Drie voordelen', cat:'Functies',
  wat:'Kop met drie kolommen. Elke kolom heeft een beeld, een titel en twee zinnen.',
  gedrag:'Drie kolommen op desktop, onder 760px onder elkaar.',
  html:`<section class="blok functies-drie">
  <div class="wrap">
    <div class="kop">
      <h2>Zo houden we het overzichtelijk</h2>
      <p class="lead">Je weet vooraf wat je krijgt, wanneer het klaar is en wat het kost.</p>
    </div>
    <ul>
${lijst([['Alles op maat','We meten bij je thuis en tekenen het uit. Je ziet het ontwerp voordat we gaan zagen.'],['Vaste prijs','Na de inmeting staat de prijs vast. Meerwerk doen we alleen na jouw akkoord.'],['Zelf gemonteerd','De mensen die het maken, plaatsen het ook. Zo klopt het tot op de millimeter.']],([a,b])=>`      <li>
        <div class="beeld" role="img" aria-label="Beeld bij ${a.toLowerCase()}"></div>
        <h3>${a}</h3>
        <p class="zacht">${b}</p>
      </li>`)}
    </ul>
  </div>
</section>`,
  css:`.functies-drie {
  ul { display: grid; grid-template-columns: repeat(3, 1fr); gap: clamp(24px, 3cqi, 40px); }
  li { display: grid; gap: 10px; align-content: start; }
  .beeld { margin-bottom: 10px; aspect-ratio: 3 / 2; }
  @container (max-width: 760px) { ul { grid-template-columns: 1fr; } }
}` },
{ id:'functies-bento', naam:'Bentoraster', cat:'Functies',
  wat:'Vijf vlakken in verschillende maten: één groot vlak in accentkleur, twee kleine en twee middelgrote.',
  gedrag:'Raster van vier kolommen op desktop, twee op tablet, één op mobiel. Het grote vlak blijft altijd bovenaan.',
  html:`<section class="blok functies-bento">
  <div class="wrap">
    <div class="kop"><h2>Alles wat je team nodig heeft</h2></div>
    <ul>
      <li class="groot">
        <h3>Eén planning voor iedereen</h3>
        <p>Sleep taken naar een andere dag. Iedereen ziet de wijziging meteen.</p>
        <div class="beeld" role="img" aria-label="Schermbeeld van de planning"></div>
      </li>
      <li><h3>Uren bijhouden</h3><p>Start en stop vanuit de taak zelf.</p></li>
      <li><h3>Bestanden</h3><p>Alles staat bij het juiste project.</p></li>
      <li class="breed"><h3>Klanten kijken mee</h3><p>Deel een link. Je klant ziet de voortgang, maar geen interne notities.</p></li>
      <li class="breed"><h3>Koppelt met je boekhouding</h3><p>Zet goedgekeurde uren met één klik op de factuur.</p></li>
    </ul>
  </div>
</section>`,
  css:`.functies-bento {
  ul { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
  li { display: flex; flex-direction: column; gap: 8px; padding: 28px; border-radius: var(--radius); background: var(--soft); }
  .breed { grid-column: span 2; }
  .groot { grid-column: span 2; grid-row: span 2; background: var(--accent); color: var(--on-accent); }
  .groot h3 { font-size: 28px; }
  .groot .beeld { flex: 1; min-height: 220px; margin-top: 20px; aspect-ratio: auto; }
  .breed { min-height: 170px; }
  li:nth-child(n+4) { grid-column: span 2; }
  @container (max-width: 860px) { ul { grid-template-columns: 1fr 1fr; } }
  @container (max-width: 520px) { ul { grid-template-columns: 1fr; } li, li:nth-child(n+4) { grid-column: auto; min-height: 0; } }
}` },
{ id:'functies-wissel', naam:'Beeld en tekst om en om', cat:'Functies',
  wat:'Twee rijen met beeld en tekst. In de tweede rij wisselen de kanten.',
  gedrag:'Onder 760px staat het beeld steeds boven de tekst, ook in de tweede rij.',
  html:`<section class="blok functies-wissel">
  <div class="wrap">
${lijst([['We beginnen aan jouw keukentafel','We komen langs, meten alles op en bespreken hoe je de ruimte gebruikt. Daarna krijg je twee ontwerpen om uit te kiezen.','Lees over de inmeting'],['Gemaakt van hout dat je zelf uitkiest','In de werkplaats zie en voel je de houtsoorten. We leggen eerlijk uit wat slijt en wat lang mooi blijft.','Bekijk de houtsoorten']],([a,b,c])=>`    <article>
      <div class="beeld" role="img" aria-label="Beeld bij: ${a}"></div>
      <div>
        <h2>${a}</h2>
        <p class="lead">${b}</p>
        <a href="#">${c}</a>
      </div>
    </article>`)}
  </div>
</section>`,
  css:`.functies-wissel {
  .wrap { display: grid; gap: clamp(48px, 7cqi, 96px); }
  article { display: grid; grid-template-columns: 1fr 1fr; gap: clamp(28px, 6cqi, 80px); align-items: center; }
  article > div:last-child { display: grid; gap: 18px; justify-items: start; }
  article:nth-child(even) .beeld { order: 1; }
  a { font-weight: 600; text-underline-offset: 5px; text-decoration-color: var(--accent); text-decoration-thickness: 2px; }
  @container (max-width: 760px) { article { grid-template-columns: 1fr; } article:nth-child(even) .beeld { order: 0; } }
}` },
{ id:'stappen', naam:'Werkwijze in vier stappen', cat:'Functies',
  wat:'Vier stappen op een horizontale lijn met een punt per stap, een titel en een korte uitleg.',
  gedrag:'Onder 800px draait de lijn verticaal en staan de stappen onder elkaar. Gebruik een geordende lijst.',
  html:`<section class="blok stappen">
  <div class="wrap">
    <div class="kop"><h2>Van idee tot plaatsing in acht weken</h2></div>
    <ol>
${lijst([['Kennismaken','We bespreken je wensen en je budget.'],['Inmeten','We meten op en maken het ontwerp.'],['Maken','Je krijgt elke week een foto uit de werkplaats.'],['Plaatsen','We monteren alles en ruimen netjes op.']],([a,b])=>`      <li><h3>${a}</h3><p class="zacht">${b}</p></li>`)}
    </ol>
  </div>
</section>`,
  css:`.stappen {
  ol { display: grid; grid-template-columns: repeat(4, 1fr); }
  li { position: relative; display: grid; gap: 8px; align-content: start; padding: 36px 24px 0 0; border-top: 2px solid var(--line); }
  li::before { content: ""; position: absolute; top: -10px; left: 0; width: 18px; height: 18px; border-radius: 50%; background: var(--accent); }
  @container (max-width: 800px) {
    ol { grid-template-columns: 1fr; margin-left: 9px; }
    li { padding: 0 0 32px 32px; border-top: 0; border-left: 2px solid var(--line); }
    li::before { top: 2px; left: -10px; }
  }
}` },
];

import { lijst } from './hulp.mjs';
const el = (id, inhoud, tag='div') => `<${tag} class="blok element ${id}">\n${inhoud}\n</${tag}>`;
export default [
{ id:'knoppenset', naam:'Knoppen', cat:'Elementen', el:1,
  wat:'Alle knopvarianten: hoofdactie, rustig, tekstknop, laden en uitgeschakeld.',
  gedrag:'Laadstatus houdt dezelfde breedte en zet aria-busy. Raakvlak minimaal 44px. Zichtbare focusrand.',
  html:el('knoppenset',`  <button class="knop">Opslaan</button>
  <button class="knop stil">Annuleren</button>
  <button class="knop tekst">Meer lezen</button>
  <button class="knop" aria-busy="true"><span class="draai" aria-hidden="true"></span>Bezig</button>
  <button class="knop" disabled>Niet beschikbaar</button>`),
  css:`.knoppenset { padding: 32px; text-align: center;
  .knop { margin: 6px; }
  .tekst { background: none; border-color: transparent; color: var(--ink) !important; text-decoration: underline; text-underline-offset: 5px; text-decoration-color: var(--accent); }
  .knop:disabled { background: var(--soft); border-color: var(--soft); color: var(--muted) !important; cursor: not-allowed; filter: none; }
  .draai { width: 16px; height: 16px; border: 2.5px solid currentColor; border-right-color: transparent; border-radius: 50%; animation: draai 0.8s linear infinite; }
  @media (prefers-reduced-motion: reduce) { .draai { animation: none; } }
}
@keyframes draai { to { rotate: 1turn; } }` },
{ id:'velden', naam:'Formuliervelden', cat:'Elementen', el:1,
  wat:'Tekstveld met hulptekst, veld met foutmelding, keuzelijst en schakelaar.',
  gedrag:'Koppel hulptekst en fout met aria-describedby. Fout krijgt tekst en kleur, nooit alleen kleur.',
  html:el('velden',`  <label class="veld">Bedrijfsnaam <input value="{{naam}}" aria-describedby="hulp"></label>
  <p id="hulp" class="zacht">Zoals op je factuur.</p>
  <label class="veld fout">E-mailadres <input value="naam@voorbeeld" aria-invalid="true" aria-describedby="fout"></label>
  <p id="fout" class="melding">Het adres mist een einde, zoals .nl of .com.</p>
  <label class="schakel"><input type="checkbox" role="switch" checked> Stuur me updates</label>`),
  css:`.velden { display: grid; gap: 8px; padding: 32px;
  .zacht { font-size: 14px; margin-bottom: 10px; }
  .fout input { border-color: #c62828; }
  .melding { color: #c62828; font-size: 14px; font-weight: 600; }
  .schakel { display: flex; align-items: center; gap: 12px; min-height: 44px; font-weight: 600; cursor: pointer; }
  .schakel input { appearance: none; flex: none; width: 48px; height: 28px; padding: 3px; border-radius: 99px; background: var(--muted); cursor: pointer; }
  .schakel input::before { content: ""; display: block; width: 22px; height: 22px; border-radius: 50%; background: var(--paper); transition: translate 0.15s; }
  .schakel input:checked { background: var(--accent); }
  .schakel input:checked::before { translate: 20px; }
}` },
{ id:'inlog', naam:'Inlogformulier', cat:'Elementen', el:1,
  wat:'Compacte kaart met e-mail, wachtwoord, link voor wachtwoord vergeten en één knop.',
  gedrag:'Ondersteun wachtwoordmanagers via autocomplete. Foutmelding verraadt niet welk veld onjuist is.',
  html:el('inlog',`  <h2>Welkom terug</h2>
  <label class="veld">E-mailadres <input type="email" autocomplete="username"></label>
  <label class="veld">Wachtwoord <input type="password" autocomplete="current-password"></label>
  <a href="#">Wachtwoord vergeten?</a>
  <button class="knop" type="submit">Log in</button>
  <p class="zacht">Nog geen account? <a href="#">Maak er een</a></p>`,'form'),
  css:`.inlog { display: grid; gap: 16px; padding: 36px;
  h2 { font-size: 30px; }
  a { font-weight: 600; text-underline-offset: 4px; }
}` },
{ id:'tabbladen', naam:'Tabbladen', cat:'Elementen', el:1,
  wat:'Drie tabs met een lijn onder de actieve tab en een paneel eronder.',
  gedrag:'Volg het ARIA-tabspatroon: pijltjestoetsen wisselen van tab, alleen de actieve tab zit in de tabvolgorde. De referentie gebruikt radioknoppen als voorbeeld zonder script.',
  html:el('tabbladen',`  <div class="tabs">
    <label><input type="radio" name="tab" checked> Beschrijving</label>
    <label><input type="radio" name="tab"> Maten</label>
    <label><input type="radio" name="tab"> Levering</label>
  </div>
  <p>Massief eiken, afgewerkt met lijnolie. Elk stuk heeft een eigen nerf en kleur.</p>
  <p>Breedte 120 cm, diepte 40 cm, hoogte 75 cm. Andere maten in overleg.</p>
  <p>We brengen je bestelling zelf. Je kiest een dag zodra het klaar is.</p>`),
  css:`.tabbladen { padding: 32px;
  .tabs { display: flex; gap: 24px; margin-bottom: 20px; border-bottom: 1px solid var(--line); }
  label { padding: 12px 0; font-weight: 600; color: var(--muted); border-bottom: 3px solid transparent; cursor: pointer; }
  label:has(:checked) { color: var(--ink); border-color: var(--accent); }
  label:has(:focus-visible) { outline: 3px solid var(--accent); }
  input { position: absolute; opacity: 0; }
  > p { display: none; }
  &:has(label:nth-child(1) :checked) > p:nth-of-type(1), &:has(label:nth-child(2) :checked) > p:nth-of-type(2), &:has(label:nth-child(3) :checked) > p:nth-of-type(3) { display: block; }
}` },
{ id:'meldingen', naam:'Meldingen', cat:'Elementen', el:1,
  wat:'Drie meldingen: gelukt, let op en fout. Elk met icoon, titel en vervolgstap.',
  gedrag:'Gebruik role=status voor gelukt en role=alert voor fouten. Sluitknop heeft een toegankelijke naam.',
  html:el('meldingen',lijst([['goed','✓','Wijzigingen opgeslagen','Je website is over een minuut bijgewerkt.'],['letop','!','Je proefperiode loopt af','Kies voor vrijdag een pakket.'],['mis','×','Betaling mislukt','Controleer je kaart en probeer het opnieuw.']],([k,i,a,b])=>`  <div class="${k}" role="${k==='mis'?'alert':'status'}"><b aria-hidden="true">${i}</b><p><strong>${a}</strong><br>${b}</p></div>`)),
  css:`.meldingen { display: grid; gap: 12px; padding: 32px;
  > div { display: flex; gap: 14px; padding: 16px; border-radius: var(--radius); background: color-mix(in srgb, var(--k) 12%, var(--paper)); }
  b { flex: none; display: grid; place-items: center; width: 26px; height: 26px; border-radius: 50%; background: var(--k); color: #fff; }
  .goed { --k: #1e7b45; } .letop { --k: #a85f00; } .mis { --k: #c62828; }
}` },
{ id:'venster', naam:'Bevestigingsvenster', cat:'Elementen', el:1,
  wat:'Venster dat een onomkeerbare actie bevestigt, met duidelijke gevolgen en twee knoppen.',
  gedrag:'Gebruik het dialog-element met showModal. Escape sluit, focus gaat naar Annuleren en daarna terug naar de knop die het opende.',
  html:el('venster',`  <div role="dialog" aria-labelledby="titel">
    <h2 id="titel">Project verwijderen?</h2>
    <p class="zacht">Alle taken en bestanden verdwijnen. Je kunt dit niet terugdraaien.</p>
    <div class="knoppen">
      <button class="knop stil">Annuleren</button>
      <button class="knop weg">Verwijder project</button>
    </div>
  </div>`),
  css:`.venster { padding: 40px 28px; background: color-mix(in srgb, var(--ink) 55%, var(--paper));
  > div { display: grid; gap: 14px; padding: 28px; border-radius: var(--radius); background: var(--paper); }
  h2 { font-size: 25px; }
  .knoppen { justify-content: flex-end; margin-top: 10px; }
  .weg { background: #c62828; border-color: #c62828; color: #fff !important; }
}` },
{ id:'cookiemelding', naam:'Cookiemelding', cat:'Elementen', el:1,
  wat:'Kleine kaart met uitleg en twee gelijkwaardige knoppen voor weigeren en accepteren.',
  gedrag:'Weigeren is even makkelijk als accepteren. Laad geen trackingscripts voordat er toestemming is. Onthoud de keuze.',
  html:el('cookiemelding',`  <h3>Mogen we meten wat werkt?</h3>
  <p class="zacht">We gebruiken cookies om te zien welke pagina’s je bekijkt. <a href="#">Lees meer</a></p>
  <div class="knoppen">
    <button class="knop stil">Weigeren</button>
    <button class="knop stil">Accepteren</button>
  </div>`),
  css:`.cookiemelding { display: grid; gap: 12px; padding: 28px; border: 1px solid var(--line); border-radius: var(--radius);
  .knop { flex: 1; }
  .knoppen { margin-top: 6px; }
}` },
{ id:'leeg', naam:'Lege staat', cat:'Elementen', el:1,
  wat:'Scherm voor als er nog niets is: beeld, uitleg en één duidelijke eerste stap.',
  gedrag:'Toon dit alleen als laden klaar is en er echt geen gegevens zijn. Gebruik een aparte tekst bij een zoekopdracht zonder resultaat.',
  html:el('leeg',`  <div class="beeld" aria-hidden="true"></div>
  <h2>Nog geen projecten</h2>
  <p class="zacht">Maak je eerste project en nodig daarna je team uit.</p>
  <button class="knop">Nieuw project</button>`),
  css:`.leeg { display: grid; gap: 14px; justify-items: center; padding: 48px 32px; text-align: center;
  .beeld { width: 120px; margin-bottom: 8px; }
  h2 { font-size: 26px; }
}` },
];

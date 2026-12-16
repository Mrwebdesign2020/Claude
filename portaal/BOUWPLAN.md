# Mr. Webdesign Portaal — Bouwplan

> Hoe we het portaal op `portaal.mrwebdesign.nl` bouwen, uitgaande van de ontworpen schermen.
> Status: **v1** — 14 december 2026 · hoort bij [PLAN.md](PLAN.md) (wat en waarom). Dit document beschrijft **hoe en in welke volgorde**.
> Ontwerp: [Figma — ontwerp v3](https://www.figma.com/design/AOBsY1qtBCKRPCobAWUzzg). Schermcodes (T1, K3, E2 …) komen overeen met de framenamen in Figma.

---

## Inhoud

1. [Werkwijze](#1-werkwijze)
2. [Schermen → bouwblokken (overzicht)](#2-schermen--bouwblokken-overzicht)
3. [Fundament (sprint 0)](#3-fundament-sprint-0)
4. [Designsystem in code](#4-designsystem-in-code)
5. [Fase 1 — Klantportaal, support en timer](#5-fase-1--klantportaal-support-en-timer)
6. [Fase 2 — Ochtendbriefing](#6-fase-2--ochtendbriefing)
7. [Fase 3 — Projecten, klanten en rapportage](#7-fase-3--projecten-klanten-en-rapportage)
8. [Fase 4 — Leads](#8-fase-4--leads)
9. [Toestanden per scherm (leeg, laden, fout)](#9-toestanden-per-scherm-leeg-laden-fout)
10. [Mobiel](#10-mobiel)
11. [Testen en kwaliteit](#11-testen-en-kwaliteit)
12. [Uitrol en omgevingen](#12-uitrol-en-omgevingen)
13. [Planning en volgorde](#13-planning-en-volgorde)
14. [Definition of done](#14-definition-of-done)
15. [Stand van de bouw](#15-stand-van-de-bouw)

---

## 1. Werkwijze

- **Per scherm bouwen, van onder naar boven.** Elk scherm heeft een schermkaart (§5–§8) met: route, rol, componenten, API, tabellen en acceptatiecriteria. Eerst de data en de API met tests, dan het scherm.
- **Figma is de bron voor het uiterlijk, PLAN.md voor het gedrag.** Botsen ze, dan wint PLAN.md en passen we Figma aan.
- **Voorbeelddata = de data uit het ontwerp.** De seeder (`wp mrw seed`) maakt exact de situatie uit Figma: maandag 14 december 2026, Supportbord met 10 open kaarten (T-1031 t/m T-1052), Bakkerij Jansen met 3 open tickets, P-0087 Kapsalon Noor, L-0311. Zo kun je elk gebouwd scherm direct naast het ontwerp leggen. Alle namen zijn verzonnen.
- **Kleine stappen naar staging.** Elk scherm gaat afzonderlijk naar staging; productie pas aan het eind van een fase.

## 2. Schermen → bouwblokken (overzicht)

| Code | Scherm | Route | Rol | Fase | Belangrijkste endpoints | Tabellen |
|---|---|---|---|:-:|---|---|
| K1 | Inloggen | `/inloggen` | iedereen | 1 | `POST /auth/link`, `POST /auth/wachtwoord` | wp_users, `mrw_inlogtokens` |
| K2 | Check je mail | `/inloggen/verstuurd` | iedereen | 1 | `POST /auth/code` | `mrw_inlogtokens` |
| K3 | Overzicht | `/portaal` | klant | 1 (projectfase: 3) | `GET /portaal/overzicht` | kaarten, kolommen |
| K4 | Nieuw ticket | `/portaal/nieuw` | klant | 1 | `POST /tickets`, `POST /kaarten/{id}/bijlagen` | kaarten, bijlagen, websites |
| K5 | Ticket bekijken | `/portaal/tickets/{nummer}` | klant | 1 | `GET /kaarten/{id}`, `GET/POST /kaarten/{id}/berichten` | kaarten, berichten, bijlagen |
| K6 | Mobiel nieuw ticket | = K4 | klant | 1 | = K4 | = K4 |
| K7 | Mijn tickets | `/portaal/tickets` | klant | 1 | `GET /portaal/tickets?status=&q=` | kaarten |
| K8 | Gegevens | `/portaal/gegevens` | klant | 1 | `GET/PATCH /portaal/gegevens`, `POST /portaal/collegas` | klant_contacten, klanten |
| K9 | Mobiel ticket bekijken | = K5 | klant | 1 | = K5 | = K5 |
| T1 | Ochtendbriefing | `/team/briefing` | team | 2 | `GET /briefings/vandaag`, `POST /kaarten/{id}/prioriteit-overnemen` | briefings, kaarten |
| T2 | Supportbord | `/team/support` | team | 1 | `GET /kaarten?bord=support`, `POST /kaarten/{id}/verplaats` | kaarten, kolommen, toewijzingen |
| T3 | Kaart geopend (zijpaneel) | `/team/support/{nummer}` | team | 1 (checklist: 3) | `GET/PATCH /kaarten/{id}`, berichten, bijlagen, `tijdregels`, `activiteit`, `checklist` | alle kaarttabellen |
| T4 | Projectbord | `/team/projecten` | team | 3 | `GET /kaarten?bord=projecten` | kaarten, tijdregels |
| T5 | Leadbord | `/team/leads` | team | 4 | `GET /kaarten?bord=leads` | kaarten, lead_inzendingen |
| T6 | Mijn werk | `/team/mijn-werk` | team | 1 | `GET /kaarten?toegewezen=mij&open=1` | kaarten, toewijzingen |
| T7 | Uren | `/team/uren` | team | 1 | `GET/POST/PATCH/DELETE /tijdregels` | tijdregels |
| T8 | Rapportage | `/team/rapportage` | beheerder | 3 (basis-CSV: 1) | `GET /rapportage/uren`, `GET /rapportage/uren.csv` | tijdregels, contracten |
| T9 | Klantdossier | `/team/klanten/{id}` | beheerder | 3 (basis: 1) | `GET/PATCH /klanten/{id}`, websites, contracten | klanten, websites, contracten |
| T10 | Timer stoppen | modal, overal in `/team` | team | 1 | `POST /timer/stop` | tijdregels |
| T11 | Snelmenu Nieuw (toets N) | overlay, overal in `/team` | team | 1 (lead/project: 3–4) | `POST /tickets`, `POST /kaarten` | kaarten |
| T12 | Mobiel mijn werk + timer | = T6 | team | 1 | = T6 + `/timer` | = T6 |
| T13 | Lijstweergave | `/team/support?weergave=lijst` | team | 1 | = T2 (+ sortering) | = T2 |
| T14 | Lead omzetten | modal op T5 | team | 4 | `POST /kaarten/{id}/omzetten` | klanten, kaarten, klant_contacten |
| T15 | Instellingen | `/team/instellingen/{tab}` | beheerder | 1 (deels), 2–4 | `/instellingen/*` | borden, kolommen, contracten, users, opties |
| T16 | Klanten | `/team/klanten` | beheerder | 1 | `GET /klanten?q=` | klanten (+ aggregaten) |
| E1 | Ticket ontvangen | e-mail | klant | 1 | — | — |
| E2 | Reactie team | e-mail | klant | 1 | — | — |
| E3 | Inloglink | e-mail | iedereen | 1 | — | — |
| E4 | Ochtendbriefing | e-mail | team | 2 | — | — |

**Nieuw ten opzichte van PLAN.md §13** (voortgekomen uit de schermen): `/auth/*`, `/portaal/*` (klantgerichte samenvattingen zonder interne velden), `/kaarten/{id}/prioriteit-overnemen` (T1), `/kaarten/{id}/checklist` en `/activiteit` (T3), `/klanten` (T16/T9), `/instellingen/*` (T15), `/rapportage/uren.csv` (T8). De tabel `mrw_inlogtokens` (hash van de token + 6-cijferige code, vervaltijd, gebruikt_op, ip) komt bij het datamodel.

## 3. Fundament (sprint 0)

Pas daarna zijn schermen zinvol te bouwen.

| # | Taak | Klaar als |
|---|---|---|
| 0.1 | Hosting: productie + staging op EU-hosting, DNS `portaal.mrwebdesign.nl` en `staging.portaal.mrwebdesign.nl` (staging achter basic auth), SSL | Beide omgevingen tonen een lege WordPress over HTTPS |
| 0.2 | Repo-indeling: `plugin/mrw-portaal`, `theme/mrw-portaal-theme`, `composer.json`, `.github/workflows/ci.yml`, lokaal via `wp-env` | `composer install && npm ci` en `wp-env start` werken |
| 0.3 | `wp-config`: `DISALLOW_FILE_EDIT`, `DISABLE_WP_CRON`, debug uit, pad voor privé-opslag buiten de webroot; geheimen alleen via omgevingsvariabelen, nooit in Git | Config-check in CI slaagt; `.env` staat in `.gitignore` |
| 0.4 | `Install/Schema.php` met alle tabellen uit PLAN.md §5 + `mrw_inlogtokens`; migratieversie in een optie | Activeren maakt alle tabellen; opnieuw activeren verandert niets |
| 0.5 | `Install/Roles.php`: vier rollen + capabilities (`mrw_ticket_indienen`, `mrw_bord_bewerken`, `mrw_tijd_schrijven`, `mrw_beheer`, `mrw_beoordeling_schrijven`) | Unit test per rol op de rechtentabel uit PLAN.md §4 |
| 0.6 | `Services/Rechten`: één plek die bepaalt of gebruiker X kaart/bericht/bijlage Y mag zien of wijzigen | Isolatietest klant A ↔ klant B is groen (zie §11) |
| 0.7 | API-basis: prefix `/api`, namespace `mrw/v1`, gedeelde controller met nonce-check, rechten-check, foutformaat `{code, bericht, velden}` | Een testendpoint geeft 401/403/422 in het afgesproken formaat |
| 0.8 | White-label (PLAN.md §16): routes `/inloggen`, doorsturen van `wp-login.php`/`wp-admin`, geen generator/emoji/RSD, standaardmails uit, `noindex`, eigen 403/404 | Scanner-check (§11) vindt geen WordPress-sporen in de HTML van K1, K3 en T2 |
| 0.9 | Seeder `wp mrw seed --scenario=ontwerp` met de voorbeelddata uit Figma | Na seeden toont de database exact de aantallen uit T2 (10 open, chips 10/2/5) |
| 0.10 | Mail: SMTP-dienst met SPF/DKIM/DMARC, basis-mailsjabloon (`templates/emails/basis.php`) | Testmail komt aan zonder spam-markering |

## 4. Designsystem in code

De Figma-variabelen en tekststijlen worden één-op-één CSS-variabelen in `theme/assets/css/tokens.css`. Componenten krijgen dezelfde naam als in Figma.

### Tokens

```css
:root {
  /* kleur */
  --teal-900:#082525; --teal-800:#0D3B3B; --teal-700:#124343; --teal-600:#1F5552; --teal-500:#2F7D74;
  --creme-100:#F5F3EB; --creme-200:#ECE9DE; --creme-300:#DDD9CB; --wit:#FFFFFF;
  --lime:#E7EFB1; --roest:#C94A28; --roest-donker:#A93B1E; --roest-zacht:#F6E1D9;
  --tekst-primair:#0D3B3B; --tekst-secundair:#5B6B68; --tekst-zacht:#616D69;
  --succes:#2E7048; --p2-tekst:#8A560B;
  /* typografie */
  --font-kop:"Neue Montreal","Hanken Grotesk",system-ui,sans-serif;
  --font-tekst:"Manrope",system-ui,sans-serif;
  --font-accent:"Libre Baskerville",Georgia,serif;
  --font-mono:"Geist Mono",ui-monospace,monospace;
}
```

- **Lettertypen zelf hosten** (geen Google Fonts-verzoek, AVG). Neue Montreal alleen als de licentie webgebruik dekt; anders Hanken Grotesk, zoals in het ontwerp.
- Tekststijlen als utility-klassen: `.display-xl`, `.kop-h1` (30/bold/-1,5%), `.kop-h2`, `.kop-h3`, `.tekst-m`, `.tekst-m-vet`, `.tekst-s`, `.tekst-s-vet`, `.label-s` (12/semibold, geen hoofdletters), `.accent-serif`, `.timer` (Geist Mono, `font-variant-numeric: tabular-nums`).

### Ontwerpregels die de code afdwingt

| Regel | Hoe in code |
|---|---|
| Roest alleen voor hoofdactie en P1 | Alleen `.knop--primair` en `.prio--p1` gebruiken `--roest`. Een stylelint-regel weigert `--roest` in andere bestanden. |
| Eén gevulde knop per scherm | Review-checklist + Playwright-check: per pagina maximaal één zichtbare `.knop--primair` |
| Kleur hoort bij prioriteit, status is neutraal | Component `status` heeft geen kleurvarianten, alleen een gekleurde stip uit een vaste lijst |
| Alle tekst ≥ 4,5:1 | axe-core in de E2E-tests (§11) |
| Labels zonder hoofdletters | Geen `text-transform: uppercase` in de codebase (stylelint) |
| Getallen rechts uitgelijnd | Tabelcel-klasse `.getal` (rechts, tabular-nums) voor uren, aantallen, bedragen |
| Geen reactietermijn naar klanten | Klanttemplates en e-mails tonen nooit `reactietijd_uren`; de klant-API geeft dat veld niet terug (test) |
| Tips inline en wegklikbaar | Component `tip` bewaart "weggeklikt" per gebruiker in user meta |

### Componenten (PHP-partial + Alpine-component)

| Figma-component | Code | Gebruikt in |
|---|---|---|
| Knop (Primair, Secundair, Donker, Spook, Op donker) | `partials/knop.php` | overal |
| Prio (P1–P4) | `partials/prio.php` | T1–T6, T13 |
| Status | `partials/status.php` (stip + label; klantlabel via `kolommen.klant_label`) | K3, K5, K7, T2, T13 |
| Avatar | `partials/avatar.php` (initialen, geen externe Gravatar) | T2–T6 |
| Invoerveld | `partials/veld.php` (label, hulptekst, foutmelding, `aria-describedby`) | K1, K4, K8, T10, T14, T15 |
| Kaart | `partials/kaart.php` + `kaart.js` | T2, T4, T5 |
| Projectkaart / Leadkaart | varianten van Kaart | T4 / T5 |
| Zijbalk team | `partials/zijbalk-team.php` (badges uit één tel-endpoint) | alle T-schermen |
| Topbalk (met lopende timer) | `partials/topbalk.php` + `timer.js` | alle T-schermen |
| Klantheader | `partials/klantheader.php` | alle K-schermen |
| Iconen | één SVG-sprite `assets/icons.svg` (export uit Figma) | overal |

## 5. Fase 1 — Klantportaal, support en timer

Volgorde binnen de fase: **inloggen → klant meldt een ticket → team behandelt het → tijd → e-mails → beheer**. Na elke stap is er iets bruikbaars op staging.

### 1A — Inloggen (K1, K2, E3)

**K1 Inloggen** — `/inloggen`
- Eén veld (e-mail) + knop "Stuur inloglink". Link "Inloggen met wachtwoord" opent wachtwoord + 2FA (verplicht voor het team).
- `POST /auth/link`: antwoordt **altijd** hetzelfde ("Als dit adres bekend is, staat er een mail klaar") om te voorkomen dat iemand kan testen welke adressen bestaan. Limiet: 5 aanvragen per uur per e-mail en per IP.
- Token: 32 bytes random, alleen de hash in `mrw_inlogtokens`, 15 minuten geldig, één keer bruikbaar. Daarnaast een 6-cijferige code voor wie de mail op een ander apparaat leest.
- Acceptatie: klant logt in zonder wachtwoord; teamaccount kan niet zonder 2FA; een tweede klik op dezelfde link geeft een nette "Deze link is al gebruikt"-pagina met een knop voor een nieuwe.

**K2 Check je mail** — toont het adres, de code-invoer (6 vakjes, plakken werkt) en "Opnieuw sturen" (na 60 s actief).

**E3 Inloglink** — mailsjabloon met knop en code. Geen tracking-pixels.

### 1B — Klant meldt een ticket (K3, K4, K6, E1)

**K3 Overzicht** — `/portaal`
- Blok "Wacht op jou" bovenaan (alleen als er tickets in die kolom staan), daarna open tickets, daarna (fase 3) projectfase.
- `GET /portaal/overzicht` geeft een klantveilige weergave: nummer, titel, klantlabel van de status, laatste activiteit. Nooit `prioriteit`, `ai_*`, interne berichten of reactietermijn.
- Acceptatie: met de seed ziet Bakkerij Jansen T-1042, T-1043, T-1044.

**K4 Nieuw ticket** — `/portaal/nieuw`
- Stap 1: type kiezen (Storing / Wijziging / Nieuw verzoek / Vraag), tegels met icoon. Stap 2: de velden per type uit PLAN.md §7. Website-keuze verborgen als de klant er maar één heeft.
- Bijlagen: slepen, plakken met Ctrl+V, kiezen. Upload start direct (`POST /kaarten/concept/bijlagen` met een concept-id), met voortgang per bestand; het ticket wacht niet op het indienen.
- Automatisch meegestuurd: browser, schermgrootte, verwijzende pagina (in `velden.context`).
- Bevestigingsscherm: "Ticket T-1053 is binnen" + wat er nu gebeurt, **zonder termijn**.
- Acceptatie: storing met screenshot indienen kost ≤ 3 klikken na het openen van het formulier; een SVG of .exe wordt geweigerd met een begrijpelijke melding; 26 MB wordt geweigerd vóór het uploaden.

**K6 Mobiel** — zelfde template, één kolom, cameraknop (`accept="image/*" capture`).

**E1 Ticket ontvangen** — samenvatting van wat de klant invulde + knop naar het ticket.

### 1C — Team behandelt het (T2, T3, T13, T6, T12, T11)

**T2 Supportbord** — `/team/support`
- Vijf kolommen uit `mrw_kolommen`. Kaart toont nummer, titel, klant, prio, deadline, avatars, lopende timer.
- Slepen met SortableJS → `POST /kaarten/{id}/verplaats {kolom_id, voor_id, na_id}`; de server berekent de fractionele `volgorde`. Optimistisch bijwerken, bij een fout terugzetten met een melding.
- Filterchips "Alles 10 · Mijn kaarten 2 · P1+P2 5" en filters (klant, toegewezen, label, prio, deadline) in de URL, zodat een gefilterd bord deelbaar is.
- Toetsenbord: pijltjes tussen kaarten, Enter opent, `N` opent het snelmenu.
- Verversen: elke 30 s `GET /kaarten?...&sinds=` (alleen wijzigingen). Websockets zijn niet nodig voor 2–5 mensen.
- Acceptatie: met de seed exact de verdeling uit Figma; slepen naar "Wacht op klant" zet `wacht_op_klant_sinds` en mailt de klant.

**T3 Kaart geopend** — zijpaneel op `/team/support/{nummer}` (eigen URL, terug-knop werkt)
- Kop: nummer, titel (inline bewerkbaar), prio, status, toegewezen, timerknop.
- AI-advies-blok (leeg in fase 1, gevuld vanaf fase 2).
- Tabs: **Gesprek** (berichten + bijlagen, schakelaar Intern / Naar klant, standaard **Intern**, intern duidelijk anders gekleurd), **Tijd** (tijdregels van deze kaart), **Bestanden**, **Checklist** (fase 3), **Logboek** (`mrw_activiteit`, alleen lezen).
- Versturen "Naar klant" vraagt geen extra bevestiging maar de knop wisselt van tekst ("Stuur naar klant") zodat het een bewuste keuze is.
- Acceptatie: een intern bericht verschijnt nooit in K5 of in een e-mail (test); bewerken kan 15 minuten.

**T13 Lijstweergave** — zelfde data als T2 als tabel; sorteren op kolomkop; getallen rechts. Schakelaar bord/lijst wordt per gebruiker onthouden.

**T6 Mijn werk** — mijn open kaarten van alle borden, gesorteerd op prio en deadline; groepen "Vandaag", "Deze week", "Later".

**T12 Mobiel mijn werk** — T6 in één kolom met de timer onderaan vast.

**T11 Snelmenu Nieuw** — toets `N` of de plusknop: Ticket (fase 1), Project (3), Lead (4), Tijd schrijven. Ticket namens een klant aanmaken kiest eerst de klant.

### 1D — Tijd (Topbalk-timer, T10, T7)

- **Timer in de topbalk**: `GET /timer` bij het laden, daarna loopt de klok lokaal vanaf `start_op` van de server. Start op een andere kaart → de vorige wordt gestopt en T10 opent voor de omschrijving.
- **T10 Timer stoppen** — modal: verstreken tijd (aanpasbaar), omschrijving (verplicht), factureerbaar (standaard volgens contract). `POST /timer/stop`.
- **T7 Uren** — weekoverzicht per dag, regels toevoegen/aanpassen/verwijderen; gefactureerde regels zijn op slot; totalen rechts uitgelijnd.
- Cron (elke 5 min): timers > 4 uur → mail aan de eigenaar.
- Acceptatie: timer starten op laptop, pagina sluiten, op telefoon openen → loopt door; twee timers tegelijk is onmogelijk (ook bij gelijktijdige requests: unieke index op `user_id` waar `eind_op IS NULL`, via een gegenereerde kolom).

### 1E — Klant volgt het (K5, K9, K7, E2)

**K5 Ticket bekijken** — gesprek (alleen `zichtbaarheid = klant`), status met klantlabel, reageren met bijlagen, knop "Dit is opgelost" (sluit het ticket).
- Reageert de klant terwijl het ticket in "Wacht op klant" staat → automatisch naar "Ingepland" + melding aan toegewezen personen.

**K9 Mobiel** — K5 met de invoer onderaan vast.

**K7 Mijn tickets** — open en gesloten tickets, filter op status, zoeken op titel/nummer (server-side, `LIKE` op titel en nummer).

**E2 Reactie team** — tekst van het bericht + knop "Bekijk en reageer". In de MVP geen antwoorden per mail (zie PLAN.md §14).

### 1F — Beheer basis (K8, T16, T9-basis, T15-deels, T8-basis)

- **K8 Gegevens** — eigen naam, e-mailvoorkeuren; het hoofdcontact nodigt collega's uit (E3-variant "uitnodiging").
- **T16 Klanten** — lijst met zoeken, aantal open tickets, uren deze maand (rechts uitgelijnd), contract.
- **T9 Klantdossier (basis)** — contactpersonen, websites (met link naar de wachtwoordmanager, nooit wachtwoorden), contract, open kaarten. De rest in fase 3.
- **T15 Instellingen (fase 1-tabs)** — Borden & kolommen (naam, volgorde, klantlabel, eindstatus), Contracten, Gebruikers & rollen, E-mails (afzender, onderwerpen), Beveiliging (2FA-status, actieve sessies).
- **T8 Rapportage (basis)** — alleen uren per klant per maand + CSV-export (afgerond per 15 min in de export, ruwe minuten in de database).

**Fase 1 is klaar** volgens PLAN.md §18, plus: alle K-schermen en T2, T3, T6, T7, T10–T13, T16 komen visueel overeen met Figma (schermafdrukvergelijking op 1440 px en 390 px).

## 6. Fase 2 — Ochtendbriefing

| Onderdeel | Taak | Klaar als |
|---|---|---|
| Briefing-gebruiker | Rol `mrw_briefing`, applicatiewachtwoord, alleen de nodige capabilities | Kan lezen en `beoordeling`/`briefings` schrijven; elke andere schrijfactie geeft 403 (test) |
| `GET /briefing/context` | Alle open kaarten met velden, laatste berichten (ingekort), uren, contract, `wacht_op_klant_sinds`, lopende timers, nieuwe leads | Eén aanroep, < 2 s met 500 open kaarten |
| `PUT /kaarten/{id}/beoordeling` | Schrijft `ai_prioriteit`, `ai_toelichting`, `ai_beoordeeld_op`; nooit `prioriteit` | Logboekregel "AI-voorstel" |
| `POST /briefings` | Slaat `inhoud_md` + `samenvatting` op; optioneel mailen (E4) | Eén briefing per datum (UNIQUE) |
| **T1 Ochtendbriefing** | Dagplan in volgorde, per kaart voorstel + toelichting + knop "Prioriteit overnemen" (`POST /kaarten/{id}/prioriteit-overnemen`), blokken Projecten, Leads, Openstaand bij klanten, Uren gisteren | Overnemen kost één klik en verschijnt in het logboek |
| **T3 AI-advies** | Het blok in het zijpaneel toont voorstel + toelichting | Verschilt het voorstel van de prio, dan staat er "Overnemen" |
| **E4** | Mailsjabloon met dezelfde inhoud als T1 | Om 05:00 in de inbox |
| **T15 Koppelingen → Ochtendbriefing** | Status van de laatste run, applicatiewachtwoord intrekken/vernieuwen | Intrekken stopt de volgende run direct |
| Geplande taak | Claude Code-taak om 05:00 Europe/Amsterdam; host `portaal.mrwebdesign.nl` in de netwerkinstellingen, applicatiewachtwoord als netwerkgeheim | Twee weken schaduwdraaien zonder fouten |

Tickettekst is onbetrouwbare invoer: de briefing-sessie kan niets naar klanten sturen en niets verwijderen (PLAN.md §15).

## 7. Fase 3 — Projecten, klanten en rapportage

- **T4 Projectbord** — kolommen Intake → Afgerond; Projectkaart met budgetbalk (besteed / begroot, rood vanaf 100%), deadline, fase. Meldingen bij 80% en 100%.
- **T3 voor projecten** — zelfde zijpaneel, extra tab **Tickets** (tickets met `parent_id`) en **Checklist** actief (sjablonen uit T15).
- **K3 projectfase** — voor projecten met `zichtbaar_voor_klant`: fase als stappenbalk, zonder uren tenzij de klant uren mag zien.
- **T9 Klantdossier volledig** — interne notities, alle kaarten, uren totaal en per maand, contractverbruik.
- **T8 Rapportage volledig** — uren per klant / project / medewerker / periode, begroot tegenover besteed, contractverbruik, CSV per weergave.
- **T15** — tab Checklist-sjablonen; zichtbaarheid uren per klant.
- **T11** — "Project" actief.

## 8. Fase 4 — Leads

- **Webhook** `POST /api/mrw/v1/leads/inbound`: HMAC-SHA256 over de ruwe body met tijdstempel-header (max. 5 minuten oud, tegen herhaalde verzoeken); ruwe payload opslaan; dubbel = zelfde e-mail + URL binnen 24 uur.
- **T15 Koppelingen → Scanformulier** — geheim genereren/roteren, veldkoppeling formulierveld → kaartveld, laatste 20 inzendingen met status (verwerkt / dubbel / fout).
- **T5 Leadbord** — Leadkaart met bedrijf, gescande URL, scanscore, bron, leeftijd; kolommen Nieuw binnen → Gewonnen/Verloren.
- **T14 Lead omzetten** — modal na slepen naar "Gewonnen" of via de knop: nieuwe klant of bestaande koppelen (zoeken), projectnaam, begrote uren, uitnodiging voor het portaal aan/uit. Eén transactie: klant + contact + projectkaart (`parent_id` = lead) + notities en bijlagen meenemen.
- **T1** — blok Leads (nieuwe scans, offertes zonder reactie).
- **T11** — "Lead" actief.
- Acceptatie: een scan op de website staat binnen een minuut op het leadbord; een verzoek met een foute handtekening geeft 401 en maakt niets aan.

## 9. Toestanden per scherm (leeg, laden, fout)

Elk scherm krijgt deze vier toestanden; ze zijn onderdeel van de acceptatie.

| Scherm | Leeg | Laden | Fout | Geen toegang |
|---|---|---|---|---|
| K3 / K7 | "Nog geen tickets. Iets aan de hand met je website? Meld het hier." + knop Nieuw ticket | Skelet van 3 regels | Melding bovenaan + "Opnieuw proberen" | Doorsturen naar `/inloggen` |
| K4 | — | Upload-voortgang per bestand | Velden blijven bewaard (localStorage-concept); fout per veld | — |
| K5 / K9 | Gesprek: "Nog geen reacties" | Skelet | Bericht blijft in het invoerveld staan | 404 (niet 403: verraadt niet dat het ticket bestaat) |
| T2 / T4 / T5 | Per kolom grijze tekst "Leeg"; heel bord leeg: korte uitleg + knop | Skelet-kaarten | Slepen mislukt → kaart terug + melding | Klant → 404 |
| T3 | Per tab een korte zin | Paneel opent direct met kop, tabs laden apart | Fout per tab, rest werkt door | — |
| T1 | "De briefing van vandaag is nog niet klaar" + tijd van de laatste run | — | "De briefing is vannacht niet gelukt" + link naar T15 | Alleen team |
| T6 / T12 | "Niets aan jou toegewezen. Kijk op het supportbord." | Skelet | Melding | — |
| T7 / T8 | "Nog geen uren in deze periode" | Skelet-tabel | Melding | T8 alleen beheerder |
| T16 / T9 | "Nog geen klanten" + knop | Skelet | Melding | Alleen beheerder |

## 10. Mobiel

- Breekpunten: 390 px (ontwerp K6, K9, T12), 768 px, 1440 px (ontwerp desktop).
- **Klant**: alle K-schermen volledig mobiel; K4 en K5 zijn ontworpen voor één hand (invoer onderaan, grote tikvlakken ≥ 44 px).
- **Team**: op mobiel alleen T6/T12, T3 (volledig scherm), timer en T11. Borden tonen op mobiel één kolom tegelijk met tabs per kolom; slepen wordt "Verplaats naar…" in een menu.
- Geen aparte app; wel een webmanifest zodat het portaal op het beginscherm kan.

## 11. Testen en kwaliteit

| Soort | Wat | Waar |
|---|---|---|
| **Isolatie (blokkerend)** | Klant A kan geen kaart, bericht, bijlage, website of tijdregel van klant B ophalen via welk endpoint dan ook; klant ziet nooit `zichtbaarheid = intern`, `prioriteit`, `ai_*`, `reactietijd_uren` | PHPUnit, draait bij elke push |
| Rechten | De volledige tabel uit PLAN.md §4 als data-gedreven test | PHPUnit |
| Domein | Timer (één per persoon, door herladen heen), fractionele volgorde, automatische statusovergangen, budgetmeldingen, dubbele leads, HMAC | PHPUnit |
| API | Elk endpoint: 401 zonder login, 403 verkeerde rol, 422 foute invoer, 200 goed | PHPUnit (REST-server in tests) |
| E2E | Kernflows: inloggen met magic link → ticket met screenshot → team sleept, reageert, schrijft tijd → klant ziet reactie; lead → project | Playwright op staging |
| Visueel | Schermafdruk per scherm met seed-data, vergeleken met de vorige versie; eerste keer handmatig naast Figma | Playwright |
| Toegankelijkheid | axe-core op elk scherm (contrast ≥ 4,5:1, labels, focus); toetsenbordbediening van het bord | Playwright + axe |
| White-label | Script dat de HTML, headers en bekende paden (`/wp-json`, `/wp-login.php`, `/readme.html`, `/xmlrpc.php`) controleert | CI tegen staging |
| Statische analyse | PHPStan level 6, WordPress Coding Standards, stylelint (regels uit §4), ESLint | CI |
| Beveiliging | Upload-tests (MIME-spoofing, SVG, te groot), CSRF zonder nonce, rate-limit op `/auth/link`; vóór livegang een korte pentest-ronde | PHPUnit + handmatig |

## 12. Uitrol en omgevingen

- **Lokaal** (`wp-env`) → **staging** (`staging.portaal.mrwebdesign.nl`, automatisch bij push naar de hoofdbranch, seed-data) → **productie** (`portaal.mrwebdesign.nl`, handmatig met een tag).
- Uitrol = `rsync` van plugin en thema + `wp mrw migrate` + cache legen. Terugrollen = vorige tag uitrollen; migraties zijn alleen toevoegend tot een fase is afgerond.
- Geheimen (SMTP, HMAC-geheim, applicatiewachtwoord) staan in de omgeving van de server en in de netwerkgeheimen van de briefing-taak, nooit in de repo.
- Back-ups en hersteltest volgens PLAN.md §15, eerste hersteltest vóór de livegang van fase 1.
- **Overstap van WhatsApp:** livegang van fase 1 met 2–3 proefklanten, twee weken later alle klanten met een uitnodigingsmail (E3-variant) en een vaste reactie voor WhatsApp: "Meld het in je portaal, dan staat het direct bij ons op het bord."

## 13. Planning en volgorde

Indicatie voor 1 ontwikkelaar, inclusief tests. Weken lopen door.

| Week | Werk | Op staging |
|---|---|---|
| 1 | Sprint 0 (fundament, tokens, componenten, seeder) | Lege huisstijl-pagina's, white-label-check groen |
| 2 | 1A inloggen + 1B overzicht en nieuw ticket | Klant kan inloggen en een ticket met screenshot melden |
| 3 | 1C supportbord, zijpaneel, lijst | Team behandelt tickets op het bord |
| 4 | 1C mijn werk + snelmenu, 1D timer en uren | Tijd schrijven werkt overal |
| 5 | 1E klantkant + e-mails, 1F beheer basis | Fase 1 compleet |
| 6 | Testronde, pentest, proefklanten live | **Livegang fase 1** |
| 7 | Fase 2 API + T1 + E4 + geplande taak | Schaduwdraaien start |
| 8–9 | Fase 3 projectbord, dossier, rapportage (schaduwdraaien loopt) | **Fase 2 live** eind week 8 |
| 10 | Fase 3 afronden | **Fase 3 live** |
| 11 | Fase 4 webhook, leadbord, omzetten | **Fase 4 live** |

## 14. Definition of done

Een scherm is af als:

1. Het overeenkomt met Figma op 1440 px en (waar ontworpen) 390 px.
2. Leeg, laden, fout en geen toegang zijn gebouwd (§9).
3. Alle endpoints die het gebruikt rechten-, isolatie- en invoertests hebben.
4. axe-core geen fouten geeft en het met alleen het toetsenbord te bedienen is.
5. Er nergens WordPress zichtbaar is (white-label-check).
6. Het op staging staat met seed-data en iemand van het team het heeft doorgeklikt.

## 15. Stand van de bouw

### Sprint 0 + 1A — 14 december 2026

| # | Onderdeel | Stand | Waar |
|---|---|---|---|
| 0.1 | Hosting | WordPress 7.2 / PHP 8.4 op SiteGround, `portaal.mrwebdesign.nl`, gekoppeld met WPVibe. **Nog geen staging.** | — |
| 0.2 | Repo-indeling | ✅ `plugin/mrw-portaal`, `theme/mrw-portaal-theme`, `bin/bouw-zips.sh` | `portaal/` |
| 0.3 | wp-config | ⏳ Bij installatie: zie "Installeren" hieronder | — |
| 0.4 | Schema | ✅ Alle tabellen uit PLAN.md §5 + `mrw_inlogtokens`, migratieversie in een optie | `Install/Schema.php` |
| 0.5 | Rollen | ✅ Vier rollen + tien capabilities, getest tegen de tabel uit PLAN.md §4 | `Install/Roles.php` |
| 0.6 | Rechten | ✅ Eén service voor kaarten, berichten, bijlagen en lijsten; isolatietests groen | `Services/Rechten.php` |
| 0.7 | API-basis | ✅ `/api/mrw/v1`, nonce- en rechtencheck, foutformaat `{code, bericht, velden}` | `Api/` |
| 0.8 | White-label | ✅ Geen generator/emoji/RSD/feeds/XML-RPC/speculation rules, `/api` i.p.v. `/wp-json`, assets onder `/assets/`, `noindex`, eigen 404, geen WordPress-mails, wp-admin alleen voor beheerders | `WhiteLabel/WhiteLabel.php` |
| 0.9 | Seeder | ✅ `wp mrw seed`: exact de situatie uit Figma T2 (10 kaarten, chips 10/2/5, lopende timer van Daan op T-1042) | `Cli/Seeder.php` |
| 0.10 | Mail | ✅ Basissjabloon + E3; ⏳ SMTP-dienst en SPF/DKIM/DMARC bij installatie | `Mail/`, `templates/emails/` |
| 1A | K1, K2, E3 | ✅ Inloglink + code, wachtwoord voor het team, 2FA via de plugin *Two Factor* zodra die actief is, limieten, sessieduur (klant 30 dagen, team 12 uur) | `Auth/`, `templates/inloggen*.php` |

**Getest:** 33 PHPUnit-tests (114 controles) tegen WordPress 7.2: isolatie klant A ↔ B, rechtentabel, inloglink (één keer, verlopen, alleen hashes, 5 foute codes, limiet, gelijk antwoord), API-formaat, volgorde. Plus een Playwright-doorloop van K1 → mail → K2 → ingelogd, team met wachtwoord, en rollen die op elkaars schermen een 404 krijgen.

**Bewuste afwijkingen van PLAN.md**
- ENUM-kolommen zijn `VARCHAR` met controle in de code: makkelijker migreren en ook te testen op SQLite. JSON-kolommen zijn `LONGTEXT` (bij MariaDB is JSON daar een alias van).
- Eén lopende timer per persoon wordt in de database afgedwongen met de kolom `tijdregels.loopt_user_id` + UNIQUE-index (NULL zodra de timer stopt).
- `/wp-json` blijft intern werken voor koppelingen (WPVibe, de briefing). Niet-ingelogde bezoekers krijgen daar en onder `/api/wp/v2` een 404; alleen `mrw/v1` en de versie-ping van WPVibe zijn publiek.
- `wp-login.php` stuurt door naar `/inloggen`, behalve voor uitloggen en wachtwoord herstellen (tot de eigen routes daarvoor er zijn). Noodtoegang: `define( 'MRW_WP_LOGIN_TOEGESTAAN', true );` in wp-config.php.
- K2: de code is één invoerveld (plakken en automatisch invullen werken beter dan zes vakjes).

### Live-controle — 14 december 2026 (versie 0.1.0)

Plugin en thema actief, 18 tabellen aangemaakt (prefix `msd_`), 3 borden met 5/7/5 kolommen, WPVibe-koppeling werkt nog.

| Controle | Uitkomst |
|---|---|
| `/` en `/portaal/` zonder login | ✅ 302 naar `/inloggen` (met `terug`) |
| `/wp-login.php` | ✅ 302 naar `/inloggen` |
| `/wp-admin/` zonder login | ✅ 403 (SiteGround Security) |
| `/api/wp/v2/users`, `/wp-json/`, `/feed/` | ✅ 404 |
| `/api/mrw/v1/ik` zonder login | ✅ 401 in eigen formaat |
| `/xmlrpc.php` | ✅ geblokkeerd door SiteGround |
| Headers | ✅ geen `X-Powered-By` en geen `Link` naar de API; inlogpagina niet gecachet |
| `/readme.html` | ❌ openbaar → opgelost in 0.1.1 (404 via .htaccess) |
| `/assets/` | ❌ regel stond niet in .htaccess → 0.1.1 schrijft hem zelf bij elke update |
| HTML | ❌ inline `global-styles`, `body class="home blog wp-theme-…"`, `lang="en-US"` → opgelost in 0.1.1 |

Ook in 0.1.1: bij het opnieuw bijwerken van de rollen kreeg de beheerder via de WordPress-administrator ook "ticket indienen". De rollentest ving dit; de live site had het probleem nog niet.

### Live-controle — 14 december 2026 (versie 0.1.1)

| Controle | Uitkomst |
|---|---|
| HTML van `/inloggen` | ✅ `lang="nl"`, `body class="mrw scherm-inloggen"`, geen `global-styles` |
| Rollen en versie | ✅ `mrw_portaal_code_versie` = 0.1.1, rollen bijgewerkt |
| `/assets/css/tokens.css` | ✅ 200 `text/css`: de regel in .htaccess werkt |
| Asset-URL's in de HTML | ❌ nog via `wp-content/themes/…`: de controle las .htaccess en zei ten onrechte "nee" → **0.2.0** controleert met een echt verzoek naar `/assets/` en probeert het dagelijks opnieuw |
| `/readme.html` | ❌ nog 200: SiteGround-nginx serveert statische bestanden vóór .htaccess → **0.2.0** verwijdert `readme.html`, `license.txt` en `wp-config-sample.php`, ook na elke core-update |

### Sprint 1B — K3, K4, K6, E1 (versie 0.2.0)

| Scherm | Stand | Waar |
|---|---|---|
| K3 Overzicht | ✅ Begroeting, vier starttegels (openen K4 met het type al gekozen), "Wacht op jou" alleen als er iets wacht, lopende tickets met klantlabel en "laatst bijgewerkt", projectfasen als er een zichtbaar project is, contract + websites + spoednummer | `templates/portaal.php`, `Services/Overzicht.php`, `GET /portaal/overzicht` |
| K4 Nieuw ticket | ✅ Typekeuze, velden per type uit PLAN.md §7, slepen/plakken (Ctrl+V)/kiezen met voortgang per bestand, controle vóór upload (soort, 25 MB), browser en schermgrootte automatisch mee, concept blijft bewaard bij herladen, bevestiging zonder termijn | `templates/portaal-nieuw.php`, `Services/Tickets.php`, `POST /tickets` |
| K6 Mobiel | ✅ Zelfde template: terugpijl + titel in de kop, 2×2 typeknoppen, één kolom, vaste verstuurknop onderin, knop "Maak een foto" op touchscreens | `portaal.css` |
| Bijlagen | ✅ Privé-opslag met willekeurige bestandsnaam; MIME op de inhoud (finfo), Office-bestanden moeten echt Office zijn; SVG, uitvoerbare bestanden en vermomde bestanden geweigerd; concepten die na 24 uur niet aan een ticket hangen worden opgeruimd | `Services/Bestanden.php`, `Api/BijlageController.php` |
| E1 + teammelding | ✅ Samenvatting voor de klant zonder termijn; het team krijgt elk nieuw ticket, "alles ligt stil" met onderwerp `STORING – …`. Eén vast adres kan via de optie `mrw_portaal_team_melding` | `templates/emails/ticket-ontvangen.php`, `team-nieuw-ticket.php` |
| Klant aanmaken | ✅ `wp mrw klant --naam=… --email=… --domein=… --contract=…` (tot het Klanten-scherm er is) | `Cli/Commands.php` |

**Getest:** 50 PHPUnit-tests (492 controles). Nieuw: ticket per type (verplichte velden, ongeldige keuzes, website van een andere klant, alleen eigen conceptbijlagen koppelen, mails), uploads (png ok; svg, svg-als-png, exe, php-als-jpg, nep-docx en 26 MB geweigerd; concept alleen voor de uploader) en het overzicht (alleen eigen open tickets, geen enkele verboden sleutel zoals `prioriteit`, `ai_*`, `reactietijd_uren`, interne berichten of uren). Playwright: K3 → tegel → K4 storing invullen met screenshot → bevestiging T-1053 met 2 klikken na het invullen (last kiezen, versturen); svg en 26 MB geweigerd vóór upload; mobiel een vraag indienen zonder titel.

**Bewuste afwijkingen**
- Uploaden gaat via `POST /bijlagen` (concept, nog zonder kaart) in plaats van `/kaarten/concept/bijlagen`; bij het indienen worden alleen eigen concepten gekoppeld.
- Eén website: geen keuzelijst (PLAN.md), dus "Op welke pagina?" staat dan over de hele breedte.
- Op mobiel vraagt het formulier geen titel (zoals K6); de server maakt er een van de eerste zin. Op de computer blijft de titel verplicht.
- In de kop van K4 staat geen "Nieuw ticket"-knop: één gevulde knop per scherm.
- Het contractblok op K3 zegt "Je site valt onder je onderhoudscontract" in plaats van "up-to-date en veilig · laatste update": die gegevens hebben we nog niet, en we beloven niets wat we niet meten.
- Statuslabels komen uit `kolommen.klant_label` ("In behandeling" waar Figma "Bezig" toont).

### Live-controle — 14 december 2026 (versie 0.2.0)

| Controle | Uitkomst |
|---|---|
| `/assets/css/portaal.css` en asset-URL's in de HTML | ✅ 200 `text/css`, `/inloggen` laadt via `/assets/…` (optie `mrw_assets_alias` = 1) |
| `/readme.html`, `/license.txt`, `/wp-config-sample.php` | ✅ 404 / 403: bestanden verwijderd |
| `/` | ✅ 302 naar inloggen |
| `/api/mrw/v1/portaal/overzicht`, `/api/mrw/v1/bijlagen/1` zonder inlog | ✅ 401 JSON |
| Versies | ✅ plugin en thema 0.2.0, `mrw_portaal_code_versie` = 0.2.0 |
| Nog open | Upload-limiet PHP (moet ≥ 25 MB), SMTP, eerste klantaccount |

### Sprint 1E (deel) — K5, K9 (versie 0.3.0)

| Scherm | Stand | Waar |
|---|---|---|
| K5 Ticket bekijken | ✅ Nummer · type + status, titel, stappenbalk Ontvangen → Ingepland → In behandeling → Opgelost met tijden uit de statusgeschiedenis, band met wie eraan werkt ("Daan werkt er nu aan.") of "We wachten op jou", gesprek met dagscheiding (eigen berichten rechts in petrol, team links met label "Mr. Webdesign"), afbeeldingen in het gesprek, details en bestanden rechts | `templates/portaal-ticket.php`, `Services/TicketWeergave.php`, `GET /tickets/{nummer}` |
| Reageren | ✅ Tekst en/of bijlagen (slepen, plakken, kiezen; zelfde uploadcode als K4), Ctrl/⌘+Enter, concept blijft bewaard, na versturen naar het nieuwe bericht. Links worden klikbaar met `nofollow noopener` | `Services/Gesprek.php`, `POST /tickets/{nummer}/berichten` |
| Statuswissel door de klant | ✅ Reactie bij "Wacht op jou" of "Opgelost" → terug naar "Ingepland" (gesloten_op en wacht_op_klant_sinds leeg); "Opgelost? Sluit het ticket" → "Opgelost". Elke wissel in `activiteit` | `Gesprek::verplaats()` |
| Teammelding | ✅ Mail naar de toegewezen medewerker(s), anders het hele team: reactie, heropend of gesloten door de klant | `templates/emails/team-reactie.php` |
| K9 Mobiel | ✅ Terugpijl + "Mijn tickets" in de kop, vier voortgangsbalkjes met "Stap 3 van 4 · …", inklapbaar "Details en n bestanden", vaste invoer onderin met "Opgelost? Sluit het ticket" eronder | `portaal.css` |
| Rechten | ✅ Andermans ticket of onbekend nummer → 404 (pagina en API). Bijlagen aan interne berichten zijn voor de klant onzichtbaar, ook via `/bijlagen/{id}` | `Rechten::mag_bijlage_zien`, `BijlageRepository::voor_kaart` |

**Getest:** 58 PHPUnit-tests (547 controles). Nieuw (`GesprekTest`): alleen eigen ticket (andere klant 404, uitgelogd 401), interne berichten en hun bijlagen verborgen, geen verboden sleutels, reactie op "wacht" en "opgelost" → "Ingepland" met teammail, lege reactie 400, alleen eigen conceptbijlagen, sluiten → "Opgelost" en tweede keer 409, geen tijdsbelofte in de band. Playwright op T-1042 (1440 en 390 breed): geen horizontale scroll, geen JS-fouten; lege reactie geweigerd, reactie met screenshot geplaatst en zichtbaar onder Bestanden, ticket gesloten → status "Opgelost", teammails naar Daan.

**Bewuste afwijkingen**
- De band zegt niet "Je hoort vandaag nog van ons": geen termijnen naar klanten (§4).
- De routes gebruiken het ticketnummer (`/tickets/T-1042/…`) in plaats van `/kaarten/{id}`: de klant ziet nooit interne id's.
- Reageren op een opgelost ticket zet het weer open; er is geen aparte knop "Heropenen".
- "← Mijn tickets" gaat naar K7 (af in 0.4.0).
- Op mobiel staat de knop "Nieuw ticket" nog in de kop (Figma toont alleen de avatar).

### Live-controle — 14 december 2026 (versie 0.3.0)

✅ Plugin en thema 0.3.0, `mrw_portaal_code_versie` = 0.3.0, K5-CSS en `mrwTicket` worden geserveerd, `/portaal/tickets/T-1042` stuurt zonder inlog door naar inloggen, `/api/mrw/v1/tickets/T-1042` geeft 401.

### Sprint 1E (deel) — K7 Mijn tickets (versie 0.4.0)

| Onderdeel | Stand | Waar |
|---|---|---|
| Filters | ✅ Lopend (alle open tickets, wat op de klant wacht bovenaan), Wacht op jou, Afgerond; aantallen per filter (met de zoekopdracht erin verwerkt) | `templates/portaal-tickets.php`, `Services/MijnTickets.php`, `GET /portaal/tickets?status=&q=&pagina=` |
| Zoeken | ✅ Server-side op titel en nummer (`LIKE` met `esc_like`, dus `%` is letterlijk), werkt zonder JavaScript, wisknop | idem |
| Rij | ✅ Type-icoon, titel, "Nieuwe reactie", nummer · type · ingediend, wat er nu gebeurt ("We zijn ermee bezig · Daan", "Wij wachten op jouw antwoord" in roest, "Gepland voor do 17 dec" als er een deadline is, "Afgerond op …"), laatste update, status | idem |
| Nieuwe reactie | ✅ Een klantzichtbaar bericht van iemand anders dat nieuwer is dan het moment waarop de klant het ticket laatst opende (user-meta `mrw_gelezen`, max. 300 tickets). Openen van K5 zet het op gelezen | `MijnTickets::markeer_gelezen()` vanuit `TicketWeergave::voor()` |
| Lege toestanden | ✅ Geen tickets → "Nog geen tickets. Iets aan de hand met je website? Meld het hier." + Nieuw ticket; niets gevonden → wis-knop; niets wacht → geruststellende tekst | |
| Pagina's | ✅ 25 per pagina, Vorige/Volgende | |
| "Zo werkt het" | ✅ Vier stappen + spoednummer | |
| Mobiel / tablet | ✅ Zoekveld bovenaan, filters horizontaal scrollbaar, rij in twee regels | `portaal.css` |

**Getest:** 63 PHPUnit-tests (595 controles). Nieuw (`MijnTicketsTest`): filters en aantallen alleen voor eigen tickets, onbekend filter 400, uitgelogd 401, zoeken op titel en nummer, `%` en SQL-injectie onschadelijk, "Nieuwe reactie" (niet bij interne of eigen berichten, weg na openen), geen interne velden in de API, paginering. Playwright op 1440, 900 en 390 breed: geen horizontale scroll, geen JS-fouten, zoeken op "1042", filter wisselen met behoud van zoekterm.

**Bewuste afwijkingen**
- "Gepland voor …" verschijnt alleen als het team een deadline heeft gezet; dat is een planningsdatum, geen reactietermijn.
- Bij Afgerond staat geen "Laatste update" (dubbel met "Afgerond op …").
- Voor K7 is er geen mobiel ontwerp in Figma; de mobiele versie volgt K3/K6.

### Sprint 1C — T2 Supportbord, T3 Kaart geopend, E2 en statusmails (versie 0.5.0)

| Onderdeel | Stand | Waar |
|---|---|---|
| Teamschil | ✅ Donkere zijbalk met Vandaag / Borden / Inzicht, tellers (Support = open kaarten, Mijn werk = aan jou toegewezen), naam + rol + uitloggen. Schermen die nog niet bestaan tonen "Dit scherm komt eraan" in dezelfde schil. Op smalle schermen een scrollbare balk bovenaan | `partials/teamzij.php`, `templates/team*.php` |
| T2 Supportbord | ✅ Kop met samenvatting ("10 open · 2 wachten op klant · 8 opgelost deze week"), filters Alles / Mijn kaarten / P1 + P2 / Deadline deze week met aantallen, kolommen met kaart (nummer, prioriteit, titel, klant, deadline, bestanden, berichten, wie), Opgelost ingeklapt met het aantal van deze week | `partials/teambord.php`, `Services/Bord.php`, `GET /kaarten` |
| Slepen | ✅ SortableJS 1.15.6 (MIT, alleen op teamschermen). Volgorde met breuken tussen de buren, hernummeren als het krap wordt. Bij een fout laadt het bord opnieuw | `mrwBord` in `app.js`, `POST /kaarten/{nr}/verplaats` |
| T3 Kaart geopend | ✅ Paneel over het gedimde bord; status en prioriteit als keuzepil, titel direct te bewerken, klant, website, deadline (datumveld), contract ("Onderhoud Plus · 3 u/mnd"), wie eraan werkt (toevoegen/weghalen). Tabs Gesprek / Bestanden / Logboek. Melding met de ingevulde formuliervelden bovenaan het gesprek. Escape sluit | `templates/team-kaart.php`, `Services/TeamKaart.php`, `GET`/`PATCH /kaarten/{nr}` |
| Notitie of reactie | ✅ Schakelaar Intern (amber, standaard) / Naar klant. Interne notities en hun bijlagen zijn nooit zichtbaar voor de klant (ook niet via de bijlage-URL). Naar klant vraagt een bevestiging | `mrwKaart`, `Gesprek::team_bericht()`, `POST /kaarten/{nr}/berichten` |
| E2 | ✅ "{Voornaam} heeft gereageerd op je ticket T-1042" naar elk contact met mail aan, met het bericht, namen van bijlagen, "Wij wachten op jouw antwoord" als de status zo staat en de knop Bekijk en reageer | `Services/KlantMail.php`, `templates/emails/reactie-team.php` |
| Statusmails | ✅ Naar Wacht op klant: "We hebben je antwoord nodig", behalve binnen 10 minuten na een E2 (dan staat de vraag al in die mail). Naar Opgelost (door het team): "Je ticket is opgelost". Geen beloftes over tijden | `KlantMail::status()`, `templates/emails/status-klant.php` |
| Logboek | ✅ Status, prioriteit, deadline, titel, wie, notities en berichten, in gewone taal | `TeamKaart::logboek()` |

**Opgelost:** teammeldingen bij een nieuw ticket gingen naar niemand als het team alleen uit een WordPress-beheerder bestond (de rol `administrator` werd niet als team gezien). `Tickets::teamleden()` kijkt nu naar de rechten. Ook de WordPress-adminbalk staat niet meer over de portaalschermen.

**Getest:** 71 PHPUnit-tests (643 controles). Nieuw (`TeamBordTest`): klant krijgt 403 en uitgelogd 401 op `/kaarten`; slepen tussen buren en naar een andere kolom; interne notitie blijft intern en mailt niemand; bericht naar klant mailt E2 met bijlage en is zichtbaar in K5; interne bijlage geeft de klant 404; statusmails en het overslaan na een E2; wijzigen met logboek en validatie (geen klant als toegewezene); filters. Playwright als teamlid op 1440 en 390 breed: slepen, kaart openen, notitie, reactie naar klant, prioriteit en status, Escape; geen horizontale scroll, geen JS-fouten.

**Later (bewust nog niet)**
- Timer op kaart en in de kop (1D), AI-advies uit de briefing (fase 2), tabs Tijd en Checklist.
- Lijstweergave (T13), "Kaart toevoegen" en de knop Nieuw (T11), Meer filters, zoeken in de zijbalk, meldingenbel.
- Het bord ververst niet vanzelf; herladen toont wijzigingen van collega's.

### Live-controle — 14 december 2026 (versie 0.5.0)

Versie 0.5.0 actief (plugin en thema), SortableJS wordt geserveerd. Testticket T-1001 heeft de hele route doorlopen: aangemaakt, bericht klant, interne notitie, bericht naar klant, toegewezen, statussen Nieuw → Ingepland → Bezig → Wacht op klant → Opgelost, prioriteit P3, `gesloten_op` gezet.

### Sprint 1D — Timer, T10 Timer stoppen, T7 Uren (versie 0.6.0)

| Onderdeel | Stand | Waar |
|---|---|---|
| Timer | ✅ Eén lopende timer per persoon (uniek in de database, niet alleen in de code). De starttijd staat op de server, dus herladen, een ander tabblad of een andere computer laat de klok gewoon doorlopen. Kop van elk teamscherm: kaart + klok + stopknop, of "Geen timer actief" | `Services/Timer.php`, `GET /timer`, `POST /timer/start`, `partials/teamtimer.php` |
| Op het bord | ✅ Onder elke kaart: wie, totaal geschreven tijd of de lopende klok, afspeel-/stopknop. Een timer starten terwijl er al een loopt opent eerst T10 voor de lopende kaart; na opslaan start de nieuwe | `partials/teambord.php`, `Alpine.store('timer')` |
| T10 Timer stoppen | ✅ Tijd aanpasbaar (h:mm, met van – tot), "Wat heb je gedaan?" verplicht (Enter = opslaan, Esc = annuleren), Factureerbaar met voorstel en uitleg, kaart verplaatsen naar een andere kolom | `partials/timerstop.php`, `POST /timer/stop` |
| Factureerbaar-voorstel | ✅ Interne kaart → niet; klant zonder contracturen → wel; binnen het contracttegoed van deze maand → niet ("binnen contracttegoed (0:28 / 2:00 gebruikt)"); daarbuiten → wel. Altijd zelf om te zetten | `Timer::voorstel()` |
| T3 | ✅ Timerblok (loopt sinds / totaal op kaart / Start of Stop), "Tijd handmatig toevoegen", tab Tijd met alle regels | `templates/team-kaart.php` |
| T7 Uren | ✅ Weeknavigatie, vier tellers (deze week van doel, factureerbaar %, contracturen, vandaag), dagtabs met totaal, regels met tijden, kaart, omschrijving en schakelaar Factureerbaar. Toevoegen en aanpassen in de regel zelf (kaart, datum, van, tot óf duur, omschrijving). Gefactureerde regels zitten op slot (behalve voor beheer) | `partials/teamuren.php`, `partials/urenvorm.php`, `Services/Uren.php`, `/tijdregels` |
| CSV-export | ✅ Per week, Excel-vriendelijk (BOM, puntkomma, decimale komma), lopende timers niet mee, cellen die met = + - @ beginnen worden onschadelijk gemaakt | `Uren::csv()` |
| Lange timer | ✅ Loopt een timer langer dan 4 uur, dan één mail "Loopt je timer nog terecht?" | `Timer::controleer_lange()`, `templates/emails/timer-lang.php` |
| Logboek | ✅ "schreef 0:45 tijd", "paste een tijdregel aan", "verwijderde een tijdregel" | `TeamKaart::ACTIES` |

**Afwijkingen van het plan**
- De controle op lange timers draait elk uur (met de bestaande opruimtaak), niet elke 5 minuten.
- De teller Vandaag toont "van 8:00" (weekdoel ÷ 5) in plaats van "ingepland": er is nog geen planning.
- Tijd hoort altijd bij een kaart. Intern overleg schrijf je op een interne kaart; tijd zonder kaart komt niet in de export.
- Uren op mobiel (T12) volgt met Mijn werk; T7 werkt wel op 390 breed.

**Getest:** 78 PHPUnit-tests (700 controles). Nieuw (`TijdTest`): klant 403 en uitgelogd 401; starten, stoppen en verplaatsen naar Opgelost; tweede timer geeft 409, ook rechtstreeks in de database; factureerbaar volgens contract; handmatig schrijven, corrigeren, weekoverzicht; een collega krijgt 404; gefactureerd zit op slot, beheer mag verwijderen; CSV zonder formule-injectie en zonder lopende timer; lange-timermail één keer. Playwright als teamlid op 1440 en 390 breed: timer starten vanaf het bord, klok in de kop, tweede kaart → T10 voor de lopende kaart → opslaan start de tweede, lege omschrijving geeft een melding, stoppen vanuit T3 met verplaatsen naar Bezig, logboek, T7 toevoegen/valideren/aanpassen/schakelaar, CSV-download; geen horizontale scroll, geen onverwachte JS-fouten.

**Later (bewust nog niet)**
- Snelmenu Nieuw (T11), beheer (1F).
- Facturen markeren (`gefactureerd_op`) gebeurt nog niet vanuit het portaal.

### Live-controle — 14 december 2026 (versie 0.6.0)

Versie 0.6.0 actief (plugin en thema). De unieke index "één timer per persoon" staat in de database en de uurlijkse taak (lange timers) is ingepland. Nog geen tijdregels live.

### T13 Lijstweergave, T6 Mijn werk, T12 Mijn werk mobiel (versie 0.7.0)

| Onderdeel | Stand | Waar |
|---|---|---|
| T13 Lijst | ✅ Schakelaar Bord / Lijst op het supportbord, per gebruiker onthouden. Tabel met prioriteit, nummer, titel en klant, status, wie, deadline (vandaag/verlopen in roest), geschreven tijd of lopende klok, laatste activiteit ("Daan · 9 min", "Klant · gisteren") en timerknop. Sorteren door op een kolomkop te klikken (nog eens = omgekeerd, lege waarden onderaan). Klik op een rij opent de kaart; de lijst blijft erachter staan. Dezelfde filters als het bord | `partials/teamlijst.php`, `mrwLijst`, `Bord::voor()['lijst']` |
| T6 Mijn werk | ✅ Alle open kaarten die aan jou hangen, van alle borden. Bovenaan "Nu bezig" (de kaart van je lopende timer, ook als die niet aan jou hangt). Sorteren Op prioriteit (Vandaag = P1/P2 of deadline vandaag of eerder, Deze week = P3 of deadline deze week, Later), Op deadline (Te laat, Vandaag, Deze week, Later, Zonder deadline) of Per klant. Per kaart soort (Ticket/Project/Lead), status, deadline, tijd en timerknop | `partials/teammijnwerk.php`, `Services/MijnWerk.php` |
| T12 mobiel | ✅ Lopende timer groot bovenaan met "Stop & beschrijf" (opent T10), kaarten als blokken met grote timerknop en begrote tijd ("± 45 min") als die er is | idem, CSS ≤ 700 px |
| Onderbalk mobiel | ✅ Op telefoons vervangt een vaste onderbalk (Briefing, Borden, Mijn werk, Uren) het menu; logo en uitloggen blijven bovenaan | `partials/teamonder.php` |

**Afwijkingen van het plan**
- Geen eigen REST-route voor Mijn werk: het scherm wordt op de server opgebouwd. Volgt als de app of het snelmenu het nodig heeft.
- De ronde knop "+" in de onderbalk (T12) en de knop Nieuw in de kop wachten op T11.
- Op mobiel zijn de groepskoppen gebleven (Vandaag, Deze week) in plaats van één lijst "Daarna"; "Nu bezig" staat daar als groot timerblok.
- Projecten en leads hebben nog geen eigen kaartscherm; in Mijn werk zijn ze (zodra ze bestaan) zichtbaar maar nog niet aan te klikken.

**Getest:** 81 PHPUnit-tests (730 controles). Nieuw (`MijnWerkTest`): lijstvolgorde op prioriteit en deadline, status en laatste activiteit (team-voornaam of "Klant"), opgelost niet in de lijst, filter P1 + P2; korte tijdsaanduiding; Mijn werk alleen eigen open kaarten, drie sorteringen, lopende timer als "Nu bezig", klant krijgt niets. Playwright op 1440 en iPhone 13: sorteren op nummer heen en terug en op deadline, voorkeur Lijst onthouden, filter, rij openen met paneel, timer starten vanuit de lijst, terug naar bord; Mijn werk met groepen en sorteringen; mobiel timerblok, onderbalk, T10 vanaf mobiel; geen horizontale scroll, geen JS-fouten. Oude flows (T2/T3, T10/T7, inloggen) opnieuw gedraaid.

### Live-controle — 14 december 2026 (versie 0.7.0)

Versie 0.7.0 actief (plugin en thema); `/team/mijn-werk` stuurt uitgelogde bezoekers naar het inlogscherm.

### T11 Snelmenu Nieuw en Kaart toevoegen (versie 0.8.0)

| Onderdeel | Stand | Waar |
|---|---|---|
| Snelmenu | ✅ Knop Nieuw rechtsboven op elk teamscherm, toets N overal (niet in invoervelden of als er een venster openstaat), daarna één letter: T Ticket, U Tijd. Project (P), Lead (L) en Klant (K) staan erin maar zijn uitgeschakeld met "Komt met …". Escape of klikken ernaast sluit. Melding "Sneltoets N …" linksonder zolang het menu open is | `partials/snelmenu.php`, `Alpine.store('nieuw')` |
| Nieuw ticket | ✅ Klant (of Intern · Mr. Webdesign), website van die klant (één website = vooraf gekozen), titel (verplicht), omschrijving, prioriteit, deadline, kolom, "Wijs aan mij toe" (standaard aan). Na opslaan opent de kaart. Bij een klantticket staat erbij dat de klant de omschrijving ziet; er gaat geen mail naar de klant | `mrwNieuwTicket`, `POST /kaarten`, `Services/TeamTicket.php` |
| Kaart toevoegen | ✅ Onder elke open kolom van het bord; opent hetzelfde formulier met die kolom gekozen | `partials/teambord.php` |
| Tijd | ✅ Opent Uren met het formulier voor een nieuwe regel (`/team/uren?toevoegen=1`) | `partials/teamuren.php` |
| Mobiel | ✅ Ronde roestkleurige plusknop midden in de onderbalk; het menu schuift boven de balk | `partials/teamonder.php` |
| Logboek | ✅ "maakte het ticket aan" of "maakte het ticket aan namens de klant" | `TeamKaart::logboek()` |

**Afwijkingen van het plan**
- Geen mail naar de klant bij een ticket dat het team aanmaakt: meestal volgt het op een telefoontje. Wil je de klant toch iets laten weten, stuur dan een bericht "Naar klant" in de kaart (E2).
- Geen bijlagen in het snelformulier; die voeg je daarna in de kaart toe.

**Getest:** 84 PHPUnit-tests (748 controles). Nieuw (`TeamTicketTest`): uitgelogd 401, klant 403; ticket namens een klant in een gekozen kolom met prioriteit, deadline, website, toegewezen en logregel, geen mails, de klant ziet het in het eigen portaal; intern ticket zonder klant staat op het bord; validatie (titel, website van een andere klant, prioriteit, ongeldige datum, eindkolom, onbekende klant). Playwright op 1440 en iPhone 13: knop Nieuw, uitgeschakelde keuze, klikken ernaast, N + T, lege titel, klant met website, ticket aanmaken en openen met juiste status, prioriteit en logboek, Kaart toevoegen in Bezig, N in een invoerveld opent niets, Escape, N + U opent het urenformulier, plusknop op mobiel; geen horizontale scroll, geen JS-fouten. Eerdere flows opnieuw gedraaid.

### Live-controle — 14 december 2026 (versie 0.8.0)

Versie 0.8.0 actief (plugin en thema). **Gevonden bij deze ronde:** in 0.8.0 had het teamformulier "Nieuw ticket" dezelfde Alpine-naam (`mrwNieuwTicket`) als het klantformulier K4, waardoor klanten geen ticket konden indienen (de velden verschenen niet). Opgelost in 0.9.0: het teamformulier heet nu `mrwTeamTicket`; K4 opnieuw getest.

### T16 Klanten, T9 Klantdossier (basis) en Nieuwe klant (versie 0.9.0)

Eerste deel van sprint 1F. Alleen voor beheer (`mrw_beheer`); medewerkers zien Klanten en Rapportage niet meer in de zijbalk.

| Onderdeel | Stand | Waar |
|---|---|---|
| T16 Klanten | ✅ Zoeken op naam, domein, contactpersoon of e-mail (direct, zonder herladen); filters Actief, Met contract, Inactief met aantallen; per klant initialen, naam en hoofdcontact, website, contract, open kaarten met aantal P1 (roest), uren deze maand tegen het tegoed (roest als het op is) en laatste contact (vandaag, gisteren, weekdag of datum). Klik op een rij opent het dossier | `partials/teamklanten.php`, `Klanten::lijst()`, `GET /klanten` |
| T9 Klantdossier | ✅ Tab Overzicht: contactpersonen (met "laatst ingelogd" of "nog niet ingelogd"), websites (domein, omgeving, hosting, WordPress, link naar de wachtwoordmanager), contract (uren per maand, reactietijd, deze maand gebruikt met balk), open kaarten (gesorteerd zoals het bord), interne notities (bewerken), uren per maand dit jaar | `partials/teamklant.php`, `Klanten::dossier()`, `GET/PATCH /klanten/{id}` |
| Nodig contact uit | ✅ Naam en e-mail (optioneel hoofdcontact). Maakt een klantaccount bij deze klant en stuurt een uitnodiging; een bestaand contact van dezelfde klant krijgt de uitnodiging opnieuw. Teamadressen en contacten van een andere klant worden geweigerd | `POST /klanten/{id}/contacten`, `templates/emails/uitnodiging.php` |
| Nieuw ticket vanuit dossier | ✅ Opent het formulier uit 0.8.0 met deze klant en de eerste website gekozen | `$store.nieuw.ticket()` |
| Nieuwe klant | ✅ Via "Klant toevoegen" in T16 of het snelmenu (N + K): bedrijfsnaam, contactpersoon, e-mail, website, onderhoudscontract met uren per maand, "Stuur meteen een uitnodiging" (standaard aan). Maakt klant, website, contract en hoofdcontact in één keer en opent het dossier | `mrwNieuweKlant`, `POST /klanten`, `Klanten::maak()` |
| Laatst ingelogd | ✅ Wordt bij elke login bewaard (`mrw_laatst_ingelogd`) | `Auth/Inloggen.php` |

**Afwijkingen van het plan**
- Alleen de tab Overzicht werkt; Kaarten, Uren, Bestanden en Logboek staan er grijs bij en komen later.
- Geen chip Leads: die komt met het leadbord (fase 4).
- De uitnodiging bevat geen inlogtoken. De knop opent het inlogscherm met het e-mailadres al ingevuld; de contactpersoon vraagt daar zelf een inloglink aan. Zo kan een doorgestuurde of oude uitnodiging niemand binnenlaten.
- "Uren deze mnd" met contract is wat van het tegoed op is (niet apart gefactureerde tijd, zoals de timer het rekent). Zonder contract staan alle uren van deze maand er.
- Contracten, websites en klantgegevens bewerken komt met K8 en T15 Instellingen. Tot dan in wp-admin of via een volgende ronde.

**Getest:** 90 PHPUnit-tests (808 controles). Nieuw (`KlantenTest`): uitgelogd 401, klant 403, medewerker 403 op alle vijf endpoints; lijst met aantallen, contract, open kaarten en P1, tegoed met en zonder apart gefactureerde tijd; dossier met contract, wachtwoordlink, laatst ingelogd, jaaroverzicht; notities opslaan en te lang; nieuwe klant met validatie, domein opgeschoond, contracturen, hoofdcontact en uitnodigingsmail zonder token; teamadres en contact van een andere klant geweigerd; contact uitnodigen en opnieuw uitnodigen; login bewaart laatst ingelogd. Playwright op 1440 en iPhone 13: lijst, zoeken, geen resultaat, filter Inactief, Klant toevoegen met lege velden en daarna volledig, dossier, notities na herladen, teamadres geweigerd bij uitnodigen, tweede contact, Nieuw ticket met klant en website gekozen, N + K, onbekende klant; geen horizontale scroll, geen JS-fouten. K4 (klant dient ticket in), T2, T10, T11, T13 en de klantflow opnieuw gedraaid.

### Live-controle — 14 december 2026 (versie 0.9.0)

Versie 0.9.0 actief (plugin en thema); `/team/klanten` stuurt uitgelogde bezoekers naar het inlogscherm.

### K8 Gegevens en T8 Rapportage (basis) (versie 0.10.0)

| Onderdeel | Stand | Waar |
|---|---|---|
| K8 Bedrijf | ✅ Naam, website, factuur-e-mail, KvK, btw en je eigen naam. "Wijzigen": iedereen past de eigen naam aan; alleen het hoofdcontact de factuur-e-mail, KvK (8 cijfers) en btw. Bedrijfsnaam en websites past het team aan | `templates/portaal-gegevens.php`, `Services/Gegevens.php`, `GET/PATCH /portaal/gegevens` |
| K8 Contract | ✅ Naam van het contract. Uren per maand, verbruik en "Nog … deze maand · vernieuwt op 1 …" alleen als de klant uren mag zien (`uren_zichtbaar`, standaard uit). Nooit de reactietermijn | `Gegevens::contract()` |
| K8 Wie mag inloggen | ✅ Iedereen van het bedrijf met Jij, Hoofdcontact/Collega en "Uitnodiging verstuurd" zolang iemand nog niet inlogde. Het hoofdcontact nodigt collega's uit met alleen een e-mailadres (max. 10 per dag), stuurt een uitnodiging opnieuw of haalt een collega weg ("Geen toegang meer": koppeling en klantrol weg, sessies beëindigd; tickets en berichten blijven) | `POST /portaal/collegas`, `DELETE /portaal/collegas/{id}` |
| K8 E-mailmeldingen | ✅ Ticket ontvangen, Reactie van ons, Status gewijzigd: per persoon aan/uit; de mails houden er rekening mee. De inloglink gaat altijd. Maandoverzicht staat er grijs bij (komt later) | `PATCH /portaal/meldingen`, `Gegevens::wil()`, `KlantMail`, `Tickets` |
| K8 Inloggen | ✅ Uitleg over de inloglink en "Uitloggen op alle apparaten" (alle sessies, ook deze) | `POST /portaal/uitloggen-overal` |
| T8 Filters | ✅ Periode (laatste 12 maanden), medewerker, klant; wisselen laadt direct | `partials/teamrapportage.php` |
| T8 Totalen | ✅ Totaal (met aantal medewerkers), factureerbaar (met %), contracturen (verbruik / tegoed, aantal contracten), buiten contract (roest als er iets te factureren is) | `Services/Rapportage.php`, `GET /rapportage/uren` |
| T8 Uren per klant | ✅ Gestapelde balk factureerbaar / niet factureerbaar, meeste uren eerst, Intern onderaan | |
| T8 Contracten | ✅ Per klant verbruik tegen tegoed in die maand, met +overschrijding; klik opent het klantdossier | |
| T8 CSV | ✅ Per klant: maand, factureerbaar, niet factureerbaar, totaal, contract, tegoed, buiten contract. Uren als decimaal (1,50) afgerond op een kwartier; puntkomma's en BOM zodat Excel het meteen goed opent; formules worden onschadelijk gemaakt | `/team/rapportage?export=csv` |

**Afwijkingen van het plan**
- T8: Projectbudgetten ontbreken nog; die komen met het projectenbord (fase 2). De contracten tellen altijd alle medewerkers, ook als je op één medewerker filtert.
- T8: de CSV rondt de totalen per klant af op het dichtstbijzijnde kwartier (52 min → 0,75). Liever per regel naar boven? Dat is één regel code.
- K8: in plaats van "Eigenaar" staat er "Hoofdcontact", zoals in het klantdossier. Geen factuuradres: dat veld bestaat nog niet in het datamodel; wel factuur-e-mail en btw.
- K8: een uitgenodigde collega zonder naam staat met het e-mailadres in de lijst tot die de eigen naam invult.

**Getest:** 98 PHPUnit-tests (880 controles). Nieuw: `GegevensTest` (toegang, geen interne velden of reactietermijn, uren alleen met uren_zichtbaar, naam door collega, bedrijfsgegevens alleen hoofdcontact, validatie KvK/btw/e-mail, meldingen uit en E2 alleen naar wie ze aan heeft, collega uitnodigen, contact van andere klant geweigerd, weghalen met rol en koppeling weg, niet jezelf, maximum per dag) en `RapportageTest` (alleen beheer, uren per klant met Intern onderaan, totalen, medewerkers, filters, contract met overschrijding, CSV-regels met kwartierafronding, formule-injectie). Playwright op 1440 en iPhone 13: K8 wijzigen met fout en opslaan, melding uit na herladen, collega uitnodigen en weghalen, overal uitloggen (ook op het tweede apparaat); T8 totalen, filter klant, CSV-download; geen horizontale scroll, alleen verwachte 4xx. K4, T2, T10, T11, T13, T16 en de klantflow opnieuw gedraaid.

### Live-controle — 14 december 2026 (versie 0.10.0)

Versie 0.10.0 actief (plugin en thema); `/portaal/gegevens` stuurt uitgelogde bezoekers naar het inlogscherm.

### T15 Instellingen, fase 1 (versie 0.11.0)

Alleen voor beheerders (`mrw_beheer`): `/team/instellingen/{tab}`, ook via je naam linksonder in de zijbalk. Database-versie 2: kolom `mail_klant` op `kolommen`; bij de update staat die aan voor "Wacht op klant" en "Opgelost", dus de mails blijven zoals ze waren.

| Onderdeel | Stand | Waar |
|---|---|---|
| Borden & kolommen | ✅ Per bord (Support, Projecten, Leads): kolom hernoemen, "Klant ziet" (klantlabel, met suggesties), "Mail klant" aan/uit (alleen Support, en alleen met een klantlabel), slepen of Omhoog/Omlaag via het ··· menu. Eindkolommen (Opgelost, Afgerond…) blijven altijd achteraan. Eigen kolommen toevoegen (komen vóór de eindkolom, max. 12 per bord) en weer verwijderen als ze leeg zijn; standaardkolommen kun je hernoemen maar niet verwijderen | `partials/teaminstellingen.php`, `Services/Instellingen.php`, `/instellingen/borden/…`, `/instellingen/kolommen/{id}` |
| Klantmail per kolom | ✅ `KlantMail::status()` kijkt naar `mail_klant` van de doelkolom. Wacht op klant en Opgelost houden hun eigen mail; een eigen kolom krijgt "Je ticket … staat op: {klantlabel}". De klant ziet een eigen kolom als stap "In behandeling" | `KlantMail`, `emails/status-klant.php`, `TicketWeergave` |
| Contracten & uren | ✅ Alle actieve klanten met contract, uren per maand en "Klant ziet uren" (de K8-schakelaar). Contract toevoegen of wijzigen (naam, uren h:mm, interne reactietijd, start, einde) en beëindigen per vandaag | `/instellingen/contracten/{klant}` |
| Gebruikers & rollen | ✅ Team met rol (Medewerker/Beheerder), laatst ingelogd. Uitnodigen met naam, e-mail en rol; toegang intrekken (rol weg, overal uitgelogd, uren blijven). Niet je eigen account en niet de WordPress-beheerder; er blijft altijd iemand met beheerrechten. Teamkaart rechts op elke tab | `/instellingen/team` |
| E-mails & meldingen | ✅ Naam en adres van de afzender, adres voor teammeldingen (leeg = iedereen), telefoonnummer in het portaal. Leeg = standaard | opties `mrw_portaal_afzender(_naam)`, `mrw_portaal_team_melding`, `mrw_portaal_telefoon` |
| Beveiliging | ✅ Per teamlid: tweestaps aan/uit en aantal sessies, met "Overal uitloggen" (bij jezelf: andere apparaten). "Tweestapsverificatie verplicht" kan alleen aan als de plugin Two Factor actief is en je het zelf gebruikt, zodat niemand zichzelf buitensluit | `/instellingen/beveiliging` |

**Afwijkingen van het plan**
- Checklist-sjablonen, Scanformulier en Ochtendbriefing staan als "later" in het menu: die horen bij fase 2.
- Een nieuw teamlid kiest het wachtwoord via de herstel-link van WordPress (`wp-login.php?action=rp`). Een eigen scherm daarvoor in de portaalstijl komt later.
- "Klant ziet" is een vrij tekstveld met suggesties in plaats van een vaste keuzelijst, zodat een eigen kolom ook een eigen klantlabel kan krijgen.
- Klantmail per kolom bestaat alleen voor het supportbord (tickets); projecten en leads mailen de klant nog niet.

**Getest:** 107 PHPUnit-tests (961 controles). Nieuw: `InstellingenTest` (alleen beheer, standaard klantmail, kolom toevoegen met unieke sleutel, hernoemen, klantmail vraagt een label, systeemkolom en kolom met kaarten niet weg, volgorde met eindkolom achteraan, statusmail volgt de kolom en stap "In behandeling", contract valideren/bewaren/bijwerken/beëindigen, uren zichtbaar, rollen met eigen account en WordPress-beheerder buiten schot, teamlid uitnodigen met wachtwoordlink, toegang intrekken, e-mailopties en afzendernaam, 2FA niet aan zonder plugin, sessies tellen en uitloggen). Playwright op 1440 en iPhone 13: kolom toevoegen, hernoemen, label en mail, omhoog en slepen (blijft na herladen), verwijderen; contract met fout en opslaan; uren zichtbaar; teamlid uitnodigen, rol wijzigen, intrekken; e-mailinstellingen; tweede apparaat uitloggen; alle tabs zonder horizontale scroll, alleen verwachte 4xx. K4, T2, T10, T11, T13, T16, K8/T8 en de klantflow opnieuw gedraaid.

### Live-controle — 14 december 2026 (versie 0.11.0)

Versie 0.11.0 actief; database-versie 2, `mail_klant` staat aan voor "Wacht op klant" en "Opgelost".

### Fase 2 — API voor de ochtendbriefing (versie 0.12.0)

| Onderdeel | Stand | Waar |
|---|---|---|
| `GET /briefing/context` | ✅ Eén aanroep: open tickets (velden, omschrijving en laatste 5 berichten ingekort, van klant of team, uren, contract met reactietijd en prioriteitsgewicht, dagen open/wachtend/stil, AI-voorstel), projecten (begroot, besteed %), leads, lopende timers (ook "liep vannacht door"), uren van gisteren per persoon, het beoordelingskader en de vorige run. 150 kaarten < 2 s | `Services/Briefing.php`, `Api/BriefingController.php` |
| `PUT /kaarten/{nummer}/beoordeling` | ✅ Schrijft alleen `ai_prioriteit`, `ai_toelichting`, `ai_beoordeeld_op`; logboekregel `ai_voorstel` | |
| `POST /briefings` | ✅ Eén per datum (opnieuw draaien overschrijft), samenvatting met alleen tellers, optioneel mailen (E4) naar alle beheerders | `emails/briefing.php` |
| `POST /kaarten/{nummer}/prioriteit-overnemen` | ✅ Team: prioriteit = voorstel, logboek `prioriteit_gezet` met bron briefing | |
| Briefing-account | ✅ Rol `mrw_briefing`; werkt met een applicatiewachtwoord; kan via het inlogscherm niet inloggen; elke schrijfactie buiten beoordeling/briefing geeft 403 (test) | `Auth/Inloggen.php` |

**Getest:** 115 PHPUnit-tests. Nieuw: `BriefingTest`. Lokaal ook via HTTP met een applicatiewachtwoord: context 200, `POST /kaarten` 403.

### Live-controle — 14 december 2026 (na 0.12.0)

Op de live site staat nog versie 0.11.0 (plugin en `mrw_portaal_code_versie`). 0.12.0 is dus nog niet geüpload. Dat hoeft ook niet apart: elke nieuwe zip bevat alle eerdere versies, en de databasemigraties lopen op volgorde.

### Fase 2 — T1 Ochtendbriefing, T3 AI-advies, T15 Ochtendbriefing (versie 0.13.0)

| Onderdeel | Stand | Waar |
|---|---|---|
| T1 Ochtendbriefing `/team/briefing` (Figma 12:1703) | ✅ | `partials/teambriefing.php`, `Briefing::scherm()` |
| T3 AI-advies | ✅ | `templates/team-kaart.php`, `TeamKaart::voor()['ai']` |
| T15 Koppelingen → Ochtendbriefing | ✅ | `Instellingen::briefing()` e.v., `/instellingen/briefing/*` |
| Instructies voor de geplande taak | ✅ | `portaal/briefing/PROMPT.md` |
| Database versie 3 | ✅ | `Install/Schema.php` |

**T1 Ochtendbriefing**
- **Kop:**
  - groet en het aantal uren dat is ingepland;
  - tellers voor P1, P2, nieuwe tickets sinds gisteren en timers die 's nachts doorliepen;
  - de knop "Start met #1".
- **Dagplan:**
  - per kaart de huidige prioriteit, een inschatting, waarom, en de aanpak in stappen;
  - "Prioriteit overnemen" als het AI-voorstel afwijkt;
  - knoppen Start timer en Open kaart;
  - de volgorde is te slepen en wordt per teamlid per dag bewaard (`PUT /briefing/volgorde`).
- **Rechts:**
  - balk met wat is ingepland van de 8 uur;
  - Projecten: budget ≥ 80%, deadline binnen 7 dagen, of feedback die langer dan 5 dagen stil ligt;
  - Leads: nieuw sinds gisteren, of langer dan 7 dagen stil;
  - Wacht op klant: ≥ 7 dagen, vanaf 14 dagen "sluiten?";
  - Uren gisteren, met doorgelopen timers en "corrigeer".
- **Zonder briefing van vandaag:**
  - een melding met de tijd van de laatste run;
  - is de laatste run meer dan 26 uur geleden: "controleer de geplande taak";
  - een afgeleid dagplan uit de P1/P2-voorstellen.
- De volledige briefing staat inklapbaar onderaan.

**T3 AI-advies**
- Blok in het zijpaneel met het voorstel, de toelichting en wanneer het is gemaakt.
- "Overnemen" verschijnt als het voorstel afwijkt van de prioriteit.

**T15 Koppelingen → Ochtendbriefing**
- Status van de laatste run.
- Account aanmaken: gebruiker `ochtendbriefing` met rol Briefing en een willekeurig wachtwoord. Inloggen met een wachtwoord kan dit account niet.
- Een sleutel (applicatiewachtwoord) maken:
  - de sleutel is één keer te zien, met een knop Kopiëren;
  - er zijn maximaal 5 sleutels;
  - een sleutel is in te trekken.
- Ontvangers van E4 kiezen. Staat er niemand aangevinkt, dan gaat de mail naar alle beheerders.

**`POST /briefings`**
- Neemt nu ook `dagplan` aan:
  - maximaal 25 kaarten;
  - een geldig kaartnummer per item;
  - `minuten` 0–600;
  - `waarom` maximaal 600 tekens, platte tekst;
  - `aanpak` maximaal 6 stappen.
- Dubbele kaarten vallen weg.
- Zonder `minuten_ingepland` in de samenvatting telt het portaal de minuten zelf op.

**Database versie 3:** nieuwe kolom `briefings.dagplan` (via dbDelta).

**Afwijkingen**
- In de briefingsessie is de timer niet per persoon ingepland: "X uur ingepland" geldt voor het hele team.
- Het dagplan toont ook projecten en leads uit het plan. Alleen tickets hebben een timerknop, want de timer werkt in deze fase alleen op tickets.
- "Corrigeer" gaat naar je eigen Uren. Een timer van een collega corrigeert die collega zelf.
- Applicatiewachtwoorden blijven voor andere accounts toegestaan, omdat de WPVibe-koppeling ze mogelijk gebruikt.

**Getest**
- 118 PHPUnit-tests. Nieuw:
  - dagplan en scherm;
  - afgeleid plan;
  - eigen volgorde;
  - de koppeling: account, sleutel aanmaken, authenticatie en intrekken, ontvangers.
- Playwright:
  - leeg scherm;
  - scherm met briefing;
  - overnemen;
  - slepen, dat na herladen bewaard blijft;
  - Start met #1;
  - mobiel 390 px zonder horizontaal scrollen;
  - T15: met een nieuwe sleutel geeft `GET /briefing/context` 200, na intrekken 401;
  - ontvangers blijven bewaard;
  - AI-advies in het zijpaneel.
- Regressies: k34, t2, t10, t11, t13, t16, k8, e2e en t15 zijn OK.

### Fase 3 — T4 Projectbord, budget, checklist en T11 Project (versie 0.14.0)

| Onderdeel | Stand | Waar |
|---|---|---|
| T4 Projectbord `/team/projecten` (Figma 11:1012) | ✅ | `partials/teambord.php`, `Bord::voor( …, 'projecten' )` |
| Budgetbalk en meldingen bij 80% en 100% | ✅ | `Project::budget()`, `Project::controleer_budget()`, `templates/emails/budget.php` |
| T3 voor projecten: tabbladen Tickets en Checklist | ✅ | `templates/team-kaart.php`, `mrwChecklist` |
| Ticket aan project koppelen | ✅ | `PATCH /kaarten/{nr}` met `project`, `Project::koppel()` |
| T11 Project | ✅ | `partials/snelmenu.php`, `POST /projecten`, `Project::maak()` |
| Checklist-sjablonen (opslag en standaarden) | ✅ | `Services/Sjablonen.php`; de beheerpagina komt in 0.15.0 |

**T4 Projectbord**
- Zeven kolommen: Intake tot en met Afgerond. Slepen werkt zoals op het supportbord.
- Filters:
  - Alles;
  - Mijn projecten;
  - Bijna over budget (vanaf 80%);
  - Deadline binnen 30 dagen.
- Een kaart toont:
  - deadline;
  - klant;
  - budgetbalk met "gebruikt / begroot u";
  - wie eraan werkt;
  - hoeveel checklistpunten af zijn;
  - de timerknop.
- De balk is groen, vanaf 80% amber en vanaf 100% rood.
- Een kaart zonder budget toont de geschreven tijd.

**Budget**
- Telt de eigen tijd op het project plus de tijd op gekoppelde tickets, alleen gestopte regels.
- Na het stoppen van een timer en na handmatig schrijven controleert het portaal het budget.
- Bij 80% en bij 100% gaat er één keer een mail naar de beheerders en naar wie op het project staat. Het logboek krijgt `budget_melding`.
- Wijzig je het budget op de kaart, dan beginnen de meldingen opnieuw.

**T3 voor projecten**
- Feiten:
  - budget in uren, direct te wijzigen;
  - schakelaar "Klant ziet project";
  - geen prioriteit.
- Blok met budget gebruikt en percentage.
- Tabbladen: Notities, Tickets, Checklist, Tijd, Bestanden en Logboek.
- Checklist:
  - afvinken;
  - tekst wijzigen;
  - verwijderen;
  - volgorde slepen;
  - punten uit een sjabloon toevoegen.
  - Maximaal 100 punten; afvinken en heropenen komen in het logboek.
- Op een ticket staat het feit Project. Daarmee koppel je het ticket aan een open project van dezelfde klant, of maak je het weer los. Beide kaarten krijgen een regel in het logboek.
- Een kaart op het verkeerde bord (`/team/support/P-…`) stuurt door naar het juiste bord.

**T11 Project:** klant, website, naam, omschrijving, budget, deadline, kolom, checklist uit een sjabloon, "Wijs aan mij toe" en "Klant ziet project". Ook met toets N, daarna P.

**Afwijkingen**
- De lijstweergave blijft alleen voor het supportbord.
- Het tabblad "Gesprek" heet bij projecten "Notities". Berichten naar de klant op projectniveau komen later; de klant praat via tickets.
- Een ticket koppel je vanuit het ticket, niet vanuit het project.

**Getest**
- 124 PHPUnit-tests. Nieuw in `ProjectTest`:
  - aanmaken met sjabloon en validatie;
  - bord met budget, checklist en filters;
  - budgetmelding één keer per drempel, ook via handmatige tijd en een gekoppeld ticket, en opnieuw na een budgetwijziging;
  - checklist CRUD en volgorde;
  - koppelen alleen bij dezelfde klant;
  - zichtbaarheid en rechten.
- Playwright (t4):
  - bord;
  - nieuw project via N, P;
  - checklist;
  - budgetvak amber, budget verhogen;
  - ticket koppelen, fout bij een andere klant;
  - doorsturen;
  - filter;
  - timer op een project;
  - mobiel 390 px zonder horizontaal scrollen.
- Regressies: k34, t1, t2, t10, t11, t13, t15, t15b, t16, k8 en e2e zijn OK.

### Fase 3 — Checklist-sjablonen, K3 projectfase, T9 en T8 volledig (versie 0.15.0)

| Onderdeel | Stand | Waar |
|---|---|---|
| T15 Checklist-sjablonen | ✅ | `partials/teaminstellingen.php`, `/instellingen/checklists` |
| K3 projectfase: uren en volgende stap | ✅ | `Overzicht::projecten()`, `templates/portaal.php`, `TeamKaart::wijzig()` |
| T9 Klantdossier volledig | ✅ | `partials/teamklant-tab.php`, `Klanten::tab()` |
| T8 Rapportage volledig | ✅ | `Rapportage::voor()` met `weergave`, `partials/teamrapportage.php` |

**T15 Checklist-sjablonen**
- Lijst met naam, aantal punten en de eerste drie punten.
- Nieuw, bewerken en verwijderen. De punten staan in een tekstvak, één per regel.
- Grenzen: maximaal 30 sjablonen en 50 punten per sjabloon. Een naam komt maar één keer voor.
- Wijzigen of verwijderen raakt bestaande projecten niet.

**K3 projectfase**
- De stappenbalk was er al sinds 0.2.0.
- Nieuw: uren aan het project ("2:30 van 10:00 u", met balk). Die staan er alleen als de klant uren mag zien (T15 Contracten & uren).
- Nieuw: het team vult op de projectkaart een **Volgende stap** in. De klant ziet die als "Volgende stap: …". De wijziging komt in het logboek.

**T9 Klantdossier:** tabbladen naast Overzicht:
- **Kaarten:** open (gesorteerd zoals het bord) en afgerond, met soort, status, aanmaakdatum en tijd.
- **Uren:**
  - de laatste 12 maanden met factureerbaar, niet factureerbaar en totaal;
  - overschrijding van het contracttegoed in rood;
  - de kaarten met de meeste tijd dit jaar;
  - uren per medewerker dit jaar.
- **Bestanden:** alle bijlagen van de klant, interne gemarkeerd, met kaart, wie, datum en grootte.
- **Logboek:** de laatste 150 gebeurtenissen over alle kaarten.

**T8 Rapportage**
- Weergaven: Per klant, Per project, Per medewerker.
- **Per project:** de tijd in de periode (op het project en op gekoppelde tickets) en begroot tegenover besteed over de hele looptijd, met balk.
- **Per medewerker:** factureerbaar en niet factureerbaar, met het percentage.
- Periode: ook "Heel 2026" en "Heel 2025". De contracten tellen dan per maand en worden per klant opgeteld.
- De CSV volgt de gekozen weergave:
  - per project: begroot, besteed en %;
  - per medewerker: totalen en het aantal kaarten.

**Afwijkingen**
- De dossiertabbladen zijn gewone links (`?tab=uren`) in plaats van wisselen in de pagina. Zo kun je een tabblad delen en werkt terug.
- De urentabel in het dossier heeft geen eigen CSV. Hij verwijst naar Rapportage met de klant al gekozen.

**Getest**
- 128 PHPUnit-tests. Nieuw in `FaseDrieTest`:
  - sjablonen (rechten, validatie, dubbele naam, punten als tekst, bijwerken, 404, verwijderen);
  - projectfase met volgende stap en uren alleen bij uren_zichtbaar;
  - de vier dossiertabbladen;
  - rapportage per project (losse tickets tellen niet), per medewerker, CSV per weergave en heel vorig jaar.
- Playwright (t9):
  - sjabloon maken met fout en opslaan, verwijderen;
  - alle dossiertabbladen;
  - rapportage per project en per medewerker, heel jaar, CSV;
  - mobiel 390 px zonder horizontaal scrollen.
- Regressies: t1, t2, t4, t10, t11, t13, t15, t15b, t16, k34, k8 en e2e zijn OK.

### Fase 4 — Leads: scanformulier, T5 Leadbord, T14 omzetten, T11 Lead (versie 0.16.0)

| Onderdeel | Stand | Waar |
|---|---|---|
| Webhook `POST /leads/inbound` (HMAC) | ✅ | `Services/Leads.php`, `Api/LeadController.php` |
| T15 Scanformulier | ✅ | `partials/teaminstellingen.php`, `/instellingen/scanformulier` |
| T5 Leadbord | ✅ | `partials/teambord.php` (leadvariant), `Bord::voor()` |
| T3 lead geopend | ✅ | `templates/team-kaart.php`, `PATCH /kaarten/{L-nr}/lead` |
| T14 Lead omzetten naar project | ✅ | `partials/omzetten.php`, `POST /kaarten/{L-nr}/omzetten` |
| T11 Lead (snelmenu) | ✅ | `partials/snelmenu.php`, `POST /leads` |
| T1 leadsblok | ✅ | ongewijzigd; werkt met de echte leadvelden |

**Webhook van de hoofdsite**
- `POST /api/mrw/v1/leads/inbound`, zonder login.
- Headers: `X-MRW-Timestamp` (Unix-tijd) en `X-MRW-Signature: sha256=HMAC-SHA256(timestamp + "." + body, geheim)`.
- Handtekening fout, geen geheim ingesteld of tijd ouder dan 5 minuten: 401. Er wordt dan niets opgeslagen.
- Elke geldige inzending komt ruw in `lead_inzendingen` met status:
  - `verwerkt`;
  - `dubbel`: zelfde e-mail en website binnen 24 uur, geen nieuwe kaart;
  - `fout`: geen e-mail en geen website (422), of geen geldige JSON.
- Een verwerkte inzending:
  - wordt een leadkaart in Nieuw binnen, met bron "Gratis scan";
  - de velden komen uit de koppeling (score begrensd op 0–100, website opgeschoond tot `domein.nl`);
  - de overige formuliervelden staan als "scanrapport" in de omschrijving;
  - het logboek zegt "kwam binnen via het scanformulier";
  - het team krijgt een mail (`team-nieuwe-lead`, naar dezelfde adressen als bij nieuwe tickets).
- Body groter dan 64 kB: 413.

**T15 Scanformulier**
- Adres van de webhook om te kopiëren.
- **Geheim** aanmaken of vernieuwen. Het geheim is één keer leesbaar; daarna zie je alleen de laatste vier tekens. Vernieuwen vraagt eerst om bevestiging, want het oude werkt meteen niet meer.
- **Velden koppelen:** naam, bedrijf, e-mail, telefoon, website, scanscore en bron/UTM aan een formulierveld. Een punt leest een veld binnen een veld (`scan.score`). Minstens e-mail of website is verplicht.
- **Laatste 20 inzendingen** met tijd, wie, status en de lead.
- **Code voor de hoofdsite:** een functie `mrw_stuur_lead()` met `wp_remote_post` en de headers. Het geheim staat niet in de code; dat komt in wp-config.php als `MRW_LEAD_GEHEIM`.
- Het label "later" en de tekst "vanaf fase 4" zijn weg.

**T5 Leadbord**
- Kolommen: Nieuw binnen, Contact gelegd, Offerte verstuurd. Gewonnen en Verloren tonen het aantal **deze maand**.
- Kaart:
  - L-nummer en bron-chip (Gratis scan, Contactformulier, Doorverwijzing, Telefoon, Anders);
  - bedrijf, website, scanscore (kleur naar hoogte);
  - contactpersoon en hoe lang geleden binnen.
- Een lead die 7 dagen of langer niet is aangeraakt, krijgt een rode rand en "N dagen geen reactie".
- Filters: Alles, Mijn leads, Nieuw binnen (deze week), Opvolgen (> 7 dagen stil), Bron: gratis scan.
- Kop: "N open leads · N nieuwe scans deze week · N offertes wachten op reactie".
- Slepen, timer en "Kaart toevoegen" werken zoals op de andere borden.

**T3 lead geopend**
- Leadgegevens zijn velden die opslaan bij verlaten (met vinkje of foutmelding): bedrijf, contactpersoon, e-mail (met mailknop), telefoon (met belknop), website, scanscore, waarde en bron.
- "Deadline" heet hier "Opvolgen op".
- Het scanrapport staat bovenaan de notities, met als afzender "Scanformulier".
- Knop **Omzetten naar project**. Na het omzetten staat er "Omgezet naar project P-…" met een link.

**T14 omzetten** (één transactie: lukt iets niet, dan verandert er niets)
- Klant: **nieuw** (naam en e-mail van de lead staan al ingevuld) of **bestaand** (keuzelijst).
- Een e-mailadres van een teamaccount of van een contact bij een andere klant wordt geweigerd.
- Bij een nieuwe klant:
  - de website van de lead wordt de website van de klant;
  - het project krijgt die website.
- Velden:
  - projectnaam (voorstel: "Bedrijf — nieuwe website");
  - soort project (= checklist-sjabloon);
  - urenbudget;
  - gewenste oplevering;
  - projectleider (wordt toegewezen).
- Vinkjes:
  - startchecklist toevoegen;
  - scanrapport en notities meenemen: de omschrijving en interne notities gaan mee, met "Overgenomen uit lead L-…";
  - klantaccount aanmaken en inloglink sturen;
  - lead archiveren als Gewonnen.
- Het project staat in Intake met `parent_id` = de lead.
- Logboek: in het project "maakte het project aan vanuit lead L-…", in de lead "zette de lead om naar project P-…".
- Je komt direct in het nieuwe project. Een lead kan maar één keer worden omgezet (409).

**T11 Lead:** in het snelmenu (N, L):
- velden: bedrijf, contactpersoon, e-mail, telefoon, website, bron, verwachte waarde, notitie, kolom;
- vinkje "Wijs aan mij toe";
- bedrijf of naam is verplicht.

**Afwijkingen**
- Bijlagen van de lead worden bij het omzetten niet gekopieerd. Ze blijven op de lead staan, en het project verwijst ernaar via "Overgenomen uit lead L-…". Zo bestaat elk bestand maar één keer.
- Ongeldige JSON wordt al door WordPress geweigerd (400) voordat de handtekening wordt gecontroleerd. Zo'n verzoek komt niet in de lijst inzendingen. De hoofdsite stuurt altijd JSON via de code hierboven.
- Het geheim staat leesbaar in de database (`wp_options`, niet automatisch geladen). Dat moet, want het portaal moet de handtekening zelf kunnen narekenen.
- Dubbel = zelfde e-mail **en** zelfde website. Een tweede scan van hetzelfde adres met een andere website wordt een nieuwe lead.

**Getest**
- 133 PHPUnit-tests. Nieuw in `LeadsTest`:
  - handtekening fout, verlopen tijd en gewijzigde body (niets opgeslagen);
  - een geldige inzending (kaart, velden, kolom, mail);
  - dubbel, fout;
  - koppeling met veld-in-veld en score-grens;
  - instellingen alleen voor beheer, geheim niet in de weergave;
  - handmatige lead met validatie en wijzigen;
  - omzetten naar nieuwe klant (klant, contact, website, checklist, leider, notities, uitnodiging, Gewonnen, 409);
  - omzetten naar bestaande klant zonder winnen;
  - rechten van de klant.
- Playwright (t5):
  - geheim maken en een echte ondertekende POST (401, 201, dubbel);
  - inzendingen en een koppelfout;
  - leadbord met chips, eindkolommen en filter;
  - lead openen en velden wijzigen, met validatie;
  - omzetten met fout en opslaan → project met budget, checklist en logboek → lead staat op Gewonnen;
  - handmatige lead via N L;
  - mobiel 390 px zonder horizontaal scrollen.
- Regressies: k34, t1, t2, t4, t4b, t4c, t9, t10, t11 (Lead is nu actief), t13, t15, t15b, t16, k8 en e2e zijn OK.

### Fase 4 — afronding (versie 0.16.1)

De laatste punten uit §8 voor fase 4:

- **T14 na slepen naar Gewonnen**: wie een lead op het leadbord naar Gewonnen sleept, komt direct op de leadkaart met het venster "Omzetten naar project" open (`?omzetten=1`). Staat de lead al in Gewonnen, dan verplaatst het omzetten hem niet nog een keer (één regel in het logboek).
- **T1 Leads-blok**: naast het aantal nieuwe leads (met "via de scan" als die erbij zitten) staat nu ook "N offertes wachten op reactie".
- **T16**: de klantenlijst heeft een chip "Leads" met het aantal open leads, die naar het leadbord gaat.

Getest: PHPUnit 133 tests OK; Playwright t5b (slepen → venster open → omgezet, lead blijft in Gewonnen, chip en briefingregels) en alle eerdere regressies, met alleen de verwachte 4xx.

### Live-controle — 15 december 2026 (versie 0.16.1)

Plugin en thema 0.16.1 actief, database op versie 3, alle 18 tabellen aanwezig, het leadbord heeft zijn vijf kolommen (Nieuw binnen, Contact gelegd, Offerte verstuurd, Gewonnen, Verloren). De CSS die geserveerd wordt is precies de gebouwde versie. Nog geen leads live: de koppeling op de hoofdsite moet nog.

### Afronding schermontwerp (versie 0.17.0)

Alle vier fasen uit PLAN.md §18 zijn klaar. Dit zijn de laatste stukken uit de schermontwerpen in §8 die nog grijs of "later" stonden.

| Onderdeel | Stand | Waar |
|---|---|---|
| Meer filters (T2/T4/T5) | ✅ Knop "Filters" naast de chips: klant (alleen klanten met kaarten op dit bord), toegewezen aan (teamlid of "Niet toegewezen"), prioriteit (alleen supportbord) en deadline (Te laat, Deze week, Zonder deadline; bij leads heet dat "Opvolgen op"). Staat in de URL, dus een gefilterd bord is deelbaar. De chips tellen mee, een kaart openen en sluiten houdt de filters vast, elke actieve filter is een chip met een kruisje | `Bord::verfijning()`, `Bord::voor()`, `partials/teambord.php`, `GET /kaarten?klant=&wie=&prio=&termijn=` |
| Bord ververst | ✅ Elke 30 seconden vraagt het bord een stempel op (`GET /borden/{bord}/stempel`). Is er iets veranderd door een collega, dan herlaadt het bord vanzelf. Ben je bezig (aan het slepen, een venster open, in een veld aan het typen), dan verschijnt "Er is iets veranderd op het bord · Vernieuwen". Je eigen wijzigingen geven geen herlaad. Op een geopende kaart wordt niet gevraagd. Een tabblad op de achtergrond vraagt niets, en kijkt meteen bij terugkomen | `Bord::stempel()`, `mrwBord.volg()` |
| Gefactureerd (T8) | ✅ Beheer ziet bij "Per klant" per klant "Markeer 2:15 als gefactureerd" (de factureerbare uren die nog open staan in die periode). Daarna "✓ Gefactureerd" met "Ongedaan maken". Gemarkeerde regels zitten op slot voor medewerkers (bestond al in T7). De CSV heeft een kolom "Nog te factureren (uur)" | `Rapportage::markeer()`, `POST`/`DELETE /rapportage/gefactureerd` |
| K8 Maandoverzicht | ✅ Nieuwe schakelaar bij Meldingen, standaard uit en alleen te zien voor klanten die hun uren mogen zien en een contract met uren hebben. Op de 1e van de maand vanaf 08:00 (de uurlijkse taak) krijgt wie het aanzet: gebruikt tegen tegoed met balk, wat er over is of erboven zit, apart gefactureerde tijd, de vijf tickets met de meeste tijd en het aantal opgeloste tickets. Eén keer per maand, ook als de taak vaker draait | `Services/Maandoverzicht.php`, `templates/emails/maandoverzicht.php`, `Gegevens::MELDINGEN` |

**Afwijkingen van het plan**
- Op labels werd nog niet gefilterd. Dat kwam in 0.18.0.
- Verversen herlaadt de pagina in plaats van alleen de gewijzigde kaarten op te halen. Voor 2–5 mensen is dat eenvoudiger en net zo snel.
- Markeren als gefactureerd gaat per klant per periode (maand of jaar), niet per losse regel.
- Het maandoverzicht gebruikt het contract dat nu loopt.

**Getest:** PHPUnit 138 tests (1345 controles). Nieuw (`AfrondingTest`):
- verfijning opschonen;
- elke filter apart en gecombineerd met een chip, ook via REST;
- het stempel verandert bij een wijziging, uitgelogd 401, klant 403;
- gefactureerd markeren: alleen beheer, alleen factureerbare tijd van die klant in die periode, twee keer markeren doet niets, op slot voor de medewerker, ongedaan maken, CSV-kolom;
- maandoverzicht: standaard uit, niet zichtbaar zonder uren, de juiste cijfers, alleen op de 1e vanaf 08:00 en één keer per maand.

Playwright t17:
- filters, URL, chips, kaart openen en sluiten, wissen;
- een collega verplaatst een kaart, waarna het bord na 30 s ververst;
- met focus in een veld verschijnt de melding, je eigen wijziging geeft geen herlaad;
- T8 markeren en ongedaan maken, de CSV;
- mobiel 390 breed;
- K8 schakelaar aan en uit.

Alle eerdere regressies draaiden opnieuw, met alleen de verwachte 4xx.

### Labels op kaarten (versie 0.18.0)

**Live gecontroleerd:** 0.17.0 staat op portaal.mrwebdesign.nl. Plugin en thema zijn 0.17.0, `Services/Maandoverzicht.php` is er en de route `/borden/support/stempel` bestaat. De CSS is dezelfde als lokaal.

| Onderdeel | Stand | Waar |
|---|---|---|
| Labels beheren (T15) | ✅ Instellingen → Borden & kolommen, onder de kolommen van het gekozen bord: naam, kleur (Grijs, Petrol, Groen, Oker, Roest, Lime), aantal kaarten en verwijderen. Een naam wijzigen of een andere kleur kiezen slaat meteen op. Twee labels met dezelfde naam op één bord kan niet | `Services/Labels.php`, `GET`/`POST /labels`, `PATCH`/`DELETE /labels/{id}`, `partials/teaminstellingen.php` |
| Labels op een kaart (T3) | ✅ Nieuwe rij "Labels" in het kaartpaneel: chips plus een lijst met vinkjes. Elke klik slaat meteen op, alleen het laatste antwoord telt. In het logboek staat "zette de labels op …". Heeft het bord nog geen labels, dan staat er voor beheer een link "Labels aanmaken" | `PUT /kaarten/{nummer}/labels`, `templates/team-kaart.php`, `mrwKaartLabels` |
| Op het bord | ✅ Labels staan onder de titel van de kaart | `partials/teambord.php` |
| Filteren | ✅ Onder "Filters" is er een keuzelijst "Label" (alleen als het bord labels heeft). Een actief label wordt een chip "Label: naam" en het staat in de URL (`?label=`). Het telt mee in het stempel, dus collega's zien een wijziging binnen 30 s | `Bord::verfijning()`, `GET /kaarten?label=` |

**Afwijkingen van het plan**
- Labels horen bij één bord, dus elk bord heeft zijn eigen set. Een bord heeft maximaal 20 labels.
- Alleen beheer maakt labels aan of verwijdert ze. Iedereen die kaarten mag bewerken zet ze op een kaart.
- De klant ziet nooit labels, ook niet in het klantportaal of in mails.
- De lijstweergave (T9 Mijn werk) toont geen labels.

**Getest:** PHPUnit 141 tests (1391 controles). Nieuw (`LabelsTest`):
- beheer: alleen mrw_beheer, naam leeg of dubbel geeft een fout, een ongeldige kleur geeft een fout;
- op een kaart: alleen labels van dat bord, logboek, het stempel verandert, filteren via REST, bij verwijderen gaat het label ook van de kaart;
- de klant krijgt geen labels te zien.

Playwright t18:
- beheer: lege naam, dubbele naam, opslaan na herladen;
- op de kaart zetten, het logboek, het bord;
- Escape sluit alleen de keuzelijst en niet de kaart;
- het filter met chip;
- mobiel 390 breed op instellingen, kaart en bord;
- opruimen geeft 204.

Alle eerdere regressies draaiden opnieuw, met alleen de verwachte 4xx.

### Afgerond bekijken en kaarten verwijderen (versie 0.19.0)

**Live gecontroleerd:** 0.18.0 staat op portaal.mrwebdesign.nl (plugin en thema 0.18.0).

**Aanleiding:** na een test bleek dat een opgelost ticket nergens meer te zien was en ook niet weg kon. Een eindkolom (Opgelost, Afgerond, Gewonnen, Verloren) toont bewust alleen een aantal.

| Onderdeel | Stand | Waar |
|---|---|---|
| Weergave Afgerond (T2/T4/T5) | ✅ Op elk bord een derde knop "Afgerond" naast Bord en Lijst, en een link "Bekijk alle" in de eindkolom. Een tabel met alle kaarten in een eindkolom, de nieuwste bovenaan (laatste 200), zoeken op nummer, titel of klant. Een kaart openen en sluiten brengt je terug naar dezelfde lijst. Terugzetten kan gewoon via de status in het paneel | `Bord::afgerond()`, `partials/teamafgerond.php`, `GET /borden/{bord}/afgerond?q=` |
| Kaart verwijderen (T3) | ✅ Alleen voor beheer: menu ⋯ in de kop van het paneel → "Ticket/Project/Lead verwijderen". Het venster noemt wat er meegaat (berichten, bijlagen, geschreven tijd, gekoppelde tickets) en vraagt om "Definitief verwijderen". Escape sluit alleen het venster | `Services/Verwijderen.php`, `DELETE /kaarten/{nummer}`, `templates/team-kaart.php` |

**Wat er gebeurt bij verwijderen**
- Weg: de kaart, berichten en notities, bijlagen (ook de bestanden), tijdregels, logboek, toewijzingen, labels en checklist. In één transactie: lukt iets niet, dan verandert er niets.
- Blijft: tickets van een project worden losse tickets. Een project uit een lead verliest alleen die verwijzing. Een lead waarvan het project weg is, kan opnieuw worden omgezet. Inzendingen van het scanformulier blijven, zonder kaart.
- Geweigerd (409): staan er uren op die al gefactureerd zijn, dan kan de kaart niet weg. Het venster legt dat uit.
- De laatste 100 verwijderde kaarten (nummer, titel, wie, wanneer) worden bewaard in de optie `mrw_verwijderde_kaarten`. Daar is nog geen scherm voor.

**Afwijkingen**
- Afgerond toont de laatste 200. Oudere kaarten vind je met zoeken.
- Geen prullenbak: verwijderen is definitief. Wie twijfelt, laat de kaart op een afgeronde status staan.

**Getest:** PHPUnit 145 tests (1435 controles). Nieuw (`VerwijderenTest`):
- alleen beheer (medewerker 403, klant geweigerd, uitgelogd 401);
- alles gaat mee, ook het bestand; daarna 404; het log; de klant ziet het ticket niet meer;
- gefactureerde uren geven 409 en er verandert niets;
- project weg → ticket los en lead weer om te zetten; lead weg → project blijft;
- Afgerond: ook ouder dan een week, per bord, zoeken op nummer en klant, de klant krijgt 403.

Playwright t19:
- "Bekijk alle" opent Afgerond (zonder filterchips), zoeken, openen en sluiten houdt de zoekterm;
- verwijderen via het menu: het venster met gevolgen, Escape laat de kaart open, DELETE 204, terug in de lijst, de kaart-URL geeft 404;
- gefactureerd: uitleg zonder verwijderknop;
- Afgerond op Projecten en Leads;
- mobiel 390 breed.

Alle eerdere regressies draaiden opnieuw, met alleen de verwachte 4xx.

### Slimme intake en gefactureerde uren verwijderen (versie 0.20.0)

**Live gecontroleerd:** 0.19.0 staat op portaal.mrwebdesign.nl. T-1001 kon niet weg omdat er een tijdregel van 320 minuten op staat die in Rapportage als gefactureerd is gemarkeerd. Dat is de 409 van 0.19.0.

**Keuzes van Ilias:** de intake werkt zonder AI, met vaste regels (geen externe dienst, geen sleutel). De klant ziet de voorstellen en vragen vóór het versturen in het formulier en stuurt één compleet ticket.

| Onderdeel | Stand | Waar |
|---|---|---|
| Gefactureerde uren mee verwijderen (T3) | ✅ Staan er gefactureerde uren op een kaart, dan toont het verwijdervenster een waarschuwing met het aantal uren en een vinkje "de gefactureerde uren mogen ook weg". Zonder vinkje blijft de knop uit en geeft de API 409. Het log onthoudt hoeveel gefactureerde minuten meegingen. Losse gefactureerde tijdregels kon beheer al verwijderen in de tab Tijd | `Verwijderen::kaart( …, $ook_gefactureerd )`, `DELETE /kaarten/{nummer}?ook_gefactureerd=1` |
| Slimme intake (K4/K6) | ✅ Terwijl de klant typt (na 0,6 s stilte) leest de server de tekst en vult **alleen lege velden** in: website en pagina uit een link, sinds wanneer, apparaat, hoeveel last, titel en deadline. Onder zo'n veld staat "Ingevuld uit je beschrijving" met een knop Wissen; gewist blijft leeg. Past de klant het veld aan, dan verdwijnt de hint | `Services/Intake.php`, `POST /tickets/intake` |
| Ander type voorstellen | ✅ Klinkt een vraag, wijziging of idee als een storing ("werkt niet", "foutmelding", "500"), dan stelt een balk voor om er "Er is iets stuk" van te maken. De beschrijving en pagina gaan mee. Omgekeerd: een storing die over aanpassen gaat → "Iets aanpassen". Een hoe-vraag blijft een vraag | idem |
| Vervolgvragen | ✅ Hooguit drie, nooit verplicht: de precieze foutmelding, een screenshot (als er geen bijlage is), alle of sommige bestellingen, met welk e-mailadres inloggen mislukt (nooit het wachtwoord), welk formulier of welke mail, welke stappen. Bij een wijziging: de nieuwe tekst of afbeelding. Bij een idee: waarom, een voorbeeldsite, een datum. Vragen met een tekstvak, of een knop "Naar het veld" | idem |
| Eén keer laten zien | ✅ De eerste klik op versturen met open vragen scrolt naar het vak ("Wil je dit nog aanvullen? Het hoeft niet"). De knop heet dan "Toch versturen" en de tweede klik verstuurt | `mrwNieuwTicket` in `app.js` |
| Antwoorden bij het ticket | ✅ Antwoorden komen als vraag + antwoord onder de beschrijving in het eerste bericht, zodat team en klant ze zien. Ook in `velden.aanvullingen` (hooguit vijf × 1000 tekens) | `Tickets::aanvullingen()` |

**Afwijkingen**
- Regels herkennen gewone Nederlandse zinnen ("sinds zaterdag", "vanochtend", "voor 24 december", "kan niemand bestellen"), geen spelfouten of Engels. Herkent de intake niets, dan werkt het formulier zoals altijd.
- De intake slaat niets op. Het concept (met antwoorden) blijft zoals eerder in de browsersessie.

**Getest:** PHPUnit 153 tests (1480 controles). Nieuw `IntakeTest`: voorstellen bij een storing, niets overschrijven, sinds per dagnaam en "al weken", cosmetisch, typevoorstel, deadline (ook "voor 3-1" in december → volgend jaar), te korte tekst, REST (401/403/200) en aanvullingen bij indienen (opgeschoond, hooguit vijf, geen HTML). `VerwijderenTest`: met `ook_gefactureerd` 204 en het log.

Playwright t20:
- vraag → typevoorstel → storing, met de beschrijving mee;
- website, pagina, sinds, apparaat en titel vooraf ingevuld met hint;
- eigen keuze wint, Wissen blijft leeg;
- eerste klik toont de vragen ("Toch versturen"), er gaat niets weg; de tweede klik verstuurt;
- het antwoord staat in de melding en de klant ziet het;
- mobiel 390: "kan niemand meer bestellen" kiest "Niemand kan bestellen", geen horizontaal scrollen;
- team: verwijderen met gefactureerde uren, knop uit tot het vinkje, daarna weg.

K34 is aangepast aan de extra klik. Alle eerdere regressies draaiden opnieuw, met alleen de verwachte 4xx.

### Logo in de mails en site icon (versie 0.20.1)

- **Logo in alle mails:** het basissjabloon (`templates/emails/basis.php`) toont nu het logo (beeldmerk + MR. WEBDESIGN + ondertitel) als PNG in plaats van de tekst "Mr. Webdesign". Het bestand staat in de plugin (`assets/email/logo.png`, 3× scherp voor retina, getoond op 193 × 41) en wordt met een volledige URL geladen. Klikt iemand erop, dan gaat hij naar het portaal. Laadt een mailprogramma geen afbeeldingen, dan staat er "Mr. Webdesign" als alt-tekst. SVG werkt niet in Gmail en Outlook, daarom PNG.
- **Site icon:** `portaal/merk/site-icon-512.png` (en SVG, 180 en 32 px). Instellen via Weergave → Customizer → Site-identiteit → Site-pictogram.

### Micro-animaties en confetti (versie 0.21.0)

**Vraag van Ilias:** leuke micro-animaties, en confetti als een ticket is opgelost. Geen gimmick.

**Uitgangspunt:** confetti alleen als er echt iets af is, kort (ruim een seconde), in de huiskleuren, vanaf de plek waar het gebeurde. Geen bibliotheek: een klein canvas dat zichzelf weer opruimt. Wie in het besturingssysteem "minder beweging" aan heeft staan, krijgt geen confetti en geen animaties.

| Moment | Wat je ziet | Waar |
|---|---|---|
| Kaart naar Opgelost, Afgerond, Opgeleverd of Gewonnen slepen | De teller van de eindkolom tikt op en er springt confetti uit. Naar Verloren: alleen de teller | `mrwBord.verplaats()` |
| Status in het kaartpaneel naar een van die kolommen | Na het herladen springt de statuspil op en komt de confetti eruit | `mrwKaart.status()` |
| Lead naar Gewonnen slepen | Confetti, daarna (0,7 s later) het omzetten naar een project | idem |
| Klant zet zijn ticket zelf op opgelost | Confetti uit het vinkje in de groene balk | `mrwTicket.sluit()` |
| Laatste punt van een checklist afgevinkt | Klein feestje bij "x van x afgevinkt"; elk vinkje springt even | `mrwChecklist.zet()` |
| Kaart naar een andere kolom slepen | De kaart "landt" met een korte schaduw | `is-geland` |
| Nieuw ticket verstuurd | Het groene rondje groeit, het vinkje tekent zich, de tekst schuift in | `.bevestiging` |
| Intake vult een veld in | Het veld licht even lime op | `is-ingevuld` |
| Vensters (dialogen) | Kort invagen en omhoog schuiven | `dialog[open]` |
| Knoppen | Geven bij indrukken iets mee (97 %) | `.knop:active` |

**Afwijkingen:** confetti komt nooit terug bij herladen of bij het openen van een al opgelost ticket. De klant ziet geen confetti als het team een ticket oplost; alleen als hij het zelf afsluit.

**Getest:** Playwright t21:
- slepen naar Opgelost: de teller gaat van 1 naar 2, één confetti-doek, en het doek is daarna weer weg;
- gewoon verplaatsen geeft geen confetti;
- status in het paneel: confetti na het herladen, niet opnieuw bij nog een keer herladen;
- checklist helemaal af: één keer confetti;
- klant sluit zijn ticket op mobiel: confetti;
- met "minder beweging" geen confetti.

K34, t2, t19, t20 en de overige regressies draaiden opnieuw.

### Claude-koppeling voor Claude Code (versie 0.22.0)

**Vraag van Ilias:** tickets vanuit Claude kunnen uitlezen, inclusief screenshots en bestanden, zodat je bijvoorbeeld de tickets van één project vanuit Claude Code oppakt. Vooral in Claude Code.

**Keuze:** een eigen MCP-server in de plugin, los van WPVibe. WPVibe kan wel databasetabellen lezen, maar geeft geen afbeeldingen door en kent de portaalrechten niet. Via MCP komen screenshots als echte afbeelding bij Claude aan.

**Route:** `POST /api/mrw/v1/mcp` (Streamable HTTP, zonder sessies: elke POST is één JSON-RPC-bericht met direct een JSON-antwoord). `GET` en `DELETE` geven 405. Notificaties geven 202 zonder inhoud.

**Sleutels** (`Services/ClaudeSleutels.php`):
- persoonlijk, per teamlid, maximaal 5 (één per computer);
- vorm `mrwc_<id>_<geheim>`; in de optie `mrw_claude_sleutels` staat alleen een HMAC-hash;
- meesturen als `Authorization: Bearer …`, of als `X-Mrw-Sleutel` voor servers die Authorization weghalen;
- de sleutel werkt alleen op deze route en logt nergens anders in; de koppeling ziet wat dat teamlid ziet;
- werkt niet meer als iemand geen teamlid meer is; bij verwijderen van de gebruiker gaan de sleutels weg;
- grenzen: 300 aanroepen per 5 minuten per persoon; 20 foute sleutels per IP per kwartier geeft 429;
- "laatst gebruikt" wordt hooguit eens per 5 minuten bijgewerkt.

**Gereedschappen** (`Mcp/Gereedschap.php`), alle alleen lezen (`readOnlyHint`):

| Gereedschap | Wat het geeft |
|---|---|
| `projecten` | Projecten met klant, fase, open tickets en budget. Filters: zoek, klant, ook_afgerond |
| `tickets` | Tickets, belangrijkste eerst. Filters: project (P-nummer), klant, website, status (open/afgerond/alles), kolom, prioriteit, toegewezen ("ik" of naam), zoek, limiet |
| `ticket` | Alles van één ticket of project: velden, melding, gesprek inclusief interne notities (gemarkeerd), bijlagen met id, logboek. Bij een project ook checklist en gekoppelde tickets |
| `bijlage` | Afbeeldingen als beeld (groter dan 1568 px of 3 MB wordt verkleind). Tekstbestanden als tekst. PDF, Office en video als downloadlink van 15 minuten (`GET /mcp/bestand/{id}` met HMAC-handtekening, altijd als download) |

De instructies van de server vragen Claude om geen persoonsgegevens van klanten in code, commits of openbare tekst over te nemen.

**Scherm:** Instellingen → Koppelingen → Claude Code:
1. sleutel maken met een naam;
2. de opdracht kopiëren: `claude mcp add --transport http --scope user portaal https://portaal.mrwebdesign.nl/api/mrw/v1/mcp --header "Authorization: Bearer …"`;
3. voorbeeldvragen en de tip om het projectnummer in de `CLAUDE.md` van een klantwebsite te zetten.

Daaronder staan je eigen sleutels met "laatst gebruikt" en Intrekken. Net als de rest van Instellingen alleen voor beheerders.

**Ook gewijzigd:** `BijlageController::stuur()` levert bijlagen nu voor zowel de gewone route als de downloadlink.

**Getest:**
- PHPUnit `ClaudeKoppelingTest`, 10 tests:
  - sleutels: hash, intrekken, maximaal 5, alleen het team, weg na rolwijziging of verwijderen;
  - de route: 401 en 429, de eigen header, protocolversie, 202, 405, en de sleutel logt niet in op andere routes;
  - projecten en tickets per project, website en toegewezen;
  - ticket met interne notitie en links;
  - bijlagen: klein beeld, verkleind beeld (3000×1500 naar 1568×784), tekst en PDF-link;
  - downloadlink: geldig, aangepast, verlopen, klant.
- Volledige suite: 163 tests OK.
- Echte proef met Claude Code 2.1: `claude mcp list` geeft "Connected". De vraag "welke open tickets heeft project P-0088, bekijk de screenshots" liet Claude `tickets`, `ticket` en `bijlage` gebruiken, en Claude las de foutmelding letterlijk van de screenshot.
- curl: de downloadlink geeft de PDF als bijlage; een aangepaste link geeft 403.
- Playwright t22: sleutel maken, opdracht klopt, kopiëren, intrekken, mobiel zonder horizontaal scrollen. Regressies e2e, k34, t5b, t9, t15 en t16 gaven alleen de bekende foutcodes.

### Schrijven via de Claude-koppeling (versie 0.23.0)

**Vraag van Ilias:** naast lezen ook schrijven vanuit Claude Code, bijvoorbeeld statussen aanpassen en reacties aan klanten. **Keuze:** reacties als concept.

**Regel:** wat de klant ziet of mailt, gaat niet rechtstreeks. Een reactie aan de klant, of een statuswissel waarbij de klant mail krijgt (kolom met "klant mailen"), wordt een **concept**. Een teamlid leest dat na en verstuurt het in het portaal. Al het andere voert Claude direct uit.

**Sleutelrechten:** bij het maken van een sleutel kies je "Mag ook schrijven". Bestaande sleutels en sleutels zonder vinkje blijven alleen lezen. Een leessleutel ziet de schrijfgereedschappen niet, en een poging geeft een nette foutmelding. In de sleutellijst staat de kolom "Mag".

**Schrijfgereedschappen** (`Mcp/Schrijven.php`), voor tickets en projecten (niet voor leads):

| Gereedschap | Wat het doet |
|---|---|
| `notitie` | Interne notitie, alleen voor het team |
| `status` | Direct naar een andere kolom; als de klant daarvan mail krijgt, wordt het een concept |
| `prioriteit` | P1–P4 of "geen" |
| `toewijzen` | "ik" of een naam; toevoegen, verwijderen of alleen deze persoon |
| `tijd_schrijven` | Tijdregel van vandaag; factureerbaar volgt het contract tenzij opgegeven |
| `checklist` | Checklistpunt afvinken of terugzetten (alleen projecten) |
| `concept_reactie` | Reactie aan de klant klaarzetten, eventueel met de status die erna volgt |

Alles wat via Claude gebeurt, staat in het logboek met "(via Claude Code)". Notities krijgen het label "via Claude Code". De actie staat op naam van de eigenaar van de sleutel.

**Concepten** (`Services/Concepten.php`, tabel `concepten`, databaseversie 4):
- per kaart één concept per teamlid; een nieuw concept vervangt het vorige en houdt de eerder gekozen status of tekst als die niet wordt meegegeven;
- in het kaartpaneel onder het gesprek: tekst aanpassen, "Daarna status" kiezen, en dan Weggooien of "Versturen naar klant";
- versturen gebeurt op naam van wie op de knop drukt, met de gewone klantmail; het concept wordt eerst verwijderd, zodat dubbel versturen niet kan (de tweede keer geeft 404);
- op het bord staat "Concept klaar om te versturen" op de kaart;
- de klant ziet concepten nooit;
- routes: `POST /kaarten/{nr}/concepten/{id}/versturen` (tekst, kolom) en `DELETE /kaarten/{nr}/concepten/{id}`.

**Database:** `berichten.bron` (waar een bericht vandaan kwam) en de nieuwe tabel `concepten`. De migratie draait vanzelf bij de update.

**Getest:**
- PHPUnit `ClaudeSchrijvenTest`, 6 tests:
  - lees- en schrijfsleutel;
  - directe acties met "via" in het logboek;
  - status direct of als concept;
  - versturen door een collega met aangepaste tekst en klantmail, daarna 404;
  - concept met alleen een status, en weggooien;
  - projecten, leads en tickets zonder klant.
- Volledige suite: 169 tests OK.
- Echte proef met Claude Code: "pak T-1103 op, zet op bezig, wijs aan mij toe, schrijf 20 minuten, zet een reactie klaar". Claude gebruikte `ticket`, `status`, `toewijzen`, `tijd_schrijven` en `concept_reactie`. De reactie bleef een concept, zonder termijnen.
- Playwright t23: badge op het bord, concept in het paneel aanpassen en versturen met een andere status, weggooien, vinkje en "Mag"-kolom in de instellingen, mobiel 390 px zonder horizontaal scrollen.
- Regressies e2e, k34, t2, t5b, t9, t15, t16, t19, t21 en t22 gaven alleen de bekende foutcodes.

### Installeren op portaal.mrwebdesign.nl

WPVibe kan alleen plugins uit de WordPress-bibliotheek installeren, dus de eigen plugin en het thema gaan via een upload. Later zetten we dit om naar uitrollen via SSH/Git (§12).

1. `portaal/bin/bouw-zips.sh` → `dist/mrw-portaal.zip` en `dist/mrw-portaal-theme.zip`.
2. wp-admin → Plugins → Nieuwe plugin → Plugin uploaden → `mrw-portaal.zip` → Activeren.
3. wp-admin → Weergave → Thema's → Uploaden → `mrw-portaal-theme.zip` → Activeren.
4. Instellingen → Permalinks → opslaan (schrijft de regels voor `/assets/` in .htaccess).
5. In wp-config.php (via SiteGround Bestandsbeheer): `define( 'MRW_PORTAAL_OPSLAG', '/home/…/mrw-private' );` (map buiten `public_html`) en `define( 'DISALLOW_FILE_EDIT', true );`.
6. SiteGround Security: de eigen "Custom login URL" uit laten (het portaal heeft `/inloggen`). SiteGround Speed Optimizer: `/portaal`, `/team`, `/inloggen` en `/api` uitsluiten van de cache.
7. SMTP instellen (bijv. Postmark) met SPF/DKIM/DMARC voor `mrwebdesign.nl`, anders komen de inloglinks in de spam.
8. Eerste teamaccount: je eigen WordPress-beheerder heeft automatisch alle portaalrechten.
9. Eerste klant: `wp mrw klant --naam="…" --email=… --domein=… --contract="…"`. Een vast adres voor teammeldingen: optie `mrw_portaal_team_melding`.

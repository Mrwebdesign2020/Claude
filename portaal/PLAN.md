# Mr. Webdesign Portaal — Plan

> Klantportaal, supporttickets, projectbord, leads en tijdregistratie in één eigen WordPress-omgeving op `portaal.mrwebdesign.nl`.
> Status: **concept v1** — 14 december 2026
>
> **Bouwplan:** [BOUWPLAN.md](BOUWPLAN.md) — per ontworpen scherm de route, rol, componenten, endpoints en tabellen, met bouwvolgorde, acceptatiecriteria en planning.
>
> **Ontwerp:** [Figma — Mr. Webdesign Portaal, ontwerp v3](https://www.figma.com/design/AOBsY1qtBCKRPCobAWUzzg) — 16 teamschermen (o.a. lijstweergave, klantenlijst, lead omzetten, instellingen), 9 klantschermen (o.a. mijn tickets, gegevens), 3 mobiel (o.a. ticket bekijken), 4 e-mails (ticket ontvangen, reactie, inloglink, ochtendbriefing), stijlgids en navigatiekaart (max. 3 klikken). Huisstijl overgenomen van mrwebdesign.nl: petrol `#0D3B3B`, crème `#F5F3EB`, lime `#E7EFB1`, roest `#C94A28`; Neue Montreal (koppen), Manrope (tekst), Libre Baskerville cursief (accent). Ontwerpregels: roest alleen voor de hoofdactie en P1, kleur hoort bij prioriteit (status is neutraal), alle tekst minimaal 4,5:1 contrast, labels zonder hoofdletters, geen reactietermijn beloven aan klanten.

---

## Inhoud

1. [Doel](#1-doel)
2. [Uitgangspunten](#2-uitgangspunten)
3. [Architectuur](#3-architectuur)
4. [Rollen en rechten](#4-rollen-en-rechten)
5. [Datamodel](#5-datamodel)
6. [Borden en statussen](#6-borden-en-statussen)
7. [Ticketformulier per type](#7-ticketformulier-per-type)
8. [Schermen](#8-schermen)
9. [Tijdregistratie](#9-tijdregistratie)
10. [Documentatie en communicatie](#10-documentatie-en-communicatie)
11. [Leads uit het scanformulier](#11-leads-uit-het-scanformulier)
12. [Ochtendbriefing van 05:00](#12-ochtendbriefing-van-0500)
13. [REST API](#13-rest-api)
14. [Meldingen](#14-meldingen)
15. [Beveiliging](#15-beveiliging)
16. [White-label: niet herkenbaar als WordPress](#16-white-label-niet-herkenbaar-als-wordpress)
17. [Techniek en hosting](#17-techniek-en-hosting)
18. [Fasering](#18-fasering)
19. [Open vragen en aannames](#19-open-vragen-en-aannames)

---

## 1. Doel

- **Weg van WhatsApp en losse mails.** Klanten melden alles via een eigen portaal, met alle informatie en screenshots in één keer.
- **Eén plek voor al het werk:** leads, projecten en supporttickets op borden in Trello-stijl.
- **Weten waar de tijd heen gaat:** een timer op elke kaart en overzichten per klant, project en contract.
- **Elke ochtend een dagplan:** om 05:00 wordt alles op urgentie beoordeeld en komt er een briefing met wat er moet gebeuren.

## 2. Uitgangspunten

| Uitgangspunt | Wat het betekent |
|---|---|
| **WordPress, omdat we dat kennen** | Onderhoud, updates en beveiliging volgens onze eigen werkwijze |
| **Eén systeem, één concept** | Lead, project en ticket zijn allemaal een *kaart*. Timer, notities, bijlagen en logboek werken op elke kaart hetzelfde. |
| **Volledig in onze huisstijl** | Klant en team zien nergens WordPress: geen wp-admin, geen wp-login, geen standaard-e-mails |
| **Weinig plugins van derden** | Eén eigen plugin, één eigen thema, en alleen bewezen plugins waar dat echt nodig is (SMTP, 2FA, back-up) |
| **AI zit alleen op de achtergrond** | De klant ziet een helder portaal. De ochtendanalyse is een interne werkwijze. |
| **Rechten in de code, niet alleen in het scherm** | Elke API-aanroep controleert opnieuw wie wat mag zien |

## 3. Architectuur

```
portaal.mrwebdesign.nl  (losse WordPress-installatie, geen multisite)
│
├── wp-content/plugins/mrw-portaal/      ← alle logica
│   ├── mrw-portaal.php                   bootstrap, versiebeheer, activatie
│   ├── includes/
│   │   ├── Install/        Schema.php (dbDelta + migraties), Roles.php
│   │   ├── Domain/         Klant, Website, Kaart, Bericht, Bijlage, Tijdregel, Activiteit, Briefing
│   │   ├── Repositories/   database-toegang per entiteit (alleen $wpdb->prepare)
│   │   ├── Services/       Rechten, Timer, Meldingen, LeadIntake, Rapportage, Bestanden
│   │   ├── Api/            REST-controllers (namespace mrw/v1)
│   │   ├── Auth/           magic link, eigen inlogroutes, redirects
│   │   └── WhiteLabel/     verbergen van WordPress-sporen
│   ├── templates/emails/   e-mailsjablonen in huisstijl
│   └── tests/              PHPUnit (rechten, timer, intake)
│
├── wp-content/themes/mrw-portaal-theme/ ← alleen presentatie
│   ├── templates/          inloggen, klantportaal, teamomgeving
│   ├── assets/js/          Alpine.js-componenten + SortableJS (bord)
│   └── assets/css/         huisstijl
│
└── privé-opslag bijlagen (buiten de webroot als de hosting dat toelaat)
```

**Verdeling:** de plugin bevat alle data, rechten en API. Het thema bevat alleen schermen die via de REST API met de plugin praten. Zo kun je het thema vervangen zonder dat er data verloren gaat.

**Frontend:** pagina's worden door PHP opgebouwd en met **Alpine.js** interactief gemaakt (timer, formulieren, bord). **SortableJS** zorgt voor het slepen van kaarten. Er is geen zware build-stap of React nodig: voor een WordPress-team blijft dit goed te onderhouden.

## 4. Rollen en rechten

Eigen rollen. Op de standaardrollen van WordPress vertrouwen we niet.

| Recht | Klant (`mrw_klant`) | Medewerker (`mrw_medewerker`) | Beheerder (`mrw_beheerder`) | Briefing-gebruiker (`mrw_briefing`) |
|---|:-:|:-:|:-:|:-:|
| Eigen tickets indienen en bekijken | ✅ | — | — | — |
| Reageren op eigen tickets | ✅ | ✅ | ✅ | ❌ |
| Projectfase van eigen projecten zien | ✅ (instelbaar) | ✅ | ✅ | ✅ |
| Alle borden en kaarten zien | ❌ | ✅ | ✅ | ✅ (lezen) |
| Kaarten verplaatsen en bewerken | ❌ | ✅ | ✅ | ❌ |
| Interne notities lezen en schrijven | ❌ | ✅ | ✅ | lezen |
| Tijd schrijven | ❌ | ✅ (eigen tijd) | ✅ (alles) | ❌ |
| Uren- en budgetoverzichten | ❌ | eigen uren | ✅ | lezen |
| Klanten, contracten en websites beheren | ❌ | ❌ | ✅ | ❌ |
| Prioriteitsbeoordeling terugschrijven | ❌ | ❌ | ✅ | ✅ (alleen dit) |
| Briefing opslaan | ❌ | ❌ | ✅ | ✅ |
| wp-admin | ❌ | ❌ | ✅ | ❌ |

**Klantgegevens strikt gescheiden:** elke query voor een klantgebruiker filtert op `klant_id` via `Services/Rechten`. Een klantgebruiker hoort bij precies één klant. Meerdere contactpersonen per klant kan wel.

**De briefing-gebruiker** logt alleen in met een applicatiewachtwoord, heeft geen inlogscherm en kan niets naar klanten sturen en niets verwijderen. Tickettekst is geschreven door klanten en dus onbetrouwbare invoer voor de analyse: deze beperkte rechten zorgen ervoor dat een verdacht ticket geen schade kan aanrichten.

## 5. Datamodel

Alles staat in **eigen tabellen** (prefix `wp_mrw_`), niet in posts en postmeta. De reden: bord-queries, rechtenfilters en urenoverzichten blijven daarmee snel en overzichtelijk, ook bij tienduizenden tijdregels. Gebruikers blijven gewone `wp_users`.

### Overzicht

```
klanten ─┬─< klant_contacten >── wp_users
         ├─< websites
         ├─< contracten
         └─< kaarten ─┬─< berichten ──< bijlagen
                      ├─< tijdregels >── wp_users
                      ├─< checklist_items
                      ├─< activiteit
                      ├─< kaart_toewijzingen >── wp_users
                      └─< kaart_labels >── labels
borden ──< kolommen ──< kaarten
briefings
lead_inzendingen (ruwe webhookdata) ──> kaarten
```

### Tabellen

**`mrw_klanten`** — organisaties
| Veld | Type | Opmerking |
|---|---|---|
| id | BIGINT PK | |
| naam | VARCHAR(190) | |
| kvk, btw | VARCHAR | optioneel |
| factuur_email | VARCHAR(190) | |
| status | ENUM('lead','actief','inactief') | een gewonnen lead wordt `actief` |
| notities_intern | LONGTEXT | klantdossier, nooit zichtbaar voor de klant |
| aangemaakt_op, gewijzigd_op | DATETIME | UTC |

**`mrw_klant_contacten`** — koppeling tussen gebruiker en klant
| user_id (UNIQUE) | klant_id | rol ENUM('hoofdcontact','contact') | ontvangt_mail BOOL |

**`mrw_websites`**
| id | klant_id | domein | omgeving ENUM('productie','staging') | hosting | cms_versie | notities_intern | wachtwoord_link (URL naar de wachtwoordmanager, **geen wachtwoorden**) |

**`mrw_contracten`** — onderhoud en SLA
| id | klant_id | naam | uren_per_maand DECIMAL(5,2) | reactietijd_uren INT | prioriteitsgewicht TINYINT (0–2) | start_op | eind_op |

**`mrw_borden`** en **`mrw_kolommen`**
| borden: id, sleutel ENUM('leads','projecten','support'), naam |
| kolommen: id, bord_id, naam, volgorde INT, is_eindstatus BOOL, klant_label VARCHAR (de tekst die de klant ziet, bijv. "Wacht op jou") |

**`mrw_kaarten`** — de kern: lead, project of ticket
| Veld | Type | Opmerking |
|---|---|---|
| id | BIGINT PK | |
| nummer | VARCHAR(20) UNIQUE | leesbaar nummer: `T-1042`, `P-0087`, `L-0311` |
| type | ENUM('lead','project','ticket') | |
| bord_id, kolom_id | BIGINT | |
| volgorde | DOUBLE | positie in de kolom (fractioneel, zodat slepen maar één rij bijwerkt) |
| klant_id | BIGINT NULL | leeg bij leads die nog geen klant zijn |
| website_id | BIGINT NULL | |
| parent_id | BIGINT NULL | ticket onder een project, of een project dat uit een lead komt |
| titel | VARCHAR(255) | |
| omschrijving | LONGTEXT | |
| subtype | VARCHAR(40) | ticket: storing / wijziging / verzoek / vraag |
| velden | JSON | de formuliervelden per type (zie §7) |
| klant_urgentie | ENUM('laag','normaal','hoog','spoed') NULL | wat de klant zelf aangaf |
| prioriteit | ENUM('P1','P2','P3','P4') NULL | definitief, door het team vastgesteld |
| ai_prioriteit | ENUM('P1','P2','P3','P4') NULL | voorstel uit de briefing |
| ai_toelichting | TEXT NULL | onderbouwing en aanpak |
| ai_beoordeeld_op | DATETIME NULL | |
| deadline | DATE NULL | |
| uren_begroot | DECIMAL(7,2) NULL | projecten |
| zichtbaar_voor_klant | BOOL | projecten: fase tonen in het portaal |
| wacht_op_klant_sinds | DATETIME NULL | wordt automatisch gezet in de kolom "Wacht op klant" |
| aangemaakt_door | BIGINT | user_id |
| aangemaakt_op, gewijzigd_op, gesloten_op | DATETIME | |

Indexen: `(bord_id, kolom_id, volgorde)`, `(klant_id, type)`, `(type, gesloten_op)`.

**`mrw_kaart_toewijzingen`** (kaart_id, user_id), **`mrw_labels`** (id, bord_id, naam, kleur), **`mrw_kaart_labels`** (kaart_id, label_id)

**`mrw_checklist_items`** | id | kaart_id | tekst | gedaan BOOL | volgorde |

**`mrw_berichten`** — reacties en notities
| id | kaart_id | user_id | zichtbaarheid ENUM('klant','intern') | inhoud LONGTEXT (opgeschoonde HTML) | aangemaakt_op | bewerkt_op |

**`mrw_bijlagen`**
| id | kaart_id | bericht_id NULL | geupload_door | bestandsnaam_origineel | opslag_pad (willekeurige naam) | mime | bytes | sha256 | zichtbaarheid (overgenomen van het bericht) | aangemaakt_op |

**`mrw_tijdregels`**
| Veld | Type | Opmerking |
|---|---|---|
| id | BIGINT PK | |
| kaart_id | BIGINT | altijd op een kaart, dus ook op een project of lead |
| user_id | BIGINT | |
| start_op | DATETIME | UTC |
| eind_op | DATETIME NULL | **NULL = de timer loopt nog** |
| minuten | INT NULL | berekend bij het stoppen, of ingevoerd bij handmatige invoer |
| omschrijving | VARCHAR(500) | verplicht bij het stoppen |
| factureerbaar | BOOL | standaard: aan, behalve bij contracturen (instelbaar) |
| bron | ENUM('timer','handmatig') | |
| gefactureerd_op | DATETIME NULL | voor de koppeling met een boekhoudpakket later |

**`mrw_activiteit`** — automatisch logboek (alleen toevoegen, nooit wijzigen)
| id | kaart_id | user_id NULL | actie VARCHAR(40) (`status_gewijzigd`, `tijd_geschreven`, `bijlage_toegevoegd`, `prioriteit_gezet`, …) | data JSON (oud/nieuw) | aangemaakt_op |

**`mrw_briefings`**
| id | datum DATE UNIQUE | inhoud_md LONGTEXT | samenvatting JSON (aantallen per prio) | aangemaakt_op |

**`mrw_lead_inzendingen`** — ruwe binnenkomst uit het scanformulier
| id | bron VARCHAR | payload JSON | kaart_id NULL | status ENUM('verwerkt','dubbel','fout') | ontvangen_op |

## 6. Borden en statussen

Kolommen zijn per bord aan te passen door een beheerder. Dit is de standaardindeling:

**Support** (type `ticket`)
| Kolom | De klant ziet | Eindstatus |
|---|---|:-:|
| Nieuw | Ontvangen | |
| Ingepland | Ingepland | |
| Bezig | In behandeling | |
| Wacht op klant | **Wacht op jou** | |
| Opgelost | Opgelost | ✅ |

**Projecten** (type `project`)
| Intake → Design → Bouw → Feedback klant → Live → Nazorg → Afgerond ✅ |

**Leads** (type `lead`)
| Nieuw binnen → Contact gelegd → Offerte verstuurd → Gewonnen ✅ / Verloren ✅ |

**Regels**
- Een kaart naar een eindstatus slepen zet `gesloten_op`. Terugslepen maakt hem weer leeg.
- In de kolom "Wacht op klant" wordt `wacht_op_klant_sinds` gezet. Reageert de klant, dan gaat het ticket automatisch terug naar "Ingepland" en krijgt het team een melding.
- Als een ticket 7 dagen op de klant wacht, krijgt de klant een herinnering. Na 14 dagen komt het in de briefing als voorstel om het ticket te sluiten.
- **Lead → Gewonnen:** er verschijnt een knop *"Omzetten naar project"*. Die maakt de klant aan (of koppelt een bestaande), maakt een projectkaart met `parent_id` naar de lead, neemt notities en bijlagen mee en verstuurt optioneel een uitnodiging voor het portaal.
- Een ticket kan aan een project hangen (`parent_id`). Dan tellen de uren ook mee in het project.

## 7. Ticketformulier per type

De klant kiest eerst het **type**. Daarna verschijnen de velden die bij dat type horen. Velden met een * zijn verplicht. Alles behalve titel en omschrijving komt in `kaarten.velden` (JSON).

**Algemeen (altijd):** Website* (keuzelijst van de eigen websites) · Titel* · Bijlagen (slepen, plakken met Ctrl+V of een bestand kiezen)

| Storing | Wijziging | Nieuw verzoek | Vraag |
|---|---|---|---|
| Op welke pagina (URL)* | Welke pagina (URL)* | Wat wil je bereiken?* | Je vraag* |
| Wat gebeurt er?* | Wat moet er veranderen?* | Waarom is dit belangrijk? | |
| Wat had je verwacht?* | Nieuwe tekst of beeld (veld + bijlage) | Gewenste deadline | |
| Sinds wanneer? | Gewenste deadline | Voorbeelden of inspiratie (links) | |
| Apparaat / browser (keuze + "weet ik niet") | | Budgetindicatie (optioneel) | |
| Hoeveel last heb je ervan?* (*niemand kan bestellen / contact opnemen* — *een deel werkt niet* — *het is cosmetisch*) | | | |

- Het veld **"Hoeveel last heb je ervan?"** is een betere maatstaf dan een urgentieknop: klanten vullen een concreet gevolg in, en dat is beter te beoordelen dan "spoed".
- Een screenshot is bij een storing niet verplicht, maar het formulier vraagt er wel om: *"Een screenshot helpt ons enorm."*
- Het formulier schrijft automatisch mee: browser, schermgrootte en de pagina waar de klant vandaan kwam.

## 8. Schermen

### Inloggen (`/inloggen`)
- Eigen pagina in de huisstijl. Je kunt kiezen voor een **magic link per e-mail** (standaard voor klanten) of voor wachtwoord + 2FA (verplicht voor het team).
- Wachtwoord vergeten, uitnodiging accepteren en wachtwoord instellen: allemaal op eigen routes in dezelfde stijl.

### Klantportaal (`/portaal`)
| Scherm | Inhoud |
|---|---|
| **Overzicht** | Open tickets met status, "Wacht op jou" bovenaan gemarkeerd, en de fase van eventuele projecten |
| **Nieuw ticket** | Het formulier uit §7 |
| **Ticket** | Gesprek met bijlagen, status, reageren, ticket sluiten als het opgelost is |
| **Archief** | Gesloten tickets, doorzoekbaar |
| **Mijn gegevens** | Contactpersonen (hoofdcontact kan collega's uitnodigen), e-mailvoorkeuren |
| **Uren** (optioneel per klant) | Contracturen deze maand: tegoed en verbruik |

### Teamomgeving (`/team`)
| Scherm | Inhoud |
|---|---|
| **Briefing** | De briefing van vandaag met de voorgestelde volgorde. Per kaart een knop "Prioriteit overnemen". |
| **Borden** | Leads / Projecten / Support als kanban. Filters: klant, toegewezen aan, label, prioriteit, deadline. Kaartjes tonen nummer, klant, prio-kleur, deadline, toegewezen personen en lopende timer. |
| **Kaart (zijpaneel)** | Omschrijving en velden · gesprek met de klant · interne notities · checklist · bijlagen · tijdregels · logboek · ticket- of projectgegevens |
| **Mijn werk** | Alles wat aan mij is toegewezen, gesorteerd op prioriteit en deadline |
| **Uren** | Week-overzicht van eigen uren, handmatig invoeren en corrigeren |
| **Rapportage** (beheerder) | Uren per klant / project / medewerker / periode; begroot tegenover besteed; contractverbruik; CSV-export |
| **Klanten** (beheerder) | Klantdossier: contacten, websites, contract, alle kaarten, totaal aantal uren |

**Altijd zichtbaar in de teamomgeving:** een balk met de lopende timer (kaart + verstreken tijd + stopknop).

### wp-admin
Alleen voor beheerders, voor plugin-instellingen, updates en noodherstel. Niet nodig voor het dagelijkse werk.

## 9. Tijdregistratie

**Timer**
- De start/stopknop staat op elke kaart, ook op het bord zelf.
- De **starttijd staat op de server** (`tijdregels.eind_op = NULL`). Sluit je je browser, wissel je van laptop naar telefoon of herlaad je de pagina, dan loopt de timer gewoon door.
- **Eén lopende timer per persoon.** Start je een nieuwe, dan stopt de vorige automatisch en vraagt het systeem om de omschrijving.
- Bij het stoppen is de omschrijving verplicht, en kies je of de tijd factureerbaar is.
- Loopt een timer langer dan 4 uur, dan krijg je een melding: *"Loopt je timer nog terecht?"* Timers die de vorige dag zijn blijven lopen, komen in de briefing.

**Handmatig invoeren:** datum, duur (of begin- en eindtijd), kaart, omschrijving. Corrigeren mag tot de regel gefactureerd is. Daarna kan alleen een beheerder er nog iets aan veranderen.

**Afronden:** opslaan gebeurt altijd in exacte minuten. Afronden (bijv. per 15 minuten naar boven) gebeurt pas in het overzicht en de export, zodat de ruwe data klopt.

**Budgetten en contracten**
- Project: `uren_begroot` tegenover de som van tijdregels op het project en de tickets eronder. Bij 80% en bij 100% krijgen de beheerder en de toegewezen personen een melding.
- Contract: verbruik per kalendermaand tegenover `uren_per_maand`. Wat boven het tegoed uitkomt, wordt als factureerbaar gemarkeerd.

## 10. Documentatie en communicatie

| Soort | Wie ziet het | Waar |
|---|---|---|
| **Bericht aan de klant** | Klant + team | Gesprek op de kaart, de klant krijgt een e-mail |
| **Interne notitie** | Alleen het team | Zelfde tijdlijn, duidelijk anders gekleurd ("Intern") |
| **Logboek** | Team | Automatisch: statuswijzigingen, tijd, bijlagen, prioriteit |
| **Klantdossier** | Team | `klanten.notities_intern` + per website `websites.notities_intern` |
| **Checklist** | Team | Op de kaart, voor projectstappen of een opleverlijst |

- Bij het schrijven van een bericht staat de schakelaar **intern / naar klant** standaard op **intern**. Naar de klant sturen is dus altijd een bewuste keuze.
- De zichtbaarheid wordt server-side afgedwongen: de API geeft interne berichten en bijlagen nooit terug aan een klantgebruiker.
- Een bericht mag tot 15 minuten na het versturen nog bewerkt worden. Daarna komen wijzigingen in het logboek.

## 11. Leads uit het scanformulier

```
Website (scanformulier)  ──POST + HMAC──>  portaal.mrwebdesign.nl/api/mrw/v1/leads/inbound
                                             │
                                             ├─ handtekening controleren (gedeeld geheim)
                                             ├─ ruwe payload opslaan in mrw_lead_inzendingen
                                             ├─ dubbele inzending? (zelfde e-mail + URL binnen 24 uur) → markeren, niet opnieuw aanmaken
                                             └─ leadkaart in "Nieuw binnen" + melding aan het team
```

- **Aansluiten op het formulier:** afhankelijk van de formulierenplugin via de eigen webhook-functie (Gravity Forms Webhooks, WPForms Webhooks, Fluent Forms Webhook) of met een klein stukje code op de hoofdsite dat bij het inzenden `wp_remote_post` aanroept. *Zie open vraag 1.*
- **Op de leadkaart:** naam, bedrijf, e-mail, telefoon, URL van de gescande site, uitslag van de scan (als die in de payload meekomt), bron/UTM en de ruwe inzending als bijlage.
- De velden worden instelbaar gekoppeld: formulierveld → kaartveld. Komt er een veld bij op het formulier, dan hoeft er geen nieuwe code geschreven te worden.

## 12. Ochtendbriefing van 05:00

### Hoe het werkt
1. Een **geplande taak in Claude Code** start elke dag om 05:00 (Europe/Amsterdam) een nieuwe sessie.
2. Die sessie haalt via de REST API (als `mrw_briefing`) alle open kaarten op, met velden, berichten, uren en de contracten erbij.
3. Elk open ticket wordt beoordeeld volgens het kader hieronder. Het resultaat wordt teruggeschreven naar `ai_prioriteit`, `ai_toelichting` en `ai_beoordeeld_op`.
4. De briefing wordt opgeslagen in `mrw_briefings` (zichtbaar op `/team/briefing`) en per e-mail verstuurd.
5. **Het team beslist.** De definitieve `prioriteit` verandert alleen als iemand op "overnemen" klikt of de prioriteit zelf aanpast.

**Benodigd bij de inrichting:** de host `portaal.mrwebdesign.nl` toegestaan in het netwerk van de cloud-omgeving, het applicatiewachtwoord als netwerkgeheim (nooit in de code of de repo), en een e-mailkanaal (Gmail-connector of de mailfunctie van het portaal zelf).

### Beoordelingskader

| Prio | Criterium | Voorbeelden |
|---|---|---|
| **P1 — vandaag eerst** | Site offline, beveiligingsprobleem, omzet of leads stoppen | Checkout kapot, contactformulier verstuurt niets, site gehackt, SSL verlopen |
| **P2 — vandaag** | Belangrijke functie stuk voor een deel van de bezoekers, of een harde deadline binnen 48 uur | Mobiel menu werkt niet, actiepagina moet morgen live |
| **P3 — deze week** | Wijzigingen met zakelijke impact of een deadline binnen 7 dagen | Nieuwe teksten, extra pagina, kleine functie |
| **P4 — backlog** | Wensen, cosmetisch, geen deadline | Kleur van een knop, ideeën voor later |

**Wat het verder bijstelt (maximaal één stap omhoog of omlaag):**
- ↑ Contract met een kortere reactietijd (`prioriteitsgewicht`), of de reactietermijn dreigt verstreken te raken
- ↑ Ligt het ticket al lang (P4 > 30 dagen, P3 > 10 dagen), dan voorkomt dit dat kleine dingen eeuwig blijven liggen
- ↓ Het ticket wacht op de klant: telt niet mee in het dagplan, wel in de lijst "openstaand bij klant"
- Wat de klant als urgentie aangaf (`klant_urgentie`) telt mee als signaal, maar beslist niet. Het beoordeelde gevolg ("Hoeveel last heb je ervan?") weegt zwaarder.

### Wat er in de briefing staat
```
Goedemorgen — briefing maandag 15 december

VANDAAG IN DEZE VOLGORDE (± 6,5 uur ingepland)
1. [P1] T-1042 — Bakkerij Jansen — Bestellingen komen niet binnen       ~1 u
   Wat: sinds zaterdag geen orderbevestigingen; klant ziet wel betalingen in Mollie.
   Waarschijnlijke oorzaak: SMTP-instellingen of de webhook van de betaalprovider.
   Aanpak: 1) mail-log controleren  2) webhook-URL in Mollie testen  3) ...
   Nog vragen aan klant: —
2. [P2] ...

PROJECTEN
- P-0087 Kapsalon Noor — deadline vrijdag, staat nog in "Bouw", 82% van het budget verbruikt
LEADS
- 3 nieuwe scans sinds gisteren, 1 offerte al 9 dagen zonder reactie (L-0311)
OPENSTAAND BIJ KLANTEN
- T-1031 wacht 14 dagen → voorstel: sluiten
UREN GISTEREN
- Medewerker A 6:10 · Medewerker B 7:45 · timer van medewerker C liep de hele nacht door (T-1036) → corrigeren
```

## 13. REST API

De REST-prefix wordt veranderd van `/wp-json` in **`/api`** (filter `rest_url_prefix`). De namespace is `mrw/v1`. Inloggen gaat met de cookie + nonce voor de schermen, en met een applicatiewachtwoord voor de briefing-gebruiker. De standaardendpoints van WordPress (`/wp/v2/users` enz.) zijn afgesloten voor iedereen die niet ingelogd is.

| Methode | Endpoint | Rol | Doel |
|---|---|---|---|
| GET | `/kaarten?type=&bord=&kolom=&klant=&open=1` | team, briefing | lijst (gefilterd) |
| GET | `/kaarten/{id}` | klant (eigen), team, briefing | details (klant: zonder interne delen) |
| POST | `/tickets` | klant, team | ticket aanmaken |
| POST | `/kaarten` | team | lead of project aanmaken |
| PATCH | `/kaarten/{id}` | team | velden bewerken |
| POST | `/kaarten/{id}/verplaats` | team | `{kolom_id, voor_id, na_id}` → nieuwe volgorde |
| POST | `/kaarten/{id}/omzetten` | team | lead → project + klant |
| PUT | `/kaarten/{id}/beoordeling` | briefing, beheerder | `ai_prioriteit`, `ai_toelichting` |
| GET/POST | `/kaarten/{id}/berichten` | klant (eigen, alleen `klant`), team | gesprek en notities |
| POST | `/kaarten/{id}/bijlagen` | klant (eigen), team | uploaden (multipart) |
| GET | `/bijlagen/{id}` | eigenaar of team | bestand ophalen met rechtencontrole |
| POST | `/timer/start` | team | `{kaart_id}` — stopt een eventuele lopende timer |
| POST | `/timer/stop` | team | `{omschrijving, factureerbaar}` |
| GET | `/timer` | team | lopende timer van mij |
| GET/POST/PATCH/DELETE | `/tijdregels` | team | handmatige invoer en correcties |
| GET | `/rapportage/uren?groep=klant\|project\|user&van=&tot=` | beheerder, briefing | overzichten |
| GET | `/briefing/context` | briefing | alles wat de briefing nodig heeft in één aanroep |
| POST | `/briefings` | briefing | briefing opslaan (+ optioneel mailen) |
| POST | `/leads/inbound` | HMAC | webhook van het scanformulier |

## 14. Meldingen

Alle e-mails gaan via een betrouwbare SMTP-dienst (bijv. Postmark of Mailgun) met SPF, DKIM en DMARC op `mrwebdesign.nl`, met eigen sjablonen in de huisstijl.

| Gebeurtenis | Naar |
|---|---|
| Nieuw ticket | Team (bij een **storing** met "niemand kan bestellen/contact opnemen": direct, met een opvallend onderwerp) |
| Reactie van het team (zichtbaarheid `klant`) | Contactpersonen van de klant |
| Reactie van de klant | Toegewezen personen, anders het team |
| Status → "Wacht op jou" / "Opgelost" | Klant |
| Herinnering: wacht 7 dagen op de klant | Klant |
| Nieuwe lead | Team |
| Budget 80% / 100% | Beheerder + toegewezen personen |
| Timer loopt > 4 uur | Eigenaar van de timer |
| Briefing | Eigenaar (en wie dat verder wil) om 05:00 |

Een klant kan via een link in elke e-mail **antwoorden op het ticket** (fase 2+: binnenkomende e-mail verwerken). In de MVP staat in de mail een knop naar het portaal.

## 15. Beveiliging

**Toegang**
- 2FA verplicht voor medewerkers en beheerders. Magic links zijn 15 minuten geldig en maar één keer te gebruiken.
- Een limiet op inlogpogingen per IP en per account, ook voor magic-linkaanvragen.
- Sessies van klanten verlopen na 30 dagen, die van het team na 12 uur zonder activiteit.

**Data van klanten**
- Elke repository-methode krijgt de huidige gebruiker mee. `Services/Rechten` filtert op `klant_id` en zichtbaarheid. Er komen tests die specifiek controleren of klant A geen kaart, bericht of bijlage van klant B kan ophalen.
- Alle queries via `$wpdb->prepare`. Invoer wordt opgeschoond (`wp_kses` met een beperkte lijst toegestane tags voor berichten).
- Nonces en capability-checks op elk endpoint dat iets wijzigt.

**Bijlagen**
- Opslag **buiten de webroot** als de hosting dat toestaat. Anders in `uploads/mrw-private/` met een blokkade via `.htaccess` én Nginx.
- Bestanden krijgen een willekeurige naam op schijf en worden alleen via `/api/mrw/v1/bijlagen/{id}` geleverd, na een rechtencontrole.
- Toegestaan: png, jpg, webp, gif, pdf, docx, xlsx, txt, mp4/webm (schermopnames). Maximaal 25 MB per bestand. Het MIME-type wordt gecontroleerd op de inhoud, niet alleen op de extensie. SVG en uitvoerbare bestanden worden geweigerd.
- Geen voorbeeldweergave van office-bestanden in de browser, alleen downloaden.

**Platform**
- Losse installatie, eigen database-gebruiker, geen multisite met de hoofdsite.
- Weinig plugins: SMTP, 2FA en back-up (of hostingback-ups). Verder alles in de eigen plugin.
- Automatische updates van de WordPress-kern (beveiligingsreleases) en een staging-omgeving voor plugin- en thema-updates.
- Dagelijkse back-ups van de database en de privé-bestanden, minstens 30 dagen bewaard en buiten de server opgeslagen. Elk kwartaal een hersteltest.
- XML-RPC uit. Bestanden bewerken in het dashboard uit (`DISALLOW_FILE_EDIT`). Debug uit in productie.
- AVG: verwerkersovereenkomst met de hosting en de SMTP-dienst, een bewaartermijn voor gesloten tickets en bijlagen (voorstel: 2 jaar), en de mogelijkheid om alle gegevens van een klant te exporteren of te verwijderen.

**De briefing**
- Eigen gebruiker met minimale rechten (§4). Het applicatiewachtwoord is op elk moment in te trekken.
- Tickettekst geldt als onbetrouwbare invoer. De briefing-sessie kan niets naar klanten sturen en niets verwijderen. De gevolgen van een kwaadaardig ticket blijven daardoor beperkt tot een verkeerd prioriteitsvoorstel, en dat ziet het team.

## 16. White-label: niet herkenbaar als WordPress

| Wat | Hoe |
|---|---|
| Inloggen | `/inloggen`, `/wachtwoord-vergeten`, `/uitnodiging/{token}`. `wp-login.php` en `/wp-admin` sturen niet-beheerders door naar `/inloggen`. |
| Admin-balk | Uit voor iedereen behalve beheerders |
| API-pad | `/wp-json` → `/api` |
| HTML-head | Geen `generator`-meta, geen RSD/wlwmanifest/shortlink, geen versienummers achter CSS/JS (eigen bestandshash in plaats daarvan) |
| Emoji/embeds | Scripts van WordPress zelf uitgeschakeld |
| Assets | Thema- en pluginbestanden gebundeld onder `/assets/`. Paden met `wp-content` zie je zo min mogelijk. |
| E-mails | Eigen sjablonen. Afzender `support@mrwebdesign.nl`. Geen standaardmails van WordPress (nieuwe gebruiker, wachtwoord gewijzigd, enz.). |
| Foutpagina's | Eigen 404 en 403, en een onderhoudspagina in de huisstijl |
| Zoekmachines | `noindex` op het hele portaal, alleen `/inloggen` mag eventueel geïndexeerd worden |

*Wie echt gaat graven kan waarschijnlijk nog ontdekken dat het WordPress is. Het doel is dat een klant het in normaal gebruik nergens ziet.*

## 17. Techniek en hosting

- **PHP 8.2+**, MySQL 8 / MariaDB 10.6+ (nodig voor de JSON-kolommen), WordPress 6.7+
- **Code:** PSR-4 autoload via Composer, WordPress Coding Standards, PHPStan level 6, PHPUnit
- **Frontend:** Alpine.js + SortableJS, eigen CSS (of Tailwind met een kleine build). Geen jQuery-afhankelijkheden.
- **Hosting:** Nederlandse of EU-hosting met SSH, staging, dagelijkse back-ups en de mogelijkheid voor opslag buiten de webroot
- **Echte cron:** `DISABLE_WP_CRON` + een cronjob op de server elke 5 minuten (voor herinneringen, timers en het opschonen van magic links)
- **Versiebeheer:** plugin en thema in Git, uitrollen via de staging-omgeving
- **Migraties:** de database-versie staat in een optie, en `Schema.php` voert bij updates incrementele migraties uit

## 18. Fasering

### Fase 1 — Klantportaal en support (MVP)
- Losse installatie, rollen, white-label, eigen inlogscherm met magic link en 2FA
- Klanten, contactpersonen, websites, contracten (beheer)
- Ticketformulier per type, privé-bijlagen, gesprek met interne notities
- Supportbord (kanban) met slepen, toewijzen, labels en prioriteit
- **Timer en handmatige tijdregels op tickets**, eenvoudig urenoverzicht
- E-mailmeldingen (uitgaand)
- **Klaar als:** een klant zelf een storing met screenshot kan melden, het team het ticket afhandelt en tijd schrijft, en de klant per mail op de hoogte blijft. Een test bewijst dat klant A niets van klant B kan zien.

### Fase 2 — Ochtendbriefing
- Briefing-gebruiker, `/briefing/context`, `/kaarten/{id}/beoordeling`, `/briefings`
- Geplande taak om 05:00, briefingscherm in `/team`, briefing per e-mail
- Eerst 2 weken "schaduwdraaien": alleen voorstellen, en vergelijken met de eigen inschatting om het kader bij te stellen
- **Klaar als:** er elke werkdag om 05:00 een briefing klaarstaat en het team de voorstellen met één klik overneemt.

### Fase 3 — Projecten en documentatie
- Projectbord, checklists, tickets onder een project, projectfase zichtbaar voor de klant
- Begrote tegenover bestede uren met meldingen, contractverbruik per maand
- Klantdossier en logboek op elke kaart, uitgebreide rapportage + CSV-export
- **Klaar als:** een project van intake tot oplevering op het bord loopt, met alle uren en notities.

### Fase 4 — Leads
- Leadbord, webhook-endpoint met HMAC, instelbare veldkoppeling, controle op dubbele inzendingen
- Lead omzetten naar klant + project
- Leads en offertes in de briefing
- **Klaar als:** een scan op de website binnen een minuut als kaart op het leadbord staat.

### Later
- Antwoorden per e-mail verwerken (reply-to op het ticket)
- Uren doorzetten naar een boekhoudpakket
- Slimme intake: direct na het indienen vragen om ontbrekende informatie
- Monitoring van klantsites (uptime/SSL) die automatisch een P1-ticket aanmaakt

## 19. Open vragen en aannames

| # | Vraag | Aanname tot er antwoord is |
|---|---|---|
| 1 | Hoe heet de site met het scanformulier precies (in het gesprek stond "mislezen.nl") en met welke formulierenplugin draait die? | Een WordPress-site met een formulierenplugin die webhooks ondersteunt |
| 2 | Moeten uren later naar een boekhoudpakket (Moneybird, e-Boekhouden, …)? | Eerst CSV-export, het veld `gefactureerd_op` staat al klaar |
| 3 | Waar moet de briefing komen? | Allebei: als scherm in `/team` én per e-mail |
| 4 | Hebben klanten meerdere websites? | Ja, daarom een eigen tabel `websites` |
| 5 | Zijn er verschillende onderhoudspakketten met andere reactietijden? | Ja, via `contracten.reactietijd_uren` en `prioriteitsgewicht` |
| 6 | Mag een klant de bestede uren zien? | Standaard uit, per klant aan te zetten |
| 7 | Met hoeveel mensen werkt het team in het systeem? | 2–5 medewerkers |
| 8 | Welke hosting? | EU-hosting met SSH en staging (eigen voorkeur van Mr. Webdesign) |
| 9 | Wie ontvangen de directe P1-meldingen buiten kantoortijd? | Alleen per e-mail, geen sms of piket |

# Head-Boards: ronde 1, overdracht

Klant: 2Escape / Head-Boards (www.head-boards.nl, Shopify-winkel `hoofdbord.myshopify.com`).
Portaalproject: P-0002 "Website Head Boards". Gerelateerde tickets: T-1014, T-1020.

## Belangrijke ID's

| Wat | Waarde |
|---|---|
| Werkthema (niet live) | `gid://shopify/OnlineStoreTheme/210031935831` "Dawn \| WORKING \| 19-11-26" |
| Live thema (niet aanraken) | `gid://shopify/OnlineStoreTheme/129685520633` "Impulse (v5.2.0)" |
| Blog Projecten | `gid://shopify/Blog/132706271575`, handle `projecten`, template `blog.projecten.json` |
| Pagina Influencers (was Ambassadeurs) | `gid://shopify/Page/101512085753`, handle `influencers`, template-suffix `ambassadeurs`; redirect `UrlRedirect/1141339881815` |
| Pagina Projecten (oud, productslider) | `gid://shopify/Page/102835814649`, handle `projecten`, template `afgeronde-projecten` |
| Pagina Partners | `gid://shopify/Page/172051792215`, template `informatie-hoofdkussens` |
| Collectie met oude projecten (producten) | handle `projecten`, 55 producten (34 actief, 20 concept, 1 gearchiveerd) |
| Preview | `https://hoofdbord.myshopify.com/<pad>?preview_theme_id=210031935831` (werkt anoniem met curl als je cookies bewaart) |

## Hoe een project werkt (nieuw systeem)

Project = blogpost in blog **Projecten**. Uitgelichte afbeelding is verplicht (zonder afbeelding komt een project niet in de sliders).
Tags bepalen waar een project verschijnt: `Slaapkamers`, `Hotelsuites`, `Eetkamerbanken`, `Hoofdborden`, `Bedden`, `Matrassen`.
Extra blokken op de projectpagina komen uit metafields `custom.highlights_*`, `custom.materialen_*`, `custom.conclusie_*` (15 definities, aangemaakt en vastgepind).

## Ronde 1: feedback van de klant

1. Blogoverzicht (`/blogs/blogs`): filtertabs "Stoelen, Nachtkastjes" passen niet en geven een 404 (`/blogs/blogs/tagged/stoelen`). Ook de breadcrumb klopt niet ("Home · Shop · Meubilair").
2. Partnerpagina > "Get inspired" > `/pages/projecten` toont oude projecten als **producten** (template `product.projecten` = winkelpagina met prijs/koopknop). Moet naar het projecttemplate.
3. Influencerspagina staat op `/pages/ambassadeurs`, moet `/pages/influencers` worden.
4. (Later) "Bekijken" in de projectslider gaat naar het overzicht in plaats van naar het losse project.

Gekozen aanpak (akkoord klant): 34 actieve oude projecten omzetten naar blogposts, tabs uit, influencers-handle wijzigen met redirect.

## Status

### Klaar en gecontroleerd
- [x] 15 metafield-definities voor blogposts (`custom.highlights_*`, `materialen_*`, `conclusie_*`).
- [x] **23 van 34** projecten aangemaakt als blogpost in Projecten (gecontroleerd: alle 23 handles staan op de preview van `/blogs/projecten`, geen dubbele).
  Testpost `landelijke-villa-in-laren-jongenskamer` volledig gecontroleerd: tekst, tabel, 12 highlight-foto's, geen koopknop.
- [x] **Laatste 11 projecten aangemaakt** (20-12-2026). Eerst gecontroleerd: blog had 23 posts, geen van de 11 handles bestond. Eén `articleCreate`-mutation, 0 userErrors. Nieuwe ID's: `gid://shopify/Article/677803295063` t/m `677803622743`.
  Getest op de preview van het werkthema (`www.head-boards.nl/...?preview_theme_id=210031935831`, bevestigd via `Shopify.theme.id`):
  - Alle 11 URL's `/blogs/projecten/<handle>` geven 200, geen koopknop/productformulier in de HTML.
  - Overzicht `/blogs/projecten` pagina 1-6: **34 unieke projectlinks**, geen dubbele.
  - Klikpad (Playwright, desktop + mobiel): eerste kaart op het overzicht -> `/blogs/projecten/van-der-valk`, projecttemplate (breadcrumb Home · Projecten · Van der Valk), 0 koopknoppen.
  - Screenshots desktop + mobiel in `screenshots-ronde-1/` (overzicht, Van der Valk, Stadsvilla Amsterdam).
  - Kanttekening: `cdn.shopify.com` is in deze sandbox geblokkeerd voor de browser, dus niet elke foto in de screenshots is betrouwbaar. De bodytekst en kaarten onder de vouw verschijnen pas bij scrollen (animatie); met scrollen zijn alle 9 kaarten zichtbaar. Even met het oog nalopen of de bodytekst op de projectpagina goed leesbaar wordt na scrollen: **niet geverifieerd**.

### Ronde 1 afgerond (sessie 2, 20-12-2026), getest op de preview

Alle Shopify-writes en thema-wijzigingen zijn gedaan. **Niets gepubliceerd**, live Impulse-thema en oude projectproducten niet aangeraakt.

**Wijzigingen**
| Wat | Hoe | Bewijs |
|---|---|---|
| Blog Projecten: 34 posts, geen dubbele | query | `articlesCount` 34, 34 unieke handles, alle gepubliceerd |
| Menu `concept-hoofdmenu` "Onze projecten" -> `/blogs/projecten` | `menuUpdate` (alle 37 items meegestuurd, alleen dit item gewijzigd) | 0 userErrors, url `/blogs/projecten` |
| Menu `concept-footer-head-boards` "Onze projecten" -> `/blogs/projecten` | `menuUpdate` (11 items) | 0 userErrors |
| Pagina `ambassadeurs` -> handle `influencers`, titel "Influencers" | `pageUpdate` Page/101512085753 | 0 userErrors. `templateSuffix` bewust `ambassadeurs` gelaten: vollediger template (slider met `source_blog`) en het live Impulse-thema blijft de pagina zo renderen |
| Redirect `/pages/ambassadeurs` -> `/pages/influencers` | `urlRedirectCreate` | `gid://shopify/UrlRedirect/1141339881815` |
| Footer-link Influencers | menu-item verwijst via resourceId naar de pagina | footer toont `/pages/influencers` |
| Werkthema commit `8faf414021185bd7c6614ebe4c2ed2996166841c` (23 bestanden) | `theme_bash` + `theme_commit` | `blog.json`: `show_tabs` false, crumbs Home > Blog (Shop/Meubilair weg). `blog.projecten.json`: tabs "Slaapkamers, Hotelsuites, Eetkamerbanken". 83x `shopify://pages/projecten` -> `shopify://blogs/projecten` (header-group + 20 templates, 0 over). `source_blog: projecten` op slider van page.Hoofdborden/Hotelsuites/Slaapkamer/bedden/matrassen/samenwerken/eetkamerb |

**Tests (preview `www.head-boards.nl/<pad>?preview_theme_id=210031935831`, `Shopify.theme.id` = 210031935831 bevestigd)**
Scripts en ruwe uitkomsten: `tests-ronde-1/` (`check.py`, `click.js`, `hdr3.js`, `linkcheck.json`, `click-results.json`).

1. *Blogoverzicht* (nulmeting: tabs naar `tagged/stoelen` = 404, crumbs met Shop/Meubilair): nu 0 `/tagged/`-links, breadcrumb `["Home","Blog"]`, desktop + mobiel. **Geslaagd.** Screenshots `blog-overzicht-na-*.jpg`.
2. *Eetkamerbanken-tab* (nulmeting: alleen slaapkamers/hotelsuites): tabs Slaapkamers, Hotelsuites, Eetkamerbanken; klik -> `/blogs/projecten/tagged/eetkamerbanken` met 3 projecten (Villa Nuenen bar, Herenhuis Amsterdam entreebank + eetkamer). **Geslaagd** (desktop + mobiel). Screenshots `projecten-eetkamerbanken-*.jpg`.
3. *Get inspired / Onze projecten / Bekijk projecten* (nulmeting: partners 4x, hoofdkussens 3x, home 5x `/pages/projecten`): op alle 16 geteste pagina's **0x** `/pages/projecten`. Klik "Get inspired" op `/pages/partners` -> `/blogs/projecten`, 0 koopformulieren (desktop + mobiel). Header mega-menu Over ons > "Onze projecten" (hover + klik, desktop) -> `/blogs/projecten`. Mobiel menu-drawer: href `/blogs/projecten` gecontroleerd, niet aangeklikt. Footer "Onze projecten" -> `/blogs/projecten`. **Geslaagd.**
4. *Slider "Bekijken"*: op `/`, hoofdborden, eetkamerbanken, slaapkamer, samenwerken, hotellerie, influencers, onze-werkwijze linken alle slides naar `/blogs/projecten/<handle>`; eerste slide aangeklikt -> projecttemplate (breadcrumb Home · Projecten), 0 koopformulieren, desktop + mobiel. **Geslaagd.**
   **Niet opgelost: `/pages/bedden` en `/pages/matrassen`.** De slider filtert daar op tag `Bedden` resp. `Matrassen`; geen enkel project heeft die tag, dus de slider valt terug op 4 handmatige slides die naar `/pages/hotellerie`, `/pages/slaapkamer` enz. linken. Keuze nodig (zie onder).
   Let op: de 7 templates uit de oude lijst (page.Hoofdborden, Hotelsuites, Slaapkamer, bedden, matrassen, samenwerken, eetkamerb) zijn aan **geen enkele pagina** gekoppeld. De echte pagina's gebruiken maatwerk-hoofdborden, original-bedden, yachtmatrassen, eetkamerbanken, full-width, designers, hotellerie; die hadden `source_blog: projecten` al. De wijziging is onschadelijk, maar had geen zichtbaar effect.
5. *Influencers*: preview + live: `/pages/influencers` 200, titel/H1 "Influencers"; `/pages/ambassadeurs` -> **301** -> `/pages/influencers` (live, Impulse 129685520633, ook gecontroleerd). Footer-link `/pages/influencers`. **Geslaagd.**
6. *Interne links* op 16 pagina's (blogs/blogs, blogs/projecten, tagged/eetkamerbanken, home, partners, welk-hoofdkussen-past-bij-mij, influencers, ambassadeurs, hoofdborden, bedden, matrassen, eetkamerbanken, slaapkamer, samenwerken, hotellerie, onze-werkwijze): alle pagina's 200, alle links 200 behalve
   - 4x **404** in de concept-footer, al bestaand: `/pages/betaling`, `/pages/cookiebeleid`, `/pages/duurzaamheid`, `/pages/slaapgarantie` (pagina's staan op concept/niet gepubliceerd).
   - account-link 302 naar Shopify-login (bedoeld).
7. *Screenshots* desktop + mobiel van alle geraakte pagina's in `screenshots-ronde-1/` (`*-desktop.jpg`, `*-mobiel.jpg`), nagelopen.
   Beperking sandbox: `cdn.jsdelivr.net` (Swiper) en `cdn.shopify.com` zijn voor de browser geblokkeerd, dus in die screenshots staat de projectslider als verticale lijst. Controle met Shopify's eigen render (`theme_screenshot`) van `/pages/influencers`: carrousel correct op desktop + mobiel (`influencers-shopify-render-*.webp`). Carrousel-weergave op de overige pagina's: **niet geverifieerd** (links wel).
   In full-page screenshots ontbreekt het linker headermenu (artefact van scrollen; zichtbaar in `header-menu-over-ons-desktop.jpg`).

### Nog te doen / beslissen
- [ ] **Bedden/Matrassen-slider**: kies (a) relevante projecten de tag `Bedden`/`Matrassen` geven, of (b) het tagfilter op die twee sliders leegmaken zodat alle projecten tonen, of (c) een andere tag (bv. `Hoofdborden`).
- [ ] 4 concept-footerlinks naar ongepubliceerde pagina's (betaling, cookiebeleid, duurzaamheid, slaapgarantie): publiceren of uit het menu halen vóór livegang.
- [ ] Na akkoord klant: oude projectproducten verbergen (niet verwijderen).
- [ ] Publiceren van het werkthema: alleen na akkoord.

### Aandachtspunten voor de klant
- 8 projecten hadden geen tekst in het oude systeem (o.a. 3x Teteringen); die tonen alleen foto's.
- Shopify sorteert tags alfabetisch, dus de chip op de homepage-slider toont "Hoofdborden" bij slaapkamerprojecten.
- De nieuwe blogposts zijn gepubliceerd en via de blog-URL ook op de huidige live site bereikbaar (nergens gelinkt).
- 20 concept-projecten en 1 gearchiveerd project zijn bewust niet omgezet.
- Herenhuis Amsterdam Entreebank en Eetkamer hebben dezelfde uitgelichte foto (valt op in de Eetkamerbanken-tab).
- `/pages/influencers` gebruikt nog template-suffix `ambassadeurs`; het werkthema heeft ook een `page.influencers.json` (zonder slider-blog). Kan later opgeruimd worden.

## Ronde 2: nieuwe punten van de klant

_Nog geen nieuwe punten ontvangen in de sessie van 20-12-2026._

## Bestanden
- `migratie/resterende-11-projecten.json`: variabelen voor de laatste 11 `articleCreate`-calls.
- `migratie/alle-34-projecten.json`: alle 34 omgezette projecten (referentie).
- `screenshots-ronde-1/`: screenshots desktop + mobiel van de preview (20-12-2026): `*-voor-*` = nulmeting, de rest = na de fixes.
- `tests-ronde-1/`: linkchecker, Playwright-klikpaden en ruwe resultaten.
- `migratie/build.py`: script dat de producttekst opschoont (levertijd, verzendinfo, staaltjes-/offerte-CTA's weg) en de posts opbouwt.

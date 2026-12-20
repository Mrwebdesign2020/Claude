# Head-Boards: ronde 1, overdracht

Klant: 2Escape / Head-Boards (www.head-boards.nl, Shopify-winkel `hoofdbord.myshopify.com`).
Portaalproject: P-0002 "Website Head Boards". Gerelateerde tickets: T-1014, T-1020.

## Belangrijke ID's

| Wat | Waarde |
|---|---|
| Werkthema (niet live) | `gid://shopify/OnlineStoreTheme/210031935831` "Dawn \| WORKING \| 19-11-26" |
| Live thema (niet aanraken) | `gid://shopify/OnlineStoreTheme/129685520633` "Impulse (v5.2.0)" |
| Blog Projecten | `gid://shopify/Blog/132706271575`, handle `projecten`, template `blog.projecten.json` |
| Pagina Ambassadeurs (wordt Influencers) | `gid://shopify/Page/101512085753`, handle `ambassadeurs` |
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

### Tussenstand sessie 2 (20-12-2026): alle Shopify-writes gedaan, testen loopt

- Controle blog Projecten: `articlesCount` = **34**, 34 unieke handles, alle gepubliceerd.
- `menuUpdate` concept-hoofdmenu (37 items, ongewijzigd behalve) "Onze projecten" -> BLOG `projecten` (`/blogs/projecten`). 0 userErrors.
- `menuUpdate` concept-footer-head-boards (11 items): "Onze projecten" -> `/blogs/projecten`. Influencers-item verwijst via resourceId naar de pagina en volgt de nieuwe handle. 0 userErrors.
- `pageUpdate` Page/101512085753: handle `influencers`, titel `Influencers`, templateSuffix bewust **ambassadeurs** gelaten (vollediger template, en het live Impulse-thema blijft de pagina zo renderen). 0 userErrors.
- `urlRedirectCreate` `/pages/ambassadeurs` -> `/pages/influencers`: `gid://shopify/UrlRedirect/1141339881815`.
- Werkthema commit `8faf414021185bd7c6614ebe4c2ed2996166841c` (23 bestanden): blog.json tabs uit + crumbs Home > Blog; blog.projecten.json tabs + Eetkamerbanken; 83x `shopify://pages/projecten` -> `shopify://blogs/projecten` (header-group + 20 templates, 0 over); `source_blog: projecten` op slider van Hoofdborden, Hotelsuites, Slaapkamer, bedden, matrassen, samenwerken, eetkamerb. Niets gepubliceerd.

### Nog te doen (in deze volgorde)

> **Sessie 20-12-2026 gestopt** omdat de Shopify-connector na een herstart van de sessie wegviel (`theme_bash`, `theme_commit`, GraphQL niet meer beschikbaar). Er staan **geen half-af thema-edits** open: er is in deze sessie niets aan het thema gewijzigd of gecommit, alleen gelezen. Niets gepubliceerd, live Impulse-thema en oude projectproducten niet aangeraakt.
>
> Nulmeting van de open punten (preview werkthema, 20-12-2026), om na de fix tegen te testen:
> - `/blogs/blogs`: tabs linken naar `/blogs/blogs/tagged/stoelen` en `/nachtkastjes`; `tagged/stoelen` geeft **404**. Breadcrumb bevat nog "Shop" en "Meubilair". Zie `screenshots-ronde-1/blog-overzicht-voor-*.png`.
> - `/blogs/projecten`: alleen tabs `slaapkamers` en `hotelsuites`, geen Eetkamerbanken.
> - `/pages/partners`: 4x `href="/pages/projecten"`; `/pages/informatie-hoofdkussens`: 3x; homepage: 5x.
> - Live: `/pages/ambassadeurs` 200, `/pages/influencers` 404.
>
> Gelezen in het werkthema (voor de volgende sessie): in `templates/blog.json` staan de crumbs `crumb_MbCBPU` (Shop) en `crumb_NznWyM` (Meubilair) die weg moeten, plus `show_tabs: true` / `tabs: "Stoelen, Nachtkastjes"`. In `templates/blog.projecten.json`: `tabs: "Slaapkamers, Hotelsuites"`. `shopify://pages/projecten` komt voor in `sections/header-group.json` (r. 55) en in 20 templates, waaronder `page.ambassadeurs.json` en `page.influencers.json` (4x elk) en `page.eetkamerbanken.json`. Die stonden niet in het oude lijstje, dus neem ze mee.
- [ ] `templates/blog.json` (werkthema): `show_tabs` uit en breadcrumbs naar "Home > Blog".
- [ ] `templates/blog.projecten.json`: tab `Eetkamerbanken` toevoegen aan `tabs` (nu "Slaapkamers, Hotelsuites").
- [ ] Links naar `/blogs/projecten` laten wijzen in plaats van `shopify://pages/projecten`:
  - "Get inspired" in `templates/page.partners.json` en `templates/page.informatie-hoofdkussens.json`.
  - Alle `button_link: "shopify://pages/projecten"` in templates (o.a. index, Hoofdborden, Hotelsuites, Slaapkamer, bedden, eetkamerb(anken), hotellerie, maatwerk-hoofdborden, matrassen, onze-werkwijze, original-bedden, samenwerken, designers, full-width, yachtmatrassen).
  - Menu-items "Onze projecten" in `concept-hoofdmenu` en `concept-footer-head-boards` (winkeldata, via `menuUpdate`, niet in het thema).
- [ ] `source_blog: "projecten"` zetten op de projectslider van: Hoofdborden, Hotelsuites, Slaapkamer, bedden, matrassen, samenwerken, eetkamerb. Daarna linkt "Bekijken" automatisch naar het losse project (punt 4).
- [ ] Influencers: pagina `ambassadeurs` handle naar `influencers`, titel "Influencers", redirect `/pages/ambassadeurs` naar `/pages/influencers` (`urlRedirectCreate`), footer-link in `concept-footer-head-boards` bijwerken. Let op: deze pagina staat ook live.
- [ ] Thema-wijzigingen committen (`theme_commit`) op het werkthema. **Niet publiceren** zonder akkoord.
- [ ] Testen volgens `CLAUDE.md` en per punt rapporteren.
- [ ] Na akkoord klant: oude projectproducten verbergen (niet verwijderen).

### Aandachtspunten voor de klant
- 8 projecten hadden geen tekst in het oude systeem (o.a. 3x Teteringen); die tonen alleen foto's.
- Shopify sorteert tags alfabetisch, dus de chip op de homepage-slider toont "Hoofdborden" bij slaapkamerprojecten.
- De nieuwe blogposts zijn gepubliceerd en via de blog-URL ook op de huidige live site bereikbaar (nergens gelinkt).
- 20 concept-projecten en 1 gearchiveerd project zijn bewust niet omgezet.

## Ronde 2: nieuwe punten van de klant

_Nog geen nieuwe punten ontvangen in de sessie van 20-12-2026._

## Bestanden
- `migratie/resterende-11-projecten.json`: variabelen voor de laatste 11 `articleCreate`-calls.
- `migratie/alle-34-projecten.json`: alle 34 omgezette projecten (referentie).
- `screenshots-ronde-1/`: screenshots desktop + mobiel van de preview (20-12-2026).
- `migratie/build.py`: script dat de producttekst opschoont (levertijd, verzendinfo, staaltjes-/offerte-CTA's weg) en de posts opbouwt.

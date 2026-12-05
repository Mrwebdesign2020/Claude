# Blogplan Mr. Webdesign: 5 artikelen voor livegang

Positionering: websites die aanvragen opleveren voor MKB-bedrijven met een hoge opdrachtwaarde
(kozijnen, bouw en installatie, beveiliging en facilitair, makelaars, zakelijke dienstverleners).
De blog trekt ondernemers aan die al zoeken naar het probleem dat wij oplossen, en stuurt ze door naar
de dienstpagina's en de gratis scan.

## Structuur (hub and spoke)

- Hub: `/blog/` (berichtenpagina, eigen template, intro + overzicht).
- Spokes: `/blog/<slug>/` (permalinkstructuur `/blog/%postname%/`; cases en sectorpagina's veranderen niet,
  die hebben `with_front => false` of zijn pagina's).
- Elk artikel linkt naar 3 tot 6 dienstpagina's (de "money pages") en naar minstens 1 ander artikel.
- Elke dienstpagina krijgt later een link terug vanaf het artikel dat erover gaat (fase 2).
- Oude URL's `/insights/`, `/articles/` en `/knowledge-base/` sturen voortaan door naar `/blog/`.

## Zoekwoorden en kannibalisatie

Dienstpagina's houden de commerciële zoekwoorden ("website laten maken", "website kozijnbedrijf",
"meer aanvragen via je website"). De blogs nemen de informatieve vragen eromheen, zodat ze elkaar niet beconcurreren.

| # | Artikel | Focus-keyphrase | Ondersteunende termen | Intentie | Linkt naar (money pages) |
|---|---|---|---|---|---|
| 1 | Wat kost een website laten maken in 2027? | wat kost een website laten maken | kosten website, website laten maken prijs, kosten per aanvraag | Commercieel onderzoek | website-laten-maken, hosting-en-onderhoud, webteksten, offerteformulier, kozijnbedrijven, gratis-scan |
| 2 | Waarom levert mijn website geen aanvragen op? | website levert geen aanvragen op | weinig aanvragen website, meer offerteaanvragen | Probleem | website-scan, offerteformulier, webteksten, hosting-en-onderhoud, reviews, aanvragen-opvolgen, google-bedrijfsprofiel |
| 3 | Google Bedrijfsprofiel optimaliseren | google bedrijfsprofiel optimaliseren | lokaal gevonden worden, google maps bovenaan, lokale seo | Informatief / how-to | google-bedrijfsprofiel, reviews, google-ads, bouw-en-installatie, kozijnbedrijven |
| 4 | Meer Google-reviews krijgen | meer google reviews krijgen | om review vragen, review vragen voorbeeld, google review link | How-to | reviews, aanvragen-opvolgen, google-bedrijfsprofiel |
| 5 | Leads kopen of eigen aanvragen? | leads kopen | werkspot alternatief, leadplatform kosten, offerteaanvragen vakman | Commercieel onderzoek | kozijnbedrijven, bouw-en-installatie, google-ads, website-laten-maken, google-bedrijfsprofiel |

## Artikeltemplate (de herhaalbare pSEO-laag)

Elk artikel volgt hetzelfde skelet. Zo kan de blog later met hetzelfde template opschalen (bijvoorbeeld per branche),
zonder dunne kopieën: elke variant moet eigen voorbeelden, cijfers of rekensommen hebben.

1. **Kort antwoord** (blok "Het korte antwoord"): 2 tot 4 zinnen die de zoekvraag meteen beantwoorden. Goed voor featured snippets en AI-antwoorden.
2. **Uitleg in H2-secties**, elk antwoord op een deelvraag die mensen echt stellen.
3. **Iets dat de concurrent niet heeft**: een rekenvoorbeeld, een checklist of voorbeeldteksten.
4. **Dienstblok** (`mw-callout`) halverwege: één zin plus link naar de passende dienstpagina.
5. **Veelgestelde vragen** (`.mw-faq` met Details-blokken): FAQPage-schema komt er automatisch bij.
6. **Afsluiter** met de gratis scan; daaronder de vaste CTA uit het template.

Technisch per artikel: SEO-titel ≤ 60 tekens, meta description 120 tot 155 tekens, focus-keyphrase, uitgelichte
afbeelding (1600×900, huisstijl), categorie, auteur Ilias (E-E-A-T), Article- en FAQPage-schema via Yoast.

## Regels voor claims

- Geen verzonnen statistieken. Alleen eigen feiten (400+ websites, sinds 2018, live binnen 30 dagen,
  scan binnen 1 werkdag, ontwerp zien vóór je betaalt, € 5.950 pakket kozijnbedrijven) of algemeen
  bekende marktindicaties, gemarkeerd als indicatie.
- Geen uitspraken over prijzen of voorwaarden van specifieke leadplatforms; rekenvoorbeelden met de
  eigen cijfers van de lezer.
- Reviews: volg de richtlijnen van Google (geen beloningen, niet alleen tevreden klanten vragen).

## Volgende ronde (na livegang)

- 2 artikelen per maand, afgestemd op de contentkalender.
- Sector-varianten van artikel 1 en 5 ("wat kost een website voor een installateur"), alleen met eigen voorbeelden per branche.
- Search Console na 6 tot 8 weken: artikelen met vertoningen maar lage CTR krijgen een nieuwe titel.

# Mockup-tool Mr. Webdesign

Maakt van een website-URL drie mockups in de huisstijl, in precies de formaten van de casepagina's:

| Bestand | Formaat | Inhoud | Plek op de casepagina |
|---|---|---|---|
| `<naam>-detail.webp` | 1600 × 1200 (4:3) | browservenster met de desktop-homepage, teal achtergrond | linker kolom |
| `<naam>-mobiel.webp` | 1600 × 1200 (4:3) | twee telefoons: bovenkant + een sectie verder, crème achtergrond | rechter kolom |
| `<naam>-banner.webp` | 2560 × 1440 (16:9) | browservenster met telefoon ervoor, donkere achtergrond | brede afbeelding onderaan |

## Gebruik

```bash
# Eén site
node mockup.js https://feskozijnen.nl/ --name fes-kozijnen --out output

# Alle cases uit cases.json
node mockup.js --batch cases.json --out output

# Alleen een paar cases opnieuw
node mockup.js --batch cases.json --only fes-kozijnen,pilloking --out output

# Eigen screenshots (site achter een login, offline, of een cookiewall die niet weg wil)
node mockup.js --from-shots desktop.png mobiel.png [mobiel2.png] --name slug --out output
```

Optioneel: `--theme teal|cream|dark` voor de achtergrond van de detail-mockup.

Desktop-screenshots zijn 1440 × 900 (2x), mobiel 390 × 844 (3x, iPhone 13). Bij `--from-shots` werkt het het best met dezelfde verhoudingen.

## Wat het script automatisch doet

- Cookiebanners wegklikken (ook als de pagina daarna herlaadt, zoals bij Cookiebot) en bekende banners, chatknoppen en de WP-adminbalk verbergen.
- Eén keer door de pagina scrollen, zodat lazy-loaded afbeeldingen geladen zijn.
- Animaties en fade-ins uitzetten, zodat niets half zichtbaar is.
- Wachten op fonts en afbeeldingen.
- Stoppen met een duidelijke foutmelding als een site offline is, een HTTP-fout geeft of (bijna) leeg is.

## Vereisten

- Node met Playwright en Chromium (`require('playwright')`).
- Python 3 met Pillow voor de omzetting naar WebP. Zonder Pillow blijven de bestanden PNG.

## Bekende beperkingen

- Draait niet op de SiteGround-hosting (daar is geen headless browser). Draai het lokaal of in een Claude-sessie.
- Kies voor de tweede telefoon de eerste sectie onder de hero. Staat daar een video, dan zie je een zwart vlak; maak dan zelf een screenshot en gebruik `--from-shots`.

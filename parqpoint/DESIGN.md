# Parq Point: huidige huisstijl

> Haalt de huisstijl uit de live site https://parqpoint.nl (geanalyseerd op 19-12-2026).
> Bron: WordPress 7.2 + Elementor 4.4.3 (Hello Elementor child theme). Tokens komen uit de Elementor Global Kit (`post-6.css`, kopie in `assets/elementor-kit-6.css`) en de CSS-variabelen van de site, gecontroleerd met computed styles in een headless browser.
> Screenshots: `screenshots/desktop-fold.png`, `screenshots/desktop-full.png`, `screenshots/mobile-fold.png`.

---

## 1. Visuele sfeer

Strak, rustig en vertrouwenwekkend, met de beeldtaal van een moderne SaaS- of reissite. Bijna alles is wit, met één diepe merkkleur (Parq-blauw) voor acties en een paar grote kleurvlakken. Koppen zijn groot en compact gezet, met negatieve letterspatiëring. Hoeken zijn overal ruim afgerond: knoppen als pil, kaarten en beelden zacht afgerond. Echte foto's van het terrein en het personeel (shuttle, valet, verkeerstoren Rotterdam) laten zien dat het bedrijf echt bestaat. Iconen zijn dunne lijniconen.

Toon: nuchter, direct en geruststellend ("Zonder gedoe.", "Je auto is veilig bij ons").

---

## 2. Logo

| | |
|---|---|
| Bestand | `https://parqpoint.nl/wp-content/uploads/img-logo.svg` (kopie: `assets/logo-origineel.svg`, uitgepakt: `assets/logo.png`) |
| Opbouw | Beeldmerk: twee spiegelende "P"-vormen (links blauw, rechts zwart) die samen een locatiepin vormen, met een vliegtuigje in het midden. Woordmerk "parq point" in een rond, geometrisch sans-serif lettertype met kleine letters: "parq" in blauw, "point" in zwart. |
| Kleuren | Blauw ≈ `#00338F` (praktisch gelijk aan de merkkleur `#00358F`) en zwart `#000000` |
| Gebruik op site | Gestapeld (beeldmerk boven het woordmerk), ca. 114×56 px in de header |

⚠️ **Let op:** het "SVG"-logo is een PNG-raster (722×354 px) dat in een SVG-bestand zit verpakt, en dus geen echte vector. Vraag voor een nieuw ontwerp het originele vectorbestand op bij de klant, of laat het logo hertekenen. Het lettertype van het woordmerk is niet vastgesteld (lijkt op Quicksand of Comfortaa Bold, maar dat moet je nog nakijken).

---

## 3. Kleurenpalet en rollen

| Rol | Naam | Hex | Gebruik |
|---|---|---|---|
| Primair / accent | **Parq-blauw** | `#00358F` | Hoofdknoppen, links, actieve nav-item, actieve tab, grote kleurvlakken ("Zo werkt het", CTA-blok), sectiekop "Onze locaties" |
| Secundair / tekst sterk | **Inktzwart** | `#050303` | Alle koppen (h1–h6), outline-knoppen, hover van knoppen en links |
| Bodytekst | **Middengrijs** | `#666666` | Lopende tekst, beschrijvingen, placeholders |
| Gedempt | **Steengrijs** | `#8C8C8C` | Tweede deel van tweekleurige koppen ("Onze missie: … **Dat is wat we…**"), metadata |
| Achtergrond | **Wit** | `#FFFFFF` | Paginagrond, header, footer |
| Surface 1 | **Mistwit** | `#FAFAFA` | Kaarten (diensten, veiligheid), sectie "Wat reizigers zeggen" |
| Surface 2 | **Lichtgrijs** | `#F8F8F8` | Invoervelden, FAQ-items |
| Zwart | **Zwart** | `#000000` | Ronde pijlknoppen op dienstkaarten, logo |
| Icoon-tint | *(afgeleid)* | ≈ `#EEF2F9` ⚠️ | Zachte lichtblauwe cirkel achter USP-iconen (geschat op basis van de screenshot) |
| Systeem | WhatsApp-groen | `#25D366` | Zwevende WhatsApp-knop (extern, geen merkkleur) |
| Fout / verplicht | Rood | `#E22E2E` | Asterisk bij verplichte velden |

**Kleurverhouding:** ca. 85% wit en lichtgrijs, 10% zwart en grijs voor tekst, 5% Parq-blauw (plus twee grote blauwe vlakken per pagina). Er is geen tweede accentkleur en er zijn geen gradients.

**Dark mode:** niet aanwezig.

---

## 4. Typografie

**Lettertype:** *Helvetica Neue*, self-hosted (`HelveticaNeueRoman`, `-Medium`, `-Bold` als woff2/woff/ttf). Elke rol gebruikt hetzelfde lettertype.
⚠️ Helvetica Neue vraagt een licentie voor webgebruik. Voor het nieuwe ontwerp zijn alternatieven met een vergelijkbaar karakter Inter, Geist, "Neue Haas Unica" of "Helvetica Now". Leg de keuze voor aan de klant.

**Gewichten:** 400 (body), 500 (alle koppen), 700 (knoppen, labels, kleine koppen).

**Root:** `html { font-size: 62.5% }` → `1rem = 10px`. Alle maten zijn vloeiend gezet met `clamp()`, waarbij de viewport schaalt tussen 360 en 1440 px.

| Token | Mobiel → Desktop | Gewicht | Regelhoogte | Letterspatiëring | Gebruik |
|---|---|---|---|---|---|
| `--h1-xl` | 52 → 96 px | 500 | 1.0 | -1.92px | Display (reserve) |
| `--h1-lg` | 48 → 80 px | 500 | 1.0 | -1.6px | Display (reserve), bijv. "Klaar om te parkeren?" |
| `--h1` | 40 → 56 px | 500 | 1.0 | -1.12px | Hero-titel, sectiekop "Onze locaties" |
| `--h2` | 30 → 48 px | 500 | 1.0 | -0.96px | Sectiekoppen ("Waarom Parq Point?") |
| `--h3` | 26 → 40 px | 500 | 1.0 | -0.8px | Subsecties |
| `--h4` | 22 → 32 px | 500 | 1.0 | -0.64px | |
| `--h5` | 20 → 24 px | 500 | 1.0 | -0.48px | Kaarttitels, USP-titels |
| `--h6` | 19 → 20 px | 500 | 1.0 | -0.4px | |
| `--body` | 17 → 18 px | 400 | 1.5 | 0 | Lopende tekst |
| `--body-sm` | 16 px | 400 / 700 | 1.5 | 0 | Knoppen (700), inputs, secundaire tekst |
| `--body-xs` | 14 px | 400 | 1.5 | 0 | Labels, kaartbeschrijvingen, footer |

**Kenmerken:** compacte koppen (regelhoogte 1.0) met negatieve tracking van 2% van de korpsgrootte. Koppen zijn zwart, of wit op blauw. Soms is een kop tweekleurig: een zwart statement gevolgd door een grijze toelichting in dezelfde maat.

---

## 5. Componenten

### Knoppen (altijd pilvormig, `border-radius: 100px`)
| Variant | Stijl | Hover |
|---|---|---|
| **Primair** | bg `#00358F`, tekst wit, 16px/700, padding ≈ 15×19px (vloeiend tot 24×30px) | bg en rand `#050303` |
| **Outline donker** | transparant, 1px rand `#050303`, tekst `#050303` | — (wordt zwart) |
| **Outline licht** (op blauw) | transparant, 1px rand wit, tekst wit | — |
| **Header-CTA** "Boek nu" | Outline donker, compacter (12×16px) | |
| **Icoonknop** | Zwarte cirkel ≈ 32px met witte ↗-pijl, rechtsboven op dienstkaarten | |

### Boekingswidget (hero)
- **Tabschakelaar** "Luchthaven / Cruise": witte pil-container. Het actieve item is een blauwe pil met witte tekst, het inactieve item blauwe tekst op wit. Met icoon, 14px/700, radius 50px.
- **Zoekbalk:** witte pil (radius ≈ 30px) met zachte schaduw `0 10px 40px rgba(0,0,0,.15)`. Er zijn drie velden (luchthaven, inleverdatum, ophaaldatum). Elk veld heeft een lichtgrijze ronde icoonbadge, een label (14px, zwart) met daaronder een placeholder (14px, `#666`) en een chevron. Rechts staat de primaire knop "Bekijk beschikbaarheid".
- **Mobiel:** de widget stapelt verticaal in een witte kaart met radius 24px, met de knop over de volle breedte.

### Kaarten
- **Dienstkaart:** bg `#FAFAFA`, geen rand, geen schaduw, radius `--br-md` (20→24px). Lijnicoon linksboven, zwarte pijlknop rechtsboven en titel (h5) plus beschrijving (14px grijs) onderaan. De kaart is hoog met veel lege ruimte.
- **Veiligheidskaart:** zelfde basis, inhoud gecentreerd: lijnicoon, titel, één regel tekst.
- **Stap-/servicekaart (op blauw):** transparant met dunne lichte rand (wit, lage opacity) en radius ≈ 16px. Twee kolommen: titel (wit, 500) links, met een verticale scheidingslijn ernaast, en een beschrijving rechts.

### USP-blok
Vier kolommen. Lijnicoon in Parq-blauw met een zachte lichtblauwe cirkel erachter, dan een titel (h5, zwart) en tekst (14–16px, grijs). Er zijn geen kaarten of randen.

### Statistieken
Rijen met een groot cijfer links (h4, zwart: "8.500+", "98%", "2 luchthavens") en een label rechts (14px grijs). De rijen worden gescheiden door dunne horizontale lijnen.

### FAQ (accordion)
Smalle kolom (`--cw-md` 768px). Elk item is een balk met bg `#F8F8F8` en radius ≈ 8–12px, de vraag in 18px/500 zwart en +/− rechts. Het antwoord staat zonder achtergrond in 14px grijs.

### Navigatie / header
Wit en statisch-sticky. Het logo staat links, de nav-items in het midden (16px, zwart, actief = blauw), de Locaties-dropdown is een mega-menu. Rechts staan een taalkiezer (vlag + "Dutch"; NL/EN/DE/FR) en de outline-knop "Boek nu". Op mobiel worden dat logo, een hamburger en de taalkiezer.

### Formulieren
Inputs hebben bg `#F8F8F8`, geen rand en een radius van 12px (in de nieuwsbrief een volle pil). Padding is 12×16px, de tekst 16px. Labels zijn 14px zwart.

### Footer
Wit, met vijf kolommen: Parq Point (intro + contact), Vliegvelden, Dienst per vliegveld, Diensten en Nieuwsbrief. Kolomkoppen zijn 16px/500 zwart, links 14px grijs. Daaronder staan een dunne scheidingslijn en de copyright.

### Overig
- **Hero:** een full-bleed foto met donkere overlay, als **inset-paneel** (10px marge rondom, radius ≈ 24–30px). De witte gecentreerde kop staat over de foto, de boekingswidget eronder.
- **CTA-blok:** een blauw paneel met afgeronde hoeken (`--br-lg`, 24→32px) binnen de content-breedte. Grote witte kop, korte zin en een witte outline-knop.
- **Foto's:** radius `--br-md` (20→24px), standaard op alle `<img>`.
- **Schaduwen:** zeer spaarzaam, alleen op de zwevende boekingswidget en de WhatsApp-knop. Kaarten zijn plat.
- **Iconen:** dunne outline (lijniconen, ca. 1.5px stroke) in zwart of blauw.
- **Animatie:** subtiele fade-in bij het scrollen (Elementor `fadeIn`), overgangen van 0.2s.

---

## 6. Layout en ruimte

| Token | Waarde | Gebruik |
|---|---|---|
| `--cw-default` | `min(1330px, 100vw - 40px)` | Standaard content-breedte |
| `--cw-xl` / `--cw-lg` / `--cw-md` / `--cw-sm` | 1064 / 992 / 768 / 600 px | Smallere containers (FAQ = md) |
| `--s-xl` | 80 → 120 px | **Standaard sectie-padding verticaal** |
| `--s-lg` / `--s-md` / `--s-sm` / `--s-xs` | 70→100 / 50→70 / 24→40 / 20→32 px | Kleinere sectiepaddings |
| `--gap-xl` … `--gap-xs` | 40→80 / 32→60 / 24→32 / 20→24 / 12→16 px | Grid- en flex-gaps (standaard widget-gap = `--gap-sm`) |
| `--br-lg` / `--br-md` / `--br-sm` / `--br-xs` | 24→32 / 20→24 / 12→16 / 8→12 px | Radii |

**Grid:** kopteksten staan vaak in twee kolommen (kop links, intro rechts). USP's staan in vier kolommen, kaarten in drie. "Zo werkt het" en de missie zijn 50/50 splits van beeld en tekst.
**Witruimte:** genereus. Secties krijgen 80–120px lucht, elementen staan in duidelijke blokken.
**Ritme:** wit → wit → **blauw full-bleed** → wit → mistwit → wit → **blauw paneel** → wit (footer).
**Breakpoints (Elementor):** mobiel ≤767px, tablet ≤1024px.

---

## 7. Sterke punten en verbeterpunten (input voor het nieuwe ontwerp)

**Behouden:** het herkenbare Parq-blauw, het rustige witte canvas, pilknoppen, de inset-hero met een prominente boekingswidget, echte foto's en de goed opgezette vloeiende tokenschaal.

**Kansen:**
1. **Logo:** geen echte vector. Daarnaast past het ronde, speelse woordmerk niet goed bij het strakke Helvetica-systeem.
2. **Weinig merkeigenheid:** het systeem is erg generiek (Helvetica plus één blauw). Een secundaire accentkleur (bijv. een warme kleur voor prijzen, kortingen en "beste keuze") of een eigen grafisch element (bijv. de pin- of P-vorm uit het logo) kan helpen.
3. **Prijs en vertrouwen:** prijsindicatie, reviews (Trustindex-widget) en keurmerken zijn weinig zichtbaar boven de vouw.
4. **Contrast:** bodytekst `#666` op `#FAFAFA` haalt nét AA (≈5.5:1), maar `#8C8C8C` op wit (≈3.4:1) haalt AA niet voor kleine tekst.
5. **Inconsistenties:** de kop "Onze locaties" is blauw terwijl andere koppen zwart zijn. Stats noemen "2 luchthavens" terwijl de site er 4 noemt. "Dutch" staat in het Engels in de NL-taalkiezer.
6. **Licentie:** check de webfontlicentie van Helvetica Neue.

---

## 8. Design system-notities voor generatie (copy-paste blok)

```
PARQ POINT – DESIGN TOKENS
Sfeer: strak, wit, rustig, betrouwbaar; één diepe merkkleur; ruim afgerond; veel witruimte.

Kleuren
  --clr-primary:   #00358F  (Parq-blauw: knoppen, links, actieve states, grote vlakken)
  --clr-ink:       #050303  (koppen, outline-knoppen, hover)
  --clr-text:      #666666  (body)
  --clr-muted:     #8C8C8C  (gedempt / tweede deel van kop)
  --clr-bg:        #FFFFFF
  --clr-surface-1: #FAFAFA  (kaarten, lichte secties)
  --clr-surface-2: #F8F8F8  (inputs, FAQ)
  --clr-black:     #000000  (icoonknoppen)

Typografie: "Helvetica Neue", sans-serif (400 body / 500 koppen / 700 knoppen)
  html{font-size:62.5%}
  --h1:  clamp(4rem, 2.857rem + 1.905vw, 5.6rem);   lh 1; ls -0.02em
  --h2:  clamp(3rem, 1.714rem + 2.143vw, 4.8rem);   lh 1; ls -0.02em
  --h3:  clamp(2.6rem, 1.6rem + 1.667vw, 4rem);     lh 1; ls -0.02em
  --h4:  clamp(2.2rem, 1.486rem + 1.19vw, 3.2rem);  lh 1; ls -0.02em
  --h5:  clamp(2rem, 1.714rem + 0.476vw, 2.4rem);   lh 1; ls -0.02em
  --body: clamp(1.7rem, 1.629rem + 0.119vw, 1.8rem); lh 1.5
  --body-sm: 1.6rem; --body-xs: 1.4rem

Radius:  --br-lg clamp(2.4rem,…,3.2rem)  --br-md clamp(2rem,…,2.4rem)
         --br-sm clamp(1.2rem,…,1.6rem)  --br-xs clamp(0.8rem,…,1.2rem)
         Knoppen/tabs/zoekbalk: 100px (pil). Inputs: 12px.
Ruimte:  sectie-padding --s-xl clamp(8rem, 5.143rem + 4.762vw, 12rem)
         gaps --gap-sm clamp(2rem,…,2.4rem) / --gap-md clamp(2.4rem,…,3.2rem) / --gap-lg clamp(3.2rem,…,6rem)
Container: min(1330px, 100vw - 40px)
Schaduw: alleen voor zwevende elementen: 0 10px 40px rgba(0,0,0,.15). Kaarten plat.

Componenten
  Knop primair: bg #00358F, wit, 16px/700, pil, padding ~15px 20px, hover → #050303
  Knop outline: 1px #050303 (of wit op blauw), transparant, pil
  Kaart: bg #FAFAFA, radius 24px, geen rand/schaduw, lijnicoon + h5 + 14px grijze tekst
  Hero: inset foto-paneel (10px marge, radius 24–30px), donkere overlay, witte gecentreerde kop,
        tab-pil (Luchthaven/Cruise) + witte zoekbalk-pil met 3 velden en blauwe CTA
  Blauwe secties: full-bleed #00358F of afgerond paneel, witte tekst, kaarten met dunne lichte rand
  Iconen: dunne outline-lijniconen
```

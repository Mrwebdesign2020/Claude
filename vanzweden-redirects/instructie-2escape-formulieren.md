# Instructie: 2Escape-formulier op Van Zweden Wonen (T-1028)

Het formulierscript van 2Escape (`https://forms.2escape.nl/embed.js`) wordt door het thema al op **elke pagina** geladen. Je hoeft dus niets in te laden. Je zet alleen de juiste code op een knop of op een pagina.

Voor vloeren bestaat het formulier `van-zweden/offerte-vloeren` al. Voor elke andere productgroep (raamdecoratie, buitenzonwering, gordijnen, behang, renovliesbehang) maak je eerst in 2Escape een formulier aan, bijvoorbeeld `van-zweden/offerte-raamdecoratie`. Daarna gebruik je die naam in de stappen hieronder.

## 1. Een knop die het formulier als pop-up opent

Voeg in de blokeditor een blok **Aangepaste HTML** toe, of pas de HTML van een bestaande knop aan:

```html
<a class="btn" href="https://forms.2escape.nl/f/van-zweden/offerte-raamdecoratie"
   data-2e-popup="van-zweden/offerte-raamdecoratie">Offerte aanvragen</a>
```

- `data-2e-popup` zorgt dat het formulier in een pop-up opent. Op een telefoon is die schermvullend, met een sluitknop.
- De `href` is de terugvaloptie: zonder JavaScript opent de link het formulier op een eigen pagina.
- Wil je een product of keuze meegeven, zet die dan achter de link, bijvoorbeeld `?vloer=6158.3504.1.9`. Zo doen de vloerknoppen het ook.

Bij een knop in het menu (Weergave → Menu's) werkt `data-2e-popup` niet, want menu-items krijgen geen eigen attributen. Laat menu-items daarom naar de aanvraagpagina of naar de configuratorpagina van de productgroep linken (zie stap 2 en 3).

## 2. Het formulier direct op een pagina (inline)

Zo staat het nu op `/configurator-vloeren/`. Voeg een blok **Aangepaste HTML** toe met:

```html
<div data-2e-form="van-zweden/offerte-raamdecoratie" data-2e-min-height="560"></div>
```

`data-2e-min-height` voorkomt dat de pagina bij elke vraag in hoogte verspringt.

Voor de andere productgroepen vervang je op de configuratorpagina (bijvoorbeeld `/configurator-raamdecoratie/`) de huidige Reuzenpanda-code door dit blok, met het juiste formulier.

## 3. De aanvraagpagina: eerst productcategorie, dan het juiste formulier

De hoofdknop **Offerte aanvragen** gaat naar `/configurator/`. Daar staan tegels per productgroep, die elk naar een eigen configuratorpagina linken. Wil je dat alles net zo werkt als bij vloeren?

1. Maak in 2Escape per productgroep een formulier aan.
2. Zet op elke configuratorpagina het inline formulier uit stap 2.
3. Willen jullie liever een pop-up per tegel in plaats van een aparte pagina? Geef dan elke tegel op `/configurator/` de code `data-2e-popup="van-zweden/offerte-…"` (zie stap 1). De tegel blijft dan op dezelfde pagina en opent het formulier erboven.

De pagina `/offerte-aanvragen/` gebruikt nu nog het oude Contact Form 7-formulier ("Offerte formulier"). Wil je die pagina ook gelijktrekken, vervang dat formulier dan door de tegels van `/configurator/`, of door een inline formulier als er één algemeen aanvraagformulier komt.

## Handige extra opties

| Optie | Wat het doet |
|---|---|
| `data-2e-width="800"` / `data-2e-height="700"` | Maat van de pop-up op desktop (standaard 720 × 680) |
| `data-2e-params="vloer"` | Een waarde uit de paginalink meegeven aan het formulier |
| `data-2e-max-height="70svh"` | Inline formulier niet hoger dan dit; langere vragen scrollen binnen het kader |
| `data-2e-legal` | Links naar de eigen privacyverklaring en voorwaarden onder het formulier |

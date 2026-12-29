# Promptblok

Bibliotheek met website-secties en UI-elementen voor vibe coding. Kies een blok, bekijk het in je eigen stijl en kopieer een prompt voor je AI-tool.

Open `dist/index.html` in een browser. Na een wijziging: `node build.mjs` (geen dependencies).

## Een blok toevoegen

Zet een object in `blokken/secties-*.mjs` of `blokken/elementen.mjs`:

| Veld | Inhoud |
| --- | --- |
| `id` | Uniek, en gelijk aan de class van het buitenste element |
| `naam`, `cat` | Titel en categorie. Een nieuwe categorie verschijnt vanzelf als filter |
| `wat`, `gedrag` | Opbouw en gedrag. Deze zinnen komen letterlijk in de prompt |
| `html`, `css` | Referentiecode. Gebruik de tokens uit `basis.css`, `@container` voor breekpunten en `{{naam}}` voor de projectnaam |
| `el` | `1` voor losse elementen, voor een smaller voorbeeld |

De prompttekst en de instructies per techniek staan in `app/prompt.js`.
